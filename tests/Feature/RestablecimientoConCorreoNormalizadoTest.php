<?php

namespace Tests\Feature;

use App\Http\Responses\RestablecimientoFallido;
use App\Models\User;
use Illuminate\Contracts\Auth\StatefulGuard;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Laravel\Fortify\Http\Controllers\NewPasswordController;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Fase 8.0.3 (H-8.0.3-06) · POST /reset-password normaliza el correo antes de
 * buscar la cuenta y validar el token (RestablecerContrasena). Corre en SQLite
 * (phpunit.xml) y en MariaDB (Criticas). Reloj fijo; datos ficticios.
 */
class RestablecimientoConCorreoNormalizadoTest extends TestCase
{
    use RefreshDatabase;

    private const CORREO = 'nombre.apellido+docs@ejemplo.test';

    private const PARECIDO = 'nombreapellido@ejemplo.test';

    private const CLAVE = 'Clave-Ficticia-Norm-1';

    private const NUEVA = 'Clave-Nueva-Norm-9';

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-01 10:00:00');
        User::factory()->create(['email' => self::CORREO, 'password' => Hash::make(self::CLAVE)]);
        User::factory()->create(['email' => self::PARECIDO, 'password' => Hash::make(self::CLAVE)]);
        User::factory()->create(['email' => 'otra.norm@ejemplo.test', 'password' => Hash::make(self::CLAVE)]);
    }

    protected function tearDown(): void
    {
        $this->travelBack();
        parent::tearDown();
    }

    private function token(string $correo = self::CORREO): string
    {
        return Password::broker()->createToken(User::where('email', $correo)->firstOrFail());
    }

    private function restablecer(string $correo, string $token, bool $json = false)
    {
        $this->flushSession();
        $datos = ['token' => $token, 'email' => $correo, 'password' => self::NUEVA, 'password_confirmation' => self::NUEVA];

        return $json ? $this->postJson('/reset-password', $datos) : $this->from('/reset-password/x')->post('/reset-password', $datos);
    }

    private function cambio(string $correo = self::CORREO): bool
    {
        return Hash::check(self::NUEVA, User::where('email', $correo)->value('password'));
    }

    /** @return array<string, array{string}> */
    public static function escrituras(): array
    {
        return [
            'minúsculas' => ['nombre.apellido+docs@ejemplo.test'],
            'mayúsculas' => ['NOMBRE.APELLIDO+DOCS@EJEMPLO.TEST'],
            'mixta' => ['Nombre.Apellido+Docs@Ejemplo.Test'],
            'espacios exteriores' => ["  Nombre.Apellido+docs@ejemplo.test \t"],
        ];
    }

    #[DataProvider('escrituras')]
    public function test_token_valido_restablece_con_cualquier_escritura(string $escrito): void
    {
        $this->restablecer($escrito, $this->token())->assertRedirect(route('login'))->assertSessionHasNoErrors();

        $this->assertTrue($this->cambio(), 'cambió la contraseña de la cuenta');
        $this->assertFalse($this->cambio(self::PARECIDO), 'sin puntos ni «+» es otra cuenta: no se toca');
        $this->assertSame(0, DB::table('password_reset_tokens')->where('email', self::CORREO)->count(), 'token consumido');
        $this->assertSame(self::CORREO, User::where('email', self::CORREO)->value('email'), 'el correo guardado no cambia');
    }

    #[DataProvider('escrituras')]
    public function test_token_valido_en_json(string $escrito): void
    {
        $this->restablecer($escrito, $this->token(), json: true)->assertOk()->assertJson(['message' => trans(Password::PASSWORD_RESET)]);
        $this->assertTrue($this->cambio());
    }

    /** @return array<string, array{callable(self): array{string, string}}> */
    public static function fallidos(): array
    {
        return [
            'token inválido' => [fn (self $t) => ['NOMBRE.Apellido+Docs@ejemplo.test', str_repeat('a', 64)]],
            'token caducado' => [function (self $t) {
                $token = $t->token();
                $t->travel(config('auth.passwords.users.expire') + 1)->minutes();

                return ['Nombre.Apellido+Docs@Ejemplo.Test', $token];
            }],
            'token usado' => [function (self $t) {
                $token = $t->token();
                $t->restablecer(self::CORREO, $token)->assertSessionHasNoErrors();

                return [' NOMBRE.APELLIDO+DOCS@EJEMPLO.TEST ', $token];
            }],
            'token de otra cuenta' => [fn (self $t) => ['Nombre.Apellido+Docs@Ejemplo.Test', $t->token('otra.norm@ejemplo.test')]],
            'cuenta inexistente' => [fn (self $t) => ['NADIE.NORM@Ejemplo.Test', str_repeat('a', 64)]],
        ];
    }

    #[DataProvider('fallidos')]
    public function test_los_fallos_conservan_el_mensaje_neutro_en_html_y_json(callable $preparar): void
    {
        [$correo, $token] = $preparar($this);
        $antes = User::where('email', self::CORREO)->value('password');

        $this->restablecer($correo, $token)->assertRedirect('/reset-password/x')
            ->assertSessionHasErrors(['email' => RestablecimientoFallido::MENSAJE]);
        $this->restablecer($correo, $token, json: true)->assertStatus(422)
            ->assertExactJson(['message' => RestablecimientoFallido::MENSAJE, 'errors' => ['email' => [RestablecimientoFallido::MENSAJE]]]);

        $this->assertSame($antes, User::where('email', self::CORREO)->value('password'), 'la contraseña no cambia');
    }

    public function test_cuenta_con_dos_pasos_sigue_pidiendo_el_segundo_paso(): void
    {
        User::where('email', self::CORREO)->first()->forceFill([
            'two_factor_secret' => encrypt('SECRETOFICTICIONORM'), 'two_factor_recovery_codes' => encrypt('[]'), 'two_factor_confirmed_at' => now(),
        ])->save();

        $this->restablecer('Nombre.Apellido+Docs@EJEMPLO.test', $this->token())->assertSessionHasNoErrors();

        $this->assertTrue($this->cambio());
        $this->assertGuest();
        $this->post('/login', ['email' => self::CORREO, 'password' => self::NUEVA])->assertRedirect(route('two-factor.login'));
        $this->assertGuest();
    }

    /**
     * Prueba negativa: con el controlador original de Fortify (sin normalizar), en
     * SQLite el correo con mayúsculas no encuentra la cuenta y responde el mensaje
     * neutro sin cambiar la contraseña: el problema que corrige H-8.0.3-06. En
     * MariaDB/MySQL la intercalación no distingue mayúsculas y funcionaba igual.
     */
    public function test_sin_la_normalizacion_reaparece_el_problema_en_sqlite(): void
    {
        $this->app->bind(NewPasswordController::class, fn ($app) => new NewPasswordController($app->make(StatefulGuard::class)));

        $r = $this->restablecer('NOMBRE.APELLIDO+DOCS@EJEMPLO.TEST', $this->token());

        if (DB::connection()->getDriverName() === 'sqlite') {
            $r->assertSessionHasErrors(['email' => RestablecimientoFallido::MENSAJE]);
            $this->assertFalse($this->cambio(), 'en SQLite, sin normalizar, no restablece');
        } else {
            $r->assertSessionHasNoErrors();
            $this->assertTrue($this->cambio(), 'en MariaDB la intercalación lo encontraba igual');
        }
    }
}
