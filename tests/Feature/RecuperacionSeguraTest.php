<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\RestablecerContrasena;
use App\Support\RecuperacionDeContrasena;
use Illuminate\Cache\RateLimiter;
use Illuminate\Contracts\Cache\Lock;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Testing\TestResponse;
use Laravel\Fortify\Contracts\FailedPasswordResetLinkRequestResponse;
use Laravel\Fortify\Contracts\SuccessfulPasswordResetLinkRequestResponse;
use RuntimeException;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\Exception\UnexpectedResponseException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;
use Tests\TestCase;

/**
 * Fase 6.7.5.1: recuperación de contraseña sin enumeración de cuentas
 * (T-60a), con límites (T-60b), sin errores 500 por fallos del correo (T-61) y
 * con el ciclo de vida de los tokens comprobado.
 */
class RecuperacionSeguraTest extends TestCase
{
    use RefreshDatabase;

    private const CORREO = 'ana@empresa-ficticia.test';

    private const INEXISTENTE = 'nadie@empresa-ficticia.test';

    protected function setUp(): void
    {
        parent::setUp();
        app(RateLimiter::class)->clear('x');
    }

    private function usuario(string $correo = self::CORREO): User
    {
        return User::factory()->create(['email' => $correo]);
    }

    /** Transporte de correo que se comporta como se le indique. */
    private function transporte(callable $alEnviar): void
    {
        app()->forgetInstance('mail.manager');
        app()->forgetInstance('mailer');
        Mail::clearResolvedInstances();
        Mail::extend('controlado', fn () => new class($alEnviar) extends AbstractTransport
        {
            public function __construct(private $alEnviar)
            {
                parent::__construct();
            }

            protected function doSend(SentMessage $message): void
            {
                ($this->alEnviar)($message);
            }

            public function __toString(): string
            {
                return 'controlado://';
            }
        });
        config(['mail.mailers.controlado' => ['transport' => 'controlado'], 'mail.default' => 'controlado']);
    }

    private function rechazo501(): void
    {
        $this->transporte(function () {
            throw new UnexpectedResponseException('Expected response code "250/251/252" but got code "501", with message "501 5.1.4 Recipient address reserved by RFC 2606".', 501);
        });
    }

    private function pedir(string $correo, array $servidor = []): TestResponse
    {
        return $this->withServerVariables($servidor + ['REMOTE_ADDR' => '10.0.0.1'])
            ->from('/forgot-password')->post('/forgot-password', ['email' => $correo]);
    }

    private function tokens(): int
    {
        return DB::table('password_reset_tokens')->count();
    }

    /**
     * Lo que ve quien pide el enlace, sin lo que cambia en cada solicitud: la
     * fecha, la cookie y cuántas solicitudes le quedan a ese correo (cuenta
     * igual con y sin cuenta; se comprueba aparte).
     */
    private function huella(TestResponse $r): array
    {
        $cabeceras = collect($r->headers->all())->except(['date', 'set-cookie', 'x-ratelimit-remaining'])->all();

        return [$r->getStatusCode(), $r->headers->get('Location'), session('status'), session('errors')?->all(), $cabeceras];
    }

    // ── T-60a: respuesta neutra ────────────────────────────────────────

    public function test_con_cuenta_sin_cuenta_en_espera_y_con_fallo_responden_exactamente_igual(): void
    {
        Notification::fake();
        $this->usuario();

        $huellas = [];
        $huellas['inexistente'] = $this->huella($this->pedir(self::INEXISTENTE));
        $this->flushSession();
        $huellas['existente'] = $this->huella($this->pedir(self::CORREO));
        $this->flushSession();
        $huellas['en-espera'] = $this->huella($this->pedir(self::CORREO));   // broker: RESET_THROTTLED
        $this->flushSession();

        Notification::assertSentToTimes(User::first(), RestablecerContrasena::class, 1);

        DB::table('password_reset_tokens')->delete();
        $this->rechazo501();
        $huellas['rechazo-smtp'] = $this->huella($this->pedir(self::CORREO));

        $primera = reset($huellas);
        foreach ($huellas as $caso => $h) {
            $this->assertSame($primera, $h, "La respuesta para «{$caso}» difiere: ".json_encode([$primera, $h]));
        }
        $this->assertSame(302, $primera[0]);
        $this->assertSame(route('password.request'), $primera[1]);
        $this->assertSame(RecuperacionDeContrasena::MENSAJE_NEUTRO, $primera[2]);
        $this->assertNull($primera[3]);
    }

    public function test_la_pantalla_muestra_un_aviso_informativo_que_no_afirma_el_envio(): void
    {
        $this->pedir(self::INEXISTENTE);
        $html = $this->get('/forgot-password')->assertOk()->getContent();

        $this->assertStringContainsString('data-respuesta-neutra', $html);
        $this->assertStringContainsString('ui-aviso-info', $html);
        $this->assertStringContainsString('role="status"', $html);
        $this->assertStringContainsString(RecuperacionDeContrasena::MENSAJE_NEUTRO, $html);
        $this->assertStringContainsString('carpeta de correo no deseado', $html);
        $this->assertStringNotContainsString('ui-aviso-exito', $html);
        $this->assertStringNotContainsString('Le hemos enviado', $html);
        $this->assertStringNotContainsString('No encontramos', $html);
    }

    public function test_json_responde_igual_con_y_sin_cuenta(): void
    {
        Notification::fake();
        $this->usuario();

        $a = $this->postJson('/forgot-password', ['email' => self::CORREO]);
        $b = $this->postJson('/forgot-password', ['email' => self::INEXISTENTE]);

        $a->assertOk()->assertExactJson(['message' => RecuperacionDeContrasena::MENSAJE_NEUTRO]);
        $b->assertOk()->assertExactJson(['message' => RecuperacionDeContrasena::MENSAJE_NEUTRO]);
    }

    public function test_los_contratos_de_fortify_tambien_responden_neutro(): void
    {
        foreach ([SuccessfulPasswordResetLinkRequestResponse::class,
            FailedPasswordResetLinkRequestResponse::class] as $contrato) {
            foreach ([Password::RESET_LINK_SENT, Password::INVALID_USER, Password::RESET_THROTTLED] as $estado) {
                $r = app($contrato, ['status' => $estado])->toResponse(request());
                $this->assertSame(RecuperacionDeContrasena::MENSAJE_NEUTRO, $r->getSession()?->get('status') ?? session('status'));
            }
        }
    }

    // ── B.2: validaciones normales ─────────────────────────────────────

    public function test_vacio_formato_incorrecto_y_demasiado_largo_son_validaciones_normales(): void
    {
        foreach (['', 'no-es-un-correo', 'ana@', str_repeat('a', 250).'@empresa-ficticia.test', ['a@b.test']] as $valor) {
            $this->flushSession();
            $r = $this->from('/forgot-password')->post('/forgot-password', ['email' => $valor]);
            $r->assertStatus(302)->assertSessionHasErrors('email')->assertSessionMissing('status');
        }

        $this->assertSame(0, $this->tokens());
    }

    public function test_el_mensaje_de_validacion_no_depende_de_la_cuenta(): void
    {
        $this->usuario('ANA@empresa-ficticia.test');
        $a = $this->from('/forgot-password')->post('/forgot-password', ['email' => 'ANA@']);
        $errA = session('errors')->get('email');
        $this->flushSession();
        $b = $this->from('/forgot-password')->post('/forgot-password', ['email' => 'nadie@']);

        $this->assertSame($errA, session('errors')->get('email'));
    }

    // ── T-61: fallos del correo ────────────────────────────────────────

    public function test_un_rechazo_del_destinatario_no_es_un_500_y_se_registra_saneado(): void
    {
        Log::spy();
        $this->usuario();
        $this->rechazo501();

        $this->pedir(self::CORREO)->assertStatus(302)->assertSessionHas('status', RecuperacionDeContrasena::MENSAJE_NEUTRO);

        Log::shouldHaveReceived('warning')->withArgs(function (string $mensaje, array $c) {
            $permitidas = ['categoria', 'etiqueta', 'etapa', 'codigo', 'modalidad', 'recomendacion', 'flujo', 'excepcion'];

            return $mensaje === 'Fallo del correo saliente'
                && $c['flujo'] === 'restablecer'
                && $c['codigo'] === '501'
                && $c['categoria'] === 'mensaje-rechazado'
                && array_diff(array_keys($c), $permitidas) === []
                && ! str_contains(json_encode($c), self::CORREO)
                && ! str_contains(json_encode($c), 'reset-password')
                && ! str_contains(json_encode($c), 'RFC 2606');
        })->once();
        Log::shouldNotHaveReceived('error');
    }

    public function test_cada_fallo_esperado_del_transporte_responde_neutro(): void
    {
        $this->usuario();
        $fallos = [
            'rechazo temporal 450' => new UnexpectedResponseException('Expected response code "250/251/252" but got code "450", with message "450 4.2.0 Mailbox busy".', 450),
            'buzón inexistente 550' => new UnexpectedResponseException('Expected response code "250/251/252" but got code "550", with message "550 5.1.1 No such user".', 550),
            'autenticación 535' => new TransportException('Failed to authenticate on SMTP server with username "usuario-ficticio" using the following authenticators: "LOGIN".', 535),
            'servidor inaccesible' => new TransportException('Connection could not be established with host "127.0.0.1:2799": stream_socket_client(): Unable to connect to 127.0.0.1:2799 (Connection refused)'),
            'tiempo agotado' => new TransportException('Connection to "127.0.0.1:2706" timed out.'),
            'certificado' => new TransportException('Unable to connect with STARTTLS: stream_socket_enable_crypto(): SSL operation failed with code 1. OpenSSL Error messages: error:0A000086:SSL routines::certificate verify failed'),
            'sin STARTTLS' => new TransportException('Unable to connect with STARTTLS: TLS required but neither TLS or STARTTLS are in use.'),
        ];

        foreach ($fallos as $caso => $error) {
            DB::table('password_reset_tokens')->delete();
            $this->travel(16)->minutes();   // fuera de la ventana de los límites
            $this->flushSession();
            $this->transporte(fn () => throw $error);

            $this->pedir(self::CORREO, ['REMOTE_ADDR' => '10.1.'.crc32($caso) % 250 .'.1'])
                ->assertStatus(302)
                ->assertSessionHas('status', RecuperacionDeContrasena::MENSAJE_NEUTRO);
            $this->assertSame(0, $this->tokens(), "«{$caso}»: el token de un envío que no salió debe borrarse.");
        }
    }

    public function test_un_error_que_no_es_del_correo_no_se_oculta(): void
    {
        $this->usuario();
        $this->transporte(fn () => throw new RuntimeException('Error de programación ficticio'));

        $this->withoutExceptionHandling();
        $this->expectException(RuntimeException::class);
        $this->pedir(self::CORREO);
    }

    // ── Tokens ─────────────────────────────────────────────────────────

    public function test_envio_aceptado_deja_un_token_valido_y_el_resultado_interno_es_enviado(): void
    {
        $this->transporte(fn () => null);
        $u = $this->usuario();

        $this->pedir(self::CORREO);

        $this->assertSame(1, $this->tokens());
        $this->assertSame(RecuperacionDeContrasena::ENVIADO, request()->attributes->get(RecuperacionDeContrasena::ATRIBUTO));
        $fila = DB::table('password_reset_tokens')->first();
        $this->assertSame($u->email, $fila->email);
        $this->assertStringStartsWith('$2y$', $fila->token, 'El token se guarda con hash, nunca en claro.');
    }

    public function test_resultado_incierto_conserva_el_token(): void
    {
        $this->usuario();
        $this->transporte(function () {
            $e = new TransportException('Connection to "127.0.0.1:2711" has been closed unexpectedly.');
            $e->appendDebug("[2026-12-10T21:00:00-06:00] > DATA\n[2026-12-10T21:00:00-06:00] < 354 Fin\r\n[2026-12-10T21:00:00-06:00] > .\n");
            throw $e;
        });

        $this->pedir(self::CORREO)->assertSessionHas('status', RecuperacionDeContrasena::MENSAJE_NEUTRO);

        $this->assertSame(1, $this->tokens(), 'Si el servidor pudo aceptar el mensaje, el token se conserva.');
        $this->assertSame(RecuperacionDeContrasena::ENVIO_INCIERTO, request()->attributes->get(RecuperacionDeContrasena::ATRIBUTO));
    }

    public function test_fallo_definitivo_borra_el_token_y_permite_pedir_otro_enseguida(): void
    {
        $u = $this->usuario();
        $this->rechazo501();
        $this->pedir(self::CORREO);
        $this->assertSame(0, $this->tokens());
        $this->assertSame(RecuperacionDeContrasena::ENVIO_RECHAZADO, request()->attributes->get(RecuperacionDeContrasena::ATRIBUTO));

        Notification::fake();
        $this->flushSession();
        $this->pedir(self::CORREO);
        Notification::assertSentTo($u, RestablecerContrasena::class);
        $this->assertSame(1, $this->tokens(), 'Sin el token huérfano, la espera de 60 s no bloquea el segundo intento.');
    }

    public function test_la_limpieza_tras_un_fallo_no_borra_el_token_de_otra_solicitud(): void
    {
        $this->usuario();
        $otro = null;
        $this->transporte(function () use (&$otro) {
            // Mientras este envío falla, otra solicitud ya reemplazó el token.
            $otro = Hash::make('token-de-otra-solicitud');
            DB::table('password_reset_tokens')->update(['token' => $otro, 'created_at' => now()]);
            throw new UnexpectedResponseException('Expected response code "250/251/252" but got code "501", with message "501 5.1.4 reservado".', 501);
        });

        $this->pedir(self::CORREO);

        $this->assertSame(1, $this->tokens());
        $this->assertSame($otro, DB::table('password_reset_tokens')->value('token'));
    }

    public function test_si_otra_solicitud_del_mismo_correo_sigue_ocupada_responde_neutro_sin_tocar_tokens(): void
    {
        Notification::fake();
        $this->usuario();
        $candado = \Mockery::mock(Lock::class);
        $candado->shouldReceive('block')->andThrow(new LockTimeoutException);
        Cache::shouldReceive('lock')
            ->withArgs(fn ($nombre) => str_starts_with($nombre, 'recuperacion|') && ! str_contains($nombre, 'empresa-ficticia'))
            ->andReturn($candado);

        $this->pedir(self::CORREO)->assertStatus(302)->assertSessionHas('status', RecuperacionDeContrasena::MENSAJE_NEUTRO);

        $this->assertSame(RecuperacionDeContrasena::OCUPADO, request()->attributes->get(RecuperacionDeContrasena::ATRIBUTO));
        $this->assertSame(0, $this->tokens());
        Notification::assertNothingSent();
    }

    public function test_el_candado_por_correo_no_deja_dos_solicitudes_a_la_vez(): void
    {
        $this->usuario();
        $dentro = [];
        $resultado = RecuperacionDeContrasena::enExclusiva(self::CORREO, function () use (&$dentro) {
            $dentro[] = 'primera';
            // Mientras la primera está dentro, una segunda con otra escritura del mismo correo no entra.
            $this->assertFalse(Cache::lock('recuperacion|'.RecuperacionDeContrasena::claveDeCorreo(' ANA@Empresa-Ficticia.test'), 5)->get());

            return 'hecho';
        });

        $this->assertSame('hecho', $resultado);
        $this->assertTrue(Cache::lock('recuperacion|'.RecuperacionDeContrasena::claveDeCorreo(self::CORREO), 5)->get(), 'Al terminar, el candado se libera.');
    }

    public function test_espera_del_broker_no_crea_otro_token_ni_reenvia(): void
    {
        Notification::fake();
        $u = $this->usuario();
        $this->pedir(self::CORREO);
        $antes = DB::table('password_reset_tokens')->value('token');
        $this->flushSession();
        $this->pedir(self::CORREO)->assertSessionHas('status', RecuperacionDeContrasena::MENSAJE_NEUTRO);

        Notification::assertSentToTimes($u, RestablecerContrasena::class, 1);
        $this->assertSame($antes, DB::table('password_reset_tokens')->value('token'));
        $this->assertSame(Password::RESET_THROTTLED, request()->attributes->get(RecuperacionDeContrasena::ATRIBUTO));
    }

    public function test_ciclo_de_vida_valido_invalido_caducado_reemplazado_y_consumido(): void
    {
        $u = $this->usuario();
        $broker = Password::broker();
        $nueva = ['password' => 'Nueva-Ficticia-6751', 'password_confirmation' => 'Nueva-Ficticia-6751'];
        $restablecer = fn (string $token) => $this->from('/reset-password/x')
            ->post('/reset-password', ['token' => $token, 'email' => $u->email] + $nueva);

        // Inválido.
        $restablecer('token-inventado')->assertSessionHasErrors('email');

        // Reemplazado: el primero deja de servir al pedir otro.
        $primero = $broker->createToken($u);
        Carbon::setTestNow(now()->addMinutes(2));
        $segundo = $broker->createToken($u);
        $this->flushSession();
        $restablecer($primero)->assertSessionHasErrors('email');

        // Caducado: 1 día y un minuto después.
        Carbon::setTestNow(now()->addMinutes((int) config('auth.passwords.users.expire') + 1));
        $this->flushSession();
        $restablecer($segundo)->assertSessionHasErrors('email');
        Carbon::setTestNow();

        // Válido y luego consumido.
        $tercero = $broker->createToken($u);
        $this->flushSession();
        $restablecer($tercero)->assertSessionHasNoErrors()->assertRedirect(route('login'));
        $this->assertTrue(Hash::check('Nueva-Ficticia-6751', $u->fresh()->password));
        $this->assertSame(0, $this->tokens(), 'Restablecer consume el token.');
        $this->flushSession();
        $restablecer($tercero)->assertSessionHasErrors('email');
    }

    public function test_restablecer_renueva_el_token_de_recordarme(): void
    {
        $u = $this->usuario();
        $u->forceFill(['remember_token' => 'recordarme-anterior-ficticio'])->save();
        $token = Password::broker()->createToken($u);

        $this->post('/reset-password', ['token' => $token, 'email' => $u->email,
            'password' => 'Nueva-Ficticia-6751', 'password_confirmation' => 'Nueva-Ficticia-6751']);

        $this->assertNotSame('recordarme-anterior-ficticio', $u->fresh()->remember_token);
    }

    // ── T-60b: límites ─────────────────────────────────────────────────

    public function test_limite_por_ip_cinco_por_minuto_igual_con_y_sin_cuenta(): void
    {
        Notification::fake();
        $this->usuario();

        foreach ([self::CORREO, 'x1@empresa-ficticia.test', 'x2@empresa-ficticia.test', 'x3@empresa-ficticia.test', 'x4@empresa-ficticia.test'] as $correo) {
            $this->flushSession();
            $this->pedir($correo)->assertStatus(302);
        }

        foreach ([self::INEXISTENTE, self::CORREO] as $correo) {
            $r = $this->pedir($correo)->assertStatus(429);
            $this->assertNotNull($r->headers->get('Retry-After'));
            $this->assertLessThanOrEqual(60, (int) $r->headers->get('Retry-After'));
            $r->assertSee(RecuperacionDeContrasena::MENSAJE_LIMITE)->assertSee('data-limite', false)->assertSee('role="alert"', false);
            $r->assertDontSee(RecuperacionDeContrasena::MENSAJE_NEUTRO);
        }

        // Otra IP no comparte el contador.
        $this->flushSession();
        $this->pedir('otro@empresa-ficticia.test', ['REMOTE_ADDR' => '10.0.0.2'])->assertStatus(302);

        // Pasado el minuto, vuelve a dejar.
        $this->travel(61)->seconds();
        $this->flushSession();
        $this->pedir('x9@empresa-ficticia.test')->assertStatus(302);
    }

    public function test_limite_por_correo_tres_cada_quince_minutos_con_variantes_de_escritura(): void
    {
        Notification::fake();
        $variantes = ['nadie@empresa-ficticia.test', 'NADIE@Empresa-Ficticia.test', '  nadie@empresa-ficticia.test  '];

        foreach ($variantes as $i => $correo) {
            $this->flushSession();
            $this->pedir($correo, ['REMOTE_ADDR' => "10.2.0.{$i}"])->assertStatus(302);
        }
        $this->pedir('Nadie@EMPRESA-ficticia.test', ['REMOTE_ADDR' => '10.2.0.9'])->assertStatus(429);

        // Otro correo desde las mismas IP sigue libre.
        $this->flushSession();
        $this->pedir('alguien@empresa-ficticia.test', ['REMOTE_ADDR' => '10.2.0.1'])->assertStatus(302);

        $this->travel(15)->minutes();
        $this->travel(1)->seconds();
        $this->flushSession();
        $this->pedir('nadie@empresa-ficticia.test', ['REMOTE_ADDR' => '10.2.0.8'])->assertStatus(302);
    }

    public function test_el_limite_por_correo_cuenta_igual_si_la_cuenta_existe(): void
    {
        Notification::fake();
        $this->usuario();
        $codigos = [];
        foreach ([self::CORREO, self::INEXISTENTE] as $correo) {
            for ($i = 0; $i < 4; $i++) {
                $this->flushSession();
                $r = $this->pedir($correo, ['REMOTE_ADDR' => '10.3.'.crc32($correo) % 200 .".{$i}"]);
                $codigos[$correo][] = [$r->getStatusCode(), $r->headers->get('X-RateLimit-Remaining')];
            }
        }

        $this->assertSame([302, 302, 302, 429], array_column($codigos[self::CORREO], 0));
        $this->assertSame($codigos[self::CORREO], $codigos[self::INEXISTENTE], 'Mismos códigos y mismos contadores con y sin cuenta.');
    }

    public function test_limite_de_restablecimiento_diez_por_minuto_por_ip(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->flushSession();
            $this->withServerVariables(['REMOTE_ADDR' => '10.4.0.1'])->from('/reset-password/x')
                ->post('/reset-password', ['token' => 'inventado', 'email' => self::INEXISTENTE, 'password' => 'x', 'password_confirmation' => 'x'])
                ->assertStatus(302);
        }

        $r = $this->withServerVariables(['REMOTE_ADDR' => '10.4.0.1'])
            ->post('/reset-password', ['token' => 'token-ficticio-del-formulario', 'email' => self::INEXISTENTE, 'password' => 'x', 'password_confirmation' => 'x'])
            ->assertStatus(429);
        $this->assertNotNull($r->headers->get('Retry-After'));
        $r->assertSee(RecuperacionDeContrasena::MENSAJE_LIMITE);
        $this->assertSame(1, substr_count($r->getContent(), 'token-ficticio-del-formulario'), 'El token vuelve solo en el campo oculto.');
    }

    public function test_login_y_dos_pasos_conservan_sus_limites(): void
    {
        $this->usuario();
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => self::CORREO, 'password' => 'incorrecta']);
        }
        $this->post('/login', ['email' => self::CORREO, 'password' => 'incorrecta'])->assertStatus(429);

        $rutas = collect(app('router')->getRoutes())->mapWithKeys(fn ($r) => [$r->getName() => $r->gatherMiddleware()]);
        $this->assertContains('throttle:login', $rutas['login.store']);
        $this->assertContains('throttle:two-factor', $rutas['two-factor.login.store']);
        $this->assertContains('throttle:recuperar-contrasena', $rutas['password.email']);
        $this->assertContains('throttle:restablecer-contrasena', $rutas['password.update']);
    }

    // ── D.4: identificador derivado ───────────────────────────────────

    public function test_identificador_del_correo_normalizado_y_derivado(): void
    {
        $base = RecuperacionDeContrasena::claveDeCorreo('nadie@empresa-ficticia.test');

        $this->assertSame($base, RecuperacionDeContrasena::claveDeCorreo(' NADIE@Empresa-Ficticia.TEST '));
        $this->assertNotSame($base, RecuperacionDeContrasena::claveDeCorreo('nadie2@empresa-ficticia.test'));
        // Fase 8.0.3 (T-70): «propósito:HMAC», con el secreto propio de la recuperación.
        $this->assertMatchesRegularExpression('/^recuperar-correo:[0-9a-f]{64}$/', $base);
        $this->assertStringNotContainsString('nadie', $base);
    }
}
