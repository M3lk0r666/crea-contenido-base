<?php

namespace Tests\Feature;

use App\Http\Responses\RestablecimientoFallido;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * Fase 8.0.3 (H-8.0.3-03) · POST /reset-password no revela si una cuenta existe.
 *
 * Los casos fallidos equivalentes (cuenta inexistente; token inventado, caducado,
 * ya usado o de otra cuenta) se comparan entre sí por texto, código HTTP,
 * redirección, claves de error, estructura JSON y cabeceras. Solo se excluye lo
 * dinámico legítimo, cada vez con su motivo: el correo escrito, que vuelve tal cual
 * en `old('email')` porque lo tecleó la propia persona; el valor de las cookies de
 * sesión y XSRF (cifrado y aleatorio en cada respuesta; los nombres sí se
 * comparan); `Date`; el token CSRF de la página y la frase aleatoria del
 * diseño de acceso. Cada caso sale de una IP propia: así `X-RateLimit-Remaining`
 * (que baja con cada intento de la misma IP, exista o no la cuenta) se compara
 * también. Los tiempos no se miden (T-60c, 8.1). Reloj fijo.
 */
class RestablecimientoNeutroTest extends TestCase
{
    use RefreshDatabase;

    private const CORREO = 'restablece.neutro@ejemplo.test';

    private const OTRO = 'otra.cuenta@ejemplo.test';

    private const NADIE = 'nadie.neutro@ejemplo.test';

    private const CLAVE = 'Clave-Ficticia-Neutra-1';

    private const NUEVA = 'Clave-Nueva-Ficticia-9';

    private const ORIGEN = '/reset-password/origen-ficticio';

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-01 10:00:00');
        User::factory()->create(['email' => self::CORREO, 'password' => Hash::make(self::CLAVE)]);
        User::factory()->create(['email' => self::OTRO, 'password' => Hash::make(self::CLAVE)]);
    }

    protected function tearDown(): void
    {
        $this->travelBack();
        parent::tearDown();
    }

    private function token(string $correo): string
    {
        return Password::broker()->createToken(User::where('email', $correo)->firstOrFail());
    }

    private function intento(string $correo, string $token, bool $json = false, string $clave = self::NUEVA, string $ip = '10.9.0.1'): TestResponse
    {
        $this->flushSession();
        $this->withServerVariables(['REMOTE_ADDR' => $ip]);
        $datos = ['token' => $token, 'email' => $correo, 'password' => $clave, 'password_confirmation' => $clave];

        return $json
            ? $this->postJson('/reset-password', $datos)
            : $this->from(self::ORIGEN)->post('/reset-password', $datos);
    }

    /** Lo observable de una respuesta HTML fallida, sin lo dinámico legítimo. */
    private function huellaHtml(TestResponse $r): array
    {
        $errores = session('errors')?->getBag('default')->toArray() ?? [];
        $cabeceras = collect($r->headers->allPreserveCase())
            ->except(['Date', 'Set-Cookie'])       // fecha y cookies cifradas: dinámicas
            ->map(fn ($v) => $v)->sortKeys()->all();

        return [
            'estado' => $r->getStatusCode(),
            'destino' => $r->headers->get('Location'),
            'errores' => $errores,
            'old' => array_keys(session('_old_input') ?? []),   // las claves sí; el valor es lo tecleado
            'cookies' => collect($r->headers->getCookies())->map->getName()->sort()->values()->all(),
            'cabeceras' => $cabeceras,
            'flash' => array_values(array_diff(session('_flash.new') ?? [], [])),
        ];
    }

    private function huellaJson(TestResponse $r): array
    {
        return [
            'estado' => $r->getStatusCode(),
            'cuerpo' => $r->json(),
            'cabeceras' => collect($r->headers->allPreserveCase())->except(['Date', 'Set-Cookie'])->sortKeys()->all(),
        ];
    }

    /** @return array<string, callable(self): array{string, string}> */
    private function casosFallidos(): array
    {
        return [
            'cuenta inexistente' => fn () => [self::NADIE, str_repeat('a', 64)],
            'token inventado' => fn () => [self::CORREO, str_repeat('a', 64)],
            'token de otra cuenta' => fn () => [self::CORREO, $this->token(self::OTRO)],
            'token caducado' => function () {
                $t = $this->token(self::CORREO);
                $this->travel(config('auth.passwords.users.expire') + 1)->minutes();

                return [self::CORREO, $t];
            },
            'token ya usado' => function () {
                $t = $this->token(self::CORREO);
                $this->intento(self::CORREO, $t)->assertSessionHasNoErrors();
                DB::table('users')->where('email', self::CORREO)->update(['password' => Hash::make(self::CLAVE)]);

                return [self::CORREO, $t];
            },
        ];
    }

    public function test_los_fallos_html_equivalentes_son_indistinguibles(): void
    {
        $huellas = [];
        $n = 0;
        foreach ($this->casosFallidos() as $caso => $preparar) {
            [$correo, $token] = $preparar();
            $r = $this->intento($correo, $token, ip: '10.9.1.'.(++$n));
            $huellas[$caso] = $this->huellaHtml($r);
            $this->travelTo('2026-12-01 10:00:00');
            DB::table('password_reset_tokens')->delete();
        }

        $referencia = $huellas['cuenta inexistente'];
        $this->assertSame(302, $referencia['estado']);
        $this->assertSame(url(self::ORIGEN), $referencia['destino']);
        $this->assertSame(['email' => [RestablecimientoFallido::MENSAJE]], $referencia['errores']);
        $this->assertSame(['email'], $referencia['old'], 'solo vuelve el correo; nunca el token ni la contraseña');
        foreach ($huellas as $caso => $huella) {
            $this->assertSame($referencia, $huella, "«{$caso}» responde igual que una cuenta inexistente");
        }
    }

    public function test_los_fallos_json_equivalentes_son_indistinguibles(): void
    {
        $huellas = [];
        $n = 0;
        foreach ($this->casosFallidos() as $caso => $preparar) {
            [$correo, $token] = $preparar();
            $huellas[$caso] = $this->huellaJson($this->intento($correo, $token, json: true, ip: '10.9.2.'.(++$n)));
            $this->travelTo('2026-12-01 10:00:00');
            DB::table('password_reset_tokens')->delete();
        }

        $referencia = $huellas['cuenta inexistente'];
        $this->assertSame(422, $referencia['estado']);
        $this->assertSame(['message' => RestablecimientoFallido::MENSAJE, 'errors' => ['email' => [RestablecimientoFallido::MENSAJE]]], $referencia['cuerpo']);
        foreach ($huellas as $caso => $huella) {
            $this->assertSame($referencia, $huella, "«{$caso}» (JSON) responde igual que una cuenta inexistente");
        }
    }

    public function test_la_pantalla_muestra_el_mensaje_neutro_igual_con_y_sin_cuenta(): void
    {
        $pantalla = function (string $correo): string {
            $this->intento($correo, str_repeat('a', 64));
            $html = $this->get(self::ORIGEN)->assertOk()->getContent();
            $inicio = strpos($html, '<form method="POST"');
            $this->assertNotFalse($inicio);
            $trozo = substr($html, $inicio - 2000, 2000 + strpos(substr($html, $inicio), '</form>'));
            // Exclusiones justificadas: token CSRF (aleatorio) y el correo que tecleó la persona.
            $trozo = preg_replace(['/name="_token" value="[^"]*"/', '/value="[^"]*@[^"]*"/'], ['name="_token"', 'value="(correo)"'], $trozo);

            return preg_replace('/\s+/', ' ', $trozo);
        };

        $con = $pantalla(self::CORREO);
        $sin = $pantalla(self::NADIE);

        $this->assertStringContainsString(RestablecimientoFallido::MENSAJE, $con);
        $this->assertStringNotContainsString('No encontramos', $con.$sin);
        $this->assertStringNotContainsString('token de restablecimiento', $con.$sin);
        $this->assertSame($con, $sin);
    }

    public function test_un_fallo_no_cambia_la_contrasena_ni_consume_el_token(): void
    {
        $bueno = $this->token(self::CORREO);
        $guardado = DB::table('password_reset_tokens')->where('email', self::CORREO)->value('token');

        $this->intento(self::CORREO, str_repeat('b', 64))->assertSessionHasErrors('email');
        $this->intento(self::CORREO, $this->token(self::OTRO))->assertSessionHasErrors('email');
        $this->intento(self::NADIE, $bueno)->assertSessionHasErrors('email');

        $this->assertTrue(Hash::check(self::CLAVE, User::where('email', self::CORREO)->value('password')));
        $this->assertSame($guardado, DB::table('password_reset_tokens')->where('email', self::CORREO)->value('token'), 'el token válido sigue sin usar');
        $this->assertGuest();

        // Y el enlace bueno sigue sirviendo.
        $this->intento(self::CORREO, $bueno)->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check(self::NUEVA, User::where('email', self::CORREO)->value('password')));
    }

    public function test_contrasena_que_no_cumple_las_reglas_no_consume_el_token(): void
    {
        $bueno = $this->token(self::CORREO);

        $this->intento(self::CORREO, $bueno, clave: 'corta')->assertSessionHasErrors('password')->assertSessionDoesntHaveErrors('email');

        $this->assertTrue(Hash::check(self::CLAVE, User::where('email', self::CORREO)->value('password')));
        $this->assertSame(1, DB::table('password_reset_tokens')->where('email', self::CORREO)->count());
    }

    public function test_el_restablecimiento_correcto_se_distingue_y_consume_el_token(): void
    {
        $r = $this->intento(self::CORREO, $this->token(self::CORREO));

        $r->assertRedirect(route('login'))->assertSessionHasNoErrors();
        $this->assertSame(trans(Password::PASSWORD_RESET), session('status'));
        $this->assertNotSame(RestablecimientoFallido::MENSAJE, session('status'));
        $this->assertSame(0, DB::table('password_reset_tokens')->where('email', self::CORREO)->count(), 'el token se consume');
        $this->assertTrue(Hash::check(self::NUEVA, User::where('email', self::CORREO)->value('password')));
        $this->assertGuest();

        $json = $this->intento(self::OTRO, $this->token(self::OTRO), json: true);
        $json->assertOk()->assertJson(['message' => trans(Password::PASSWORD_RESET)]);
    }

    public function test_restablecer_conserva_el_segundo_paso(): void
    {
        $u = User::where('email', self::CORREO)->first();
        $u->forceFill(['two_factor_secret' => encrypt('SECRETOFICTICIO2'), 'two_factor_recovery_codes' => encrypt('[]'), 'two_factor_confirmed_at' => now()])->save();
        $antes = DB::table('users')->where('id', $u->id)->first(['two_factor_secret', 'two_factor_recovery_codes', 'two_factor_confirmed_at']);

        $this->intento(self::CORREO, $this->token(self::CORREO))->assertSessionHasNoErrors();

        $this->assertEquals($antes, DB::table('users')->where('id', $u->id)->first(['two_factor_secret', 'two_factor_recovery_codes', 'two_factor_confirmed_at']));
        $this->post('/login', ['email' => self::CORREO, 'password' => self::NUEVA])->assertRedirect(route('two-factor.login'));
        $this->assertGuest();
    }

    public function test_el_limite_por_ip_se_conserva_y_es_igual_con_y_sin_cuenta(): void
    {
        $bloqueo = function (string $correo, string $ip): array {
            for ($i = 0; $i < 10; $i++) {
                $this->flushSession();
                $this->withServerVariables(['REMOTE_ADDR' => $ip])->from(self::ORIGEN)
                    ->post('/reset-password', ['token' => str_repeat('c', 64), 'email' => $correo, 'password' => self::NUEVA, 'password_confirmation' => self::NUEVA])
                    ->assertStatus(302);
            }
            $r = $this->withServerVariables(['REMOTE_ADDR' => $ip])
                ->post('/reset-password', ['token' => str_repeat('c', 64), 'email' => $correo, 'password' => self::NUEVA, 'password_confirmation' => self::NUEVA]);

            return [$r->getStatusCode(), $r->headers->get('Retry-After'), $r->headers->get('X-RateLimit-Limit')];
        };

        $con = $bloqueo(self::CORREO, '10.8.0.1');
        $sin = $bloqueo(self::NADIE, '10.8.0.2');

        $this->assertSame(429, $con[0]);
        $this->assertSame($con, $sin);
        $this->assertTrue(Hash::check(self::CLAVE, User::where('email', self::CORREO)->value('password')));
    }
}
