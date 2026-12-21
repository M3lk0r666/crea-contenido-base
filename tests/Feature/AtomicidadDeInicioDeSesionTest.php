<?php

namespace Tests\Feature;

use App\Support\ClavesDeLimitador;
use App\Support\InicioDeSesion;
use App\Models\User;
use Illuminate\Auth\Events\Attempting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use RuntimeException;
use Tests\TestCase;

/**
 * Fase 8.0.3 (H-8.0.3-05) · Mecánica de los bloqueos por clave de los
 * limitadores del inicio de sesión. La concurrencia real entre procesos se
 * comprueba con tests/Herramientas/concurrencia_limitador.php y
 * concurrencia_http.py (GUIA §18); aquí, lo que se puede fijar en un proceso:
 * bloqueos por clave (no globales), bloqueo no disponible, liberación ante
 * excepciones, nombres sin correo ni IP y recuperación posterior.
 */
class AtomicidadDeInicioDeSesionTest extends TestCase
{
    use RefreshDatabase;

    private const CORREO = 'atomico@ejemplo.test';

    private const OTRO = 'otro.atomico@ejemplo.test';

    private const CLAVE = 'Clave-Ficticia-Atomica-1';

    private const IP = '10.20.0.1';

    /** @var list<array{nivel: string, mensaje: string, contexto: array}> */
    private array $registro = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-01 10:00:00');
        User::factory()->create(['email' => self::CORREO, 'password' => Hash::make(self::CLAVE)]);
        User::factory()->create(['email' => self::OTRO, 'password' => Hash::make(self::CLAVE)]);
        Event::listen(MessageLogged::class, fn (MessageLogged $e) => $this->registro[] = ['nivel' => $e->level, 'mensaje' => $e->message, 'contexto' => $e->context]);
    }

    protected function tearDown(): void
    {
        $this->travelBack();
        parent::tearDown();
    }

    private function intento(string $correo, string $clave, string $ip = self::IP)
    {
        $this->flushSession();

        return $this->withServerVariables(['REMOTE_ADDR' => $ip])->post('/login', ['email' => $correo, 'password' => $clave]);
    }

    private function claveFallos(string $correo, string $ip = self::IP): string
    {
        return ClavesDeLimitador::correoEIp('login-fallos', $correo, $ip);
    }

    private function claveSolicitudes(string $correo, string $ip = self::IP): string
    {
        return md5('login'.ClavesDeLimitador::correoEIp('login-solicitudes', $correo, $ip));
    }

    private function tomar(string $clave)
    {
        $bloqueo = Cache::store(config('cache.limiter'))->getStore()->lock('bloqueo:'.$clave, 30);
        $this->assertTrue($bloqueo->get(), 'el bloqueo estaba libre');

        return $bloqueo;
    }

    public function test_sin_bloqueo_del_contador_de_fallos_responde_429_sin_validar_nada(): void
    {
        config(['auth.bloqueo_de_limitador.espera' => 0]);
        $intentos = 0;
        Event::listen(Attempting::class, function () use (&$intentos) {
            $intentos++;
        });
        $bloqueo = $this->tomar($this->claveFallos(self::CORREO));

        $r = $this->intento(self::CORREO, 'equivocada');

        $r->assertStatus(429)->assertHeader('Retry-After', '1')->assertSee(InicioDeSesion::MENSAJE_BLOQUEO);
        $this->assertSame(0, $intentos, 'no se validó la contraseña sin protección');
        $this->assertSame(0, RateLimiter::attempts($this->claveFallos(self::CORREO)), 'no se sumó ningún fallo');
        $this->assertGuest();
        $ocupado = array_values(array_filter($this->registro, fn ($r) => str_starts_with($r['mensaje'], 'Limitador ocupado')));
        $this->assertCount(1, $ocupado, 'el registro distingue «ocupado» de «límite alcanzado»');
        $this->assertSame(['proposito' => 'login-fallos'], $ocupado[0]['contexto']);
        $this->assertStringNotContainsString(self::CORREO, json_encode($this->registro));
        $this->assertStringNotContainsString(self::IP, json_encode($this->registro));

        // Recuperación: liberado el bloqueo, el acceso vuelve a funcionar.
        $bloqueo->release();
        $this->intento(self::CORREO, self::CLAVE)->assertRedirect();
        $this->assertAuthenticated();
    }

    public function test_sin_bloqueo_del_limite_de_solicitudes_responde_429_sin_contar(): void
    {
        config(['auth.bloqueo_de_limitador.espera' => 0]);
        $bloqueo = $this->tomar($this->claveSolicitudes(self::CORREO));

        $this->intento(self::CORREO, self::CLAVE)->assertStatus(429)->assertHeader('Retry-After', '1');

        $this->assertSame(0, RateLimiter::attempts($this->claveSolicitudes(self::CORREO)));
        $this->assertGuest();
        $this->assertSame('login-solicitudes', collect($this->registro)->firstWhere('mensaje', 'Limitador ocupado: no se obtuvo el bloqueo a tiempo')['contexto']['proposito']);
        $bloqueo->release();
        $this->intento(self::CORREO, self::CLAVE)->assertRedirect();
        $this->assertAuthenticated();
    }

    public function test_el_limite_alcanzado_no_se_registra_como_ocupado(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->intento(self::CORREO, 'equivocada');
        }
        $this->intento(self::CORREO, 'equivocada')->assertStatus(429);

        $this->assertSame([], array_values(array_filter($this->registro, fn ($r) => str_starts_with($r['mensaje'], 'Limitador ocupado'))));
    }

    public function test_los_bloqueos_son_por_clave_no_globales(): void
    {
        config(['auth.bloqueo_de_limitador.espera' => 0]);
        $bloqueo = $this->tomar($this->claveFallos(self::CORREO));

        $inicio = microtime(true);
        $this->intento(self::OTRO, self::CLAVE)->assertRedirect();     // otra cuenta, misma IP
        $this->assertAuthenticated();
        $this->post('/logout');
        $this->intento(self::CORREO, self::CLAVE, '10.20.0.2')->assertRedirect();   // misma cuenta, otra IP
        $this->assertAuthenticated();

        $this->assertLessThan(5, microtime(true) - $inicio, 'nadie esperó el bloqueo ajeno');
        $this->assertSame([], array_values(array_filter($this->registro, fn ($r) => str_starts_with($r['mensaje'], 'Limitador ocupado'))));
        $bloqueo->release();
    }

    public function test_una_excepcion_dentro_de_la_operacion_protegida_libera_los_bloqueos(): void
    {
        Event::listen(Attempting::class, fn () => throw new RuntimeException('falla deliberada de la prueba'));

        try {
            $this->withoutExceptionHandling()->intento(self::CORREO, self::CLAVE);
            $this->fail('La excepción no se ocultó: debía propagarse.');
        } catch (RuntimeException $e) {
            $this->assertSame('falla deliberada de la prueba', $e->getMessage());
        }

        foreach ([$this->claveFallos(self::CORREO), $this->claveSolicitudes(self::CORREO)] as $clave) {
            $libre = Cache::store(config('cache.limiter'))->getStore()->lock('bloqueo:'.$clave, 5);
            $this->assertTrue($libre->get(), 'el bloqueo quedó liberado');
            $libre->release();
        }
    }

    public function test_dentro_del_pipeline_el_bloqueo_es_reentrante_con_dos_pasos(): void
    {
        // Contraseña correcta con 2FA: el contador NO se reinicia en el primer paso y el pipeline no se bloquea a sí mismo.
        $u = User::where('email', self::CORREO)->first();
        $google = new \PragmaRX\Google2FA\Google2FA;
        $secreto = $google->generateSecretKey();
        $u->forceFill(['two_factor_secret' => encrypt($secreto), 'two_factor_recovery_codes' => encrypt('[]'), 'two_factor_confirmed_at' => now()])->save();

        $this->intento(self::CORREO, 'equivocada');
        $this->intento(self::CORREO, 'equivocada');
        $this->flushSession();
        $this->withServerVariables(['REMOTE_ADDR' => self::IP])->post('/login', ['email' => self::CORREO, 'password' => self::CLAVE])
            ->assertRedirect(route('two-factor.login'));
        $this->assertSame(2, RateLimiter::attempts($this->claveFallos(self::CORREO)), 'la contraseña sola no reinicia');

        $this->withServerVariables(['REMOTE_ADDR' => self::IP])->post(route('two-factor.login.store'), ['code' => $google->getCurrentOtp($secreto)])->assertRedirect();
        $this->assertAuthenticated();
        $this->assertSame(0, RateLimiter::attempts($this->claveFallos(self::CORREO)), 'el segundo paso completo sí reinicia');
        $this->assertSame(3, RateLimiter::attempts($this->claveSolicitudes(self::CORREO)), 'las solicitudes no se reinician');
    }

    public function test_si_el_bloqueo_no_esta_disponible_al_completar_dos_pasos_entra_y_no_reinicia(): void
    {
        $u = User::where('email', self::CORREO)->first();
        $google = new \PragmaRX\Google2FA\Google2FA;
        $secreto = $google->generateSecretKey();
        $u->forceFill(['two_factor_secret' => encrypt($secreto), 'two_factor_recovery_codes' => encrypt('[]'), 'two_factor_confirmed_at' => now()])->save();
        $this->intento(self::CORREO, 'equivocada');
        $this->flushSession();
        $this->withServerVariables(['REMOTE_ADDR' => self::IP])->post('/login', ['email' => self::CORREO, 'password' => self::CLAVE]);

        config(['auth.bloqueo_de_limitador.espera' => 0]);
        $bloqueo = $this->tomar($this->claveFallos(self::CORREO));
        $this->withServerVariables(['REMOTE_ADDR' => self::IP])->post(route('two-factor.login.store'), ['code' => $google->getCurrentOtp($secreto)])->assertRedirect();

        $this->assertAuthenticated();
        $this->assertSame(1, RateLimiter::attempts($this->claveFallos(self::CORREO)), 'lado seguro: el contador queda hasta que expire');
        $bloqueo->release();
    }

    public function test_la_ventana_expira_con_los_bloqueos(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->intento(self::CORREO, 'equivocada');
        }
        $this->intento(self::CORREO, self::CLAVE)->assertStatus(429);

        $this->travel(61)->seconds();
        $this->intento(self::CORREO, self::CLAVE)->assertRedirect();
        $this->assertAuthenticated();
    }

    private static function excepcion(int $codigo, string $estado = 'HY000'): \Illuminate\Database\QueryException
    {
        $pdo = new \PDOException('simulado');
        $pdo->errorInfo = [$estado, $codigo, 'simulado'];

        return new \Illuminate\Database\QueryException('mysql', 'update `cache_locks` …', [], $pdo);
    }

    public function test_los_choques_transitorios_de_la_base_se_reintentan_y_los_demas_errores_no_se_ocultan(): void
    {
        $this->assertTrue(\App\Support\BloqueoDeLimitador::esConflictoTransitorio(self::excepcion(1213, '40001')), 'deadlock de MariaDB');
        $this->assertTrue(\App\Support\BloqueoDeLimitador::esConflictoTransitorio(self::excepcion(1205)), 'lock wait timeout');
        $this->assertFalse(\App\Support\BloqueoDeLimitador::esConflictoTransitorio(self::excepcion(1146, '42S02')), 'tabla inexistente: error real');

        $tomar = new \ReflectionMethod(\App\Support\BloqueoDeLimitador::class, 'tomar');

        // Dos choques y luego libre: se toma dentro de la espera.
        $choca = new class
        {
            public int $n = 0;
        };
        $bloqueo = new class($choca) implements \Illuminate\Contracts\Cache\Lock
        {
            public function __construct(private object $estado) {}

            public function get($callback = null)
            {
                if ($this->estado->n++ < 2) {
                    $pdo = new \PDOException('simulado');
                    $pdo->errorInfo = ['40001', 1213, 'Deadlock'];
                    throw new \Illuminate\Database\QueryException('mysql', 'update `cache_locks` …', [], $pdo);
                }

                return true;
            }

            public function block($seconds, $callback = null)
            {
                return $this->get();
            }

            public function release()
            {
                return true;
            }

            public function owner()
            {
                return 'prueba';
            }

            public function forceRelease() {}
        };
        $this->assertTrue($tomar->invoke(null, $bloqueo, 2));
        $this->assertSame(3, $choca->n);

        // Un error real de la base se propaga (no se toma por «ocupado»).
        $roto = new class implements \Illuminate\Contracts\Cache\Lock
        {
            public function get($callback = null)
            {
                $pdo = new \PDOException('simulado');
                $pdo->errorInfo = ['42S02', 1146, 'Table doesn\'t exist'];
                throw new \Illuminate\Database\QueryException('mysql', 'insert into `cache_locks` …', [], $pdo);
            }

            public function block($seconds, $callback = null)
            {
                return $this->get();
            }

            public function release()
            {
                return true;
            }

            public function owner()
            {
                return 'prueba';
            }

            public function forceRelease() {}
        };
        $this->expectException(\Illuminate\Database\QueryException::class);
        $tomar->invoke(null, $roto, 1);
    }
}
