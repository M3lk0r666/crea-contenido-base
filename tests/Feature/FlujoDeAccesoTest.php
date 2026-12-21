<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

/**
 * Fase 8.0.3 (bloque G, P-02) · Lo que faltaba por cubrir del acceso completo:
 * regeneración de la sesión, segundo paso, códigos de recuperación de un solo
 * uso, el restablecimiento con 2FA y la neutralidad por CONTENIDO del
 * restablecimiento (el detalle de H-8.0.3-03, en RestablecimientoNeutroTest). No mide tiempos: la enumeración por tiempo de respuesta no
 * se declara eliminada (T-60c, fase 8.1). Datos ficticios.
 */
class FlujoDeAccesoTest extends TestCase
{
    use RefreshDatabase;

    private const CORREO = 'acceso.p02@ejemplo.test';

    private const CLAVE = 'Clave-Ficticia-P02-1';

    private function usuario(bool $dosPasos = false): array
    {
        $google = new Google2FA;
        $secreto = $google->generateSecretKey();
        $u = User::factory()->create(['email' => self::CORREO, 'password' => Hash::make(self::CLAVE)]);
        if ($dosPasos) {
            $u->forceFill([
                'two_factor_secret' => encrypt($secreto),
                'two_factor_recovery_codes' => encrypt(json_encode(['codigo-ficticio-uno', 'codigo-ficticio-dos'])),
                'two_factor_confirmed_at' => now(),
            ])->save();
        }

        return [$u, $google, $secreto];
    }

    public function test_entrar_sin_dos_pasos_regenera_la_sesion(): void
    {
        $this->usuario();
        $this->get(route('login'));
        $antes = session()->getId();

        $this->post(route('login'), ['email' => self::CORREO, 'password' => self::CLAVE])->assertRedirect();

        $this->assertAuthenticated();
        $this->assertNotSame($antes, session()->getId(), 'la sesión se regenera al entrar (fijación de sesión)');
    }

    public function test_con_dos_pasos_la_contrasena_sola_no_da_acceso(): void
    {
        $this->usuario(true);

        $this->post(route('login'), ['email' => self::CORREO, 'password' => self::CLAVE])
            ->assertRedirect(route('two-factor.login'));

        $this->assertGuest();
        $this->get('/admin')->assertRedirect(route('login'));
    }

    public function test_codigo_incorrecto_no_da_acceso_y_el_correcto_regenera_la_sesion(): void
    {
        [, $google, $secreto] = $this->usuario(true);
        $this->post(route('login'), ['email' => self::CORREO, 'password' => self::CLAVE]);

        $this->post(route('two-factor.login.store'), ['code' => '000000'])->assertSessionHasErrors('code');
        $this->assertGuest();

        $antes = session()->getId();
        $this->post(route('two-factor.login.store'), ['code' => $google->getCurrentOtp($secreto)])->assertRedirect();

        $this->assertAuthenticated();
        $this->assertNotSame($antes, session()->getId(), 'la sesión se regenera tras el segundo paso');
        $this->assertNull(session('login.id'), 'el desafío pendiente se descarta');
    }

    public function test_el_codigo_de_recuperacion_sirve_una_sola_vez(): void
    {
        [$u] = $this->usuario(true);

        $this->post(route('login'), ['email' => self::CORREO, 'password' => self::CLAVE]);
        $this->post(route('two-factor.login.store'), ['recovery_code' => 'codigo-ficticio-uno'])->assertRedirect();
        $this->assertAuthenticated();

        $codigos = $u->fresh()->recoveryCodes();
        $this->assertNotContains('codigo-ficticio-uno', $codigos, 'el código usado se reemplaza');
        $this->assertContains('codigo-ficticio-dos', $codigos);
        $this->assertCount(2, $codigos);

        $this->post(route('logout'));
        $this->post(route('login'), ['email' => self::CORREO, 'password' => self::CLAVE]);
        $this->post(route('two-factor.login.store'), ['recovery_code' => 'codigo-ficticio-uno'])->assertSessionHasErrors('recovery_code');
        $this->assertGuest();
    }

    public function test_el_segundo_paso_sin_desafio_pendiente_no_da_acceso(): void
    {
        [, $google, $secreto] = $this->usuario(true);

        $this->get(route('two-factor.login'))->assertRedirect(route('login'));
        $this->post(route('two-factor.login.store'), ['code' => $google->getCurrentOtp($secreto)]);

        $this->assertGuest();
    }

    public function test_restablecer_la_contrasena_no_salta_el_segundo_paso(): void
    {
        [$u] = $this->usuario(true);
        $token = Password::broker()->createToken($u);

        $this->post(route('password.update'), [
            'token' => $token, 'email' => self::CORREO,
            'password' => 'Nueva-Clave-Ficticia-P02-9', 'password_confirmation' => 'Nueva-Clave-Ficticia-P02-9',
        ])->assertSessionHasNoErrors();

        $this->assertGuest();
        $this->post(route('login'), ['email' => self::CORREO, 'password' => 'Nueva-Clave-Ficticia-P02-9'])
            ->assertRedirect(route('two-factor.login'));
        $this->assertGuest();
    }

    public function test_token_invalido_responde_igual_con_y_sin_cuenta(): void
    {
        $this->usuario();
        $datos = fn (string $correo) => [
            'token' => str_repeat('a', 64), 'email' => $correo,
            'password' => 'Nueva-Clave-Ficticia-P02-9', 'password_confirmation' => 'Nueva-Clave-Ficticia-P02-9',
        ];

        $con = $this->from(route('password.reset', ['token' => 'x']))->post(route('password.update'), $datos(self::CORREO));
        $errorCon = session('errors')?->getBag('default')->toArray();
        $this->flushSession();
        $sin = $this->from(route('password.reset', ['token' => 'x']))->post(route('password.update'), $datos('nadie.p02@ejemplo.test'));
        $errorSin = session('errors')?->getBag('default')->toArray();

        $this->assertSame($con->getStatusCode(), $sin->getStatusCode());
        $this->assertNotEmpty($errorCon);
        $this->assertTrue(Hash::check(self::CLAVE, User::where('email', self::CORREO)->value('password')), 'la contraseña no cambió');

        // H-8.0.3-03 corregido (8.0.3): el mismo mensaje neutro exista o no la cuenta.
        $this->assertSame(['email' => [\App\Http\Responses\RestablecimientoFallido::MENSAJE]], $errorCon);
        $this->assertSame($errorCon, $errorSin);
    }

    public function test_cerrar_sesion_invalida_la_sesion(): void
    {
        $this->usuario();
        $this->post(route('login'), ['email' => self::CORREO, 'password' => self::CLAVE]);
        $dentro = session()->getId();

        $this->post(route('logout'))->assertRedirect();

        $this->assertGuest();
        $this->assertNotSame($dentro, session()->getId());
    }
}
