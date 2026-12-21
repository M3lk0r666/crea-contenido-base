<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\ClavesDeLimitador;
use App\Support\InicioDeSesion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Testing\TestResponse;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

/**
 * Fase 8.0.3 (bloque D: T-69 y T-70) · Política del inicio de sesión.
 *
 * Dos controles independientes por correo + IP (App\Support\InicioDeSesion):
 * el límite de solicitudes («login-solicitudes», 5 por minuto, no se reinicia al
 * entrar) y el contador de fallos («login-fallos», 5 fallos permitidos, el 6.º
 * intento bloqueado; se reinicia solo al completar la autenticación, también
 * con dos pasos). Claves HMAC por propósito (ClavesDeLimitador).
 *
 * El reloj está fijo en cada prueba (T-80): las ventanas se comprueban
 * avanzándolo. Esta clase usa la caché de la suite (array); las subclases
 * …ConCacheEnBaseDeDatosTest y …ConCacheEnArchivosTest repiten todo con
 * CACHE_STORE=database y file.
 */
class PoliticaDeInicioDeSesionTest extends TestCase
{
    use RefreshDatabase;

    protected const CORREO = 'politica@ejemplo.test';

    protected const CLAVE = 'Clave-Correcta-2026';

    protected const IP = '10.30.0.1';

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2026-12-01 10:00:00'));
        User::factory()->create(['email' => self::CORREO, 'password' => bcrypt(self::CLAVE)]);
    }

    protected function tearDown(): void
    {
        $this->travelBack();
        parent::tearDown();
    }

    // ── Ayudas ──────────────────────────────────────────────────────────

    protected function intento(string $correo = self::CORREO, string $clave = 'equivocada', string $ip = self::IP): TestResponse
    {
        return $this->withServerVariables(['REMOTE_ADDR' => $ip])->post('/login', ['email' => $correo, 'password' => $clave]);
    }

    protected function fallos(string $correo = self::CORREO, string $ip = self::IP): int
    {
        return RateLimiter::attempts(ClavesDeLimitador::correoEIp('login-fallos', $correo, $ip));
    }

    /** Peticiones contadas por throttle:login (Laravel guarda la clave con md5 del nombre + clave). */
    protected function solicitudes(string $correo = self::CORREO, string $ip = self::IP): int
    {
        return RateLimiter::attempts(md5('login'.ClavesDeLimitador::correoEIp('login-solicitudes', $correo, $ip)));
    }

    /** Marca $n fallos en el contador sin gastar solicitudes (para separar los dos controles). */
    protected function sembrarFallos(int $n, string $correo = self::CORREO, string $ip = self::IP): void
    {
        for ($i = 0; $i < $n; $i++) {
            RateLimiter::hit(ClavesDeLimitador::correoEIp('login-fallos', $correo, $ip), 60);
        }
    }

    protected function assertBloqueado(TestResponse $r): void
    {
        $r->assertStatus(429)
            ->assertHeader('Retry-After')
            ->assertHeader('X-RateLimit-Limit', '5')
            ->assertSee(InicioDeSesion::MENSAJE_BLOQUEO)
            ->assertSee('data-bloqueo', false)
            ->assertDontSee('Estas credenciales no coinciden');
        $this->assertGuest();
    }

    protected function assertRechazoNormal(TestResponse $r): void
    {
        $r->assertStatus(302)->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    /** @return array{0: User, 1: string, 2: Google2FA} */
    protected function conDosPasos(): array
    {
        $google = new Google2FA;
        $secreto = $google->generateSecretKey();
        $u = User::where('email', self::CORREO)->firstOrFail();
        $u->forceFill([
            'two_factor_secret' => encrypt($secreto),
            'two_factor_recovery_codes' => encrypt(json_encode(['recuperacion-uno-ficticio', 'recuperacion-dos-ficticio'])),
            'two_factor_confirmed_at' => now(),
        ])->save();

        return [$u, $secreto, $google];
    }

    // ── Límite de solicitudes y contador de fallos ──────────────────────

    public function test_cinco_fallos_permitidos_y_el_sexto_bloqueado(): void
    {
        for ($i = 1; $i <= 5; $i++) {
            $this->assertRechazoNormal($this->intento());
            $this->assertSame($i, $this->fallos());
        }
        $sexto = $this->intento();
        $this->assertBloqueado($sexto);
        $this->assertSame('60', $sexto->headers->get('Retry-After'));
    }

    public function test_el_contador_de_fallos_bloquea_aunque_queden_solicitudes(): void
    {
        $this->sembrarFallos(5);
        $this->assertSame(0, $this->solicitudes());

        $this->assertBloqueado($this->intento());
        $this->assertBloqueado($this->intento(clave: self::CLAVE)); // ni la contraseña correcta entra
        $this->assertSame(5, $this->fallos(), 'el bloqueo no suma fallos');
    }

    public function test_el_limite_de_solicitudes_bloquea_tambien_a_quien_entra_bien(): void
    {
        for ($i = 0; $i < 4; $i++) {
            $this->assertRechazoNormal($this->intento());
        }
        $this->intento(clave: self::CLAVE)->assertRedirect(config('fortify.home'));
        $this->assertAuthenticated();
        $this->assertSame(0, $this->fallos(), 'entrar reinicia el contador de fallos');
        $this->assertSame(5, $this->solicitudes(), 'pero no el límite de solicitudes');

        $this->post('/logout');
        $this->assertBloqueado($this->intento(clave: self::CLAVE));
    }

    public function test_la_ventana_vence_con_el_tiempo(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->intento();
        }
        $this->assertBloqueado($this->intento());

        $this->travel(59)->seconds();
        $r = $this->intento();
        $this->assertBloqueado($r);
        $this->assertSame('1', $r->headers->get('Retry-After'));

        $this->travel(2)->seconds();
        $this->intento(clave: self::CLAVE)->assertRedirect(config('fortify.home'));
        $this->assertAuthenticated();
    }

    public function test_cuenta_existente_e_inexistente_se_tratan_igual(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $a = $this->intento(ip: '10.30.0.2');
            $b = $this->intento('nadie-politica@ejemplo.test', ip: '10.30.0.3');
            $this->assertSame($a->status(), $b->status());
            $this->assertSame(session('errors')?->get('email'), session('errors')?->get('email'));
        }
        $this->assertSame($this->fallos(self::CORREO, '10.30.0.2'), $this->fallos('nadie-politica@ejemplo.test', '10.30.0.3'));

        $a = $this->intento(ip: '10.30.0.2');
        $b = $this->intento('nadie-politica@ejemplo.test', ip: '10.30.0.3');
        $this->assertBloqueado($a);
        $this->assertBloqueado($b);
        $this->assertSame($a->headers->get('Retry-After'), $b->headers->get('Retry-After'));
    }

    public function test_correos_con_distintas_mayusculas_comparten_contadores(): void
    {
        $this->intento('POLITICA@Ejemplo.TEST');
        $this->intento('  politica@ejemplo.test ');
        $this->intento('Politica@Ejemplo.Test');

        $this->assertSame(3, $this->fallos());
        $this->assertSame(3, $this->solicitudes());
    }

    public function test_cada_ip_tiene_sus_contadores(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->intento(ip: '10.30.0.4');
        }
        $this->assertBloqueado($this->intento(ip: '10.30.0.4'));
        $this->intento(clave: self::CLAVE, ip: '10.30.0.5')->assertRedirect(config('fortify.home'));
        $this->assertAuthenticated();
        // La misma IP en otra notación (IPv4 mapeada en IPv6) es la misma IP.
        $this->assertSame(
            ClavesDeLimitador::correoEIp('login-fallos', self::CORREO, '2001:db8::1'),
            ClavesDeLimitador::correoEIp('login-fallos', self::CORREO, '2001:0DB8:0000::0001'),
        );
    }

    public function test_json_recibe_429_con_el_mismo_mensaje(): void
    {
        $this->sembrarFallos(5);
        $this->withServerVariables(['REMOTE_ADDR' => self::IP])
            ->postJson('/login', ['email' => self::CORREO, 'password' => 'x'])
            ->assertStatus(429)->assertHeader('Retry-After')
            ->assertExactJson(['message' => InicioDeSesion::MENSAJE_BLOQUEO]);
    }

    // ── Dos pasos ───────────────────────────────────────────────────────

    public function test_con_dos_pasos_la_contrasena_sola_no_reinicia_y_el_codigo_si(): void
    {
        [, $secreto, $google] = $this->conDosPasos();
        for ($i = 0; $i < 3; $i++) {
            $this->intento();
        }
        $this->assertSame(3, $this->fallos());

        $this->intento(clave: self::CLAVE)->assertRedirect(route('two-factor.login'));
        $this->assertGuest();
        $this->assertSame(3, $this->fallos(), 'validar solo la contraseña no reinicia');

        // Código incorrecto: no entra ni reinicia (y cuenta en el límite propio de dos pasos).
        $this->post(route('two-factor.login.store'), ['code' => '000000']);
        $this->assertGuest();
        $this->assertSame(3, $this->fallos(), 'un código incorrecto no reinicia');

        $this->post(route('two-factor.login.store'), ['code' => $google->getCurrentOtp($secreto)])->assertRedirect(config('fortify.home'));
        $this->assertAuthenticated();
        $this->assertSame(0, $this->fallos(), 'completar el segundo paso reinicia');
        $this->assertSame(4, $this->solicitudes(), 'el límite de solicitudes no se reinicia');
        $this->assertNull(session(InicioDeSesion::SESION_CONTADOR));
    }

    public function test_con_dos_pasos_un_codigo_de_recuperacion_valido_reinicia(): void
    {
        $this->conDosPasos();
        $this->intento();
        $this->intento();
        $this->intento(clave: self::CLAVE)->assertRedirect(route('two-factor.login'));

        $this->post(route('two-factor.login.store'), ['recovery_code' => 'recuperacion-uno-ficticio'])->assertRedirect(config('fortify.home'));
        $this->assertAuthenticated();
        $this->assertSame(0, $this->fallos());
    }

    public function test_abandonar_el_segundo_paso_no_reinicia(): void
    {
        $this->conDosPasos();
        for ($i = 0; $i < 4; $i++) {
            $this->intento();
        }
        $this->intento(clave: self::CLAVE)->assertRedirect(route('two-factor.login'));
        $this->assertGuest();

        // Abandona: vuelve al formulario sin completar el segundo paso. El contador sigue en 4.
        $this->get('/login')->assertOk();
        $this->assertSame(4, $this->fallos(), 'abandonar no reinicia');
        $this->assertNotNull(session(InicioDeSesion::SESION_CONTADOR), 'queda pendiente, sin datos legibles');
        $this->assertStringStartsWith('login-fallos:', session(InicioDeSesion::SESION_CONTADOR));

        // La 6.ª petición del minuto la para el límite de solicitudes; el contador de fallos sigue en 4.
        $this->assertBloqueado($this->intento(clave: self::CLAVE));
        $this->assertSame(4, $this->fallos());
    }

    public function test_con_dos_pasos_el_contador_bloquea_antes_de_pedir_el_codigo(): void
    {
        $this->conDosPasos();
        $this->sembrarFallos(5);
        $this->assertBloqueado($this->intento(clave: self::CLAVE));
        $this->assertNull(session('login.id'), 'no se llega a pedir el segundo paso');
    }

    // ── Claves (T-70) ───────────────────────────────────────────────────

    public function test_las_claves_no_contienen_correo_ni_ip_y_separan_propositos(): void
    {
        $s = ClavesDeLimitador::correoEIp('login-solicitudes', self::CORREO, self::IP);
        $f = ClavesDeLimitador::correoEIp('login-fallos', self::CORREO, self::IP);

        $this->assertMatchesRegularExpression('/^login-solicitudes:[0-9a-f]{64}$/', $s);
        $this->assertMatchesRegularExpression('/^login-fallos:[0-9a-f]{64}$/', $f);
        $this->assertNotSame(substr($s, -64), substr($f, -64), 'cada propósito tiene su secreto');
        $this->assertSame($s, ClavesDeLimitador::correoEIp('login-solicitudes', self::CORREO, self::IP), 'determinista');
        foreach ([$s, $f] as $k) {
            $this->assertStringNotContainsString('politica', $k);
            $this->assertStringNotContainsString('10.30', $k);
        }
        // No es un hash simple: no coincide con sha256 ni md5 del texto normalizado.
        $texto = self::CORREO."\x1F".self::IP;
        $this->assertNotContains(substr($s, -64), [hash('sha256', $texto), hash('sha256', self::CORREO.'|'.self::IP)]);

        // Con otra APP_KEY, otras claves (consecuencia documentada de la rotación).
        $original = config('app.key');
        config(['app.key' => 'base64:'.base64_encode(str_repeat('k', 32))]);
        $this->assertNotSame($s, ClavesDeLimitador::correoEIp('login-solicitudes', self::CORREO, self::IP));
        config(['app.key' => $original]);
        $this->assertSame($s, ClavesDeLimitador::correoEIp('login-solicitudes', self::CORREO, self::IP));

        $this->expectException(\RuntimeException::class);
        ClavesDeLimitador::clave('otro-proposito', 'x');
    }
}
