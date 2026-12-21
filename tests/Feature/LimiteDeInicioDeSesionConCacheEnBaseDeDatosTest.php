<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;

/**
 * Fase 8.0.1 (T-65, G.4) · Los mismos casos de LimiteDeInicioDeSesionTest con la
 * caché persistente en la base de datos (CACHE_STORE=database), como en XAMPP y
 * producción. Corre con el motor de la suite: SQLite en memoria en phpunit.xml y
 * MariaDB con phpunit.mariadb.xml.dist. Solo la ejecución con MariaDB valida la
 * caché persistente en ese motor.
 */
class LimiteDeInicioDeSesionConCacheEnBaseDeDatosTest extends LimiteDeInicioDeSesionTest
{
    private array $antes = [];

    protected function setUp(): void
    {
        foreach (['CACHE_STORE' => 'database'] as $k => $v) {
            $this->antes[$k] = getenv($k);
            putenv("{$k}={$v}");
            $_ENV[$k] = $_SERVER[$k] = $v;
        }

        parent::setUp();
    }

    protected function tearDown(): void
    {
        parent::tearDown();

        foreach ($this->antes as $k => $v) {
            putenv($v === false ? $k : "{$k}={$v}");
            $_ENV[$k] = $_SERVER[$k] = $v === false ? null : $v;
        }
    }

    public function test_los_contadores_viven_en_la_tabla_cache(): void
    {
        $this->assertSame('database', config('cache.default'));

        for ($i = 0; $i < 6; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => '10.20.9.9'])
                ->post('/login', ['email' => 'persona.unica@empresa-ficticia.test', 'password' => 'x']);
        }

        // Fase 8.0.3 (T-70): los dos contadores viven en la tabla, con claves HMAC.
        $claves = DB::table('cache')->pluck('key')->all();
        $solicitudes = \App\Support\ClavesDeLimitador::correoEIp('login-solicitudes', 'persona.unica@empresa-ficticia.test', '10.20.9.9');
        $fallos = \App\Support\ClavesDeLimitador::correoEIp('login-fallos', 'persona.unica@empresa-ficticia.test', '10.20.9.9');
        $this->assertContains(config('cache.prefix').md5('login'.$solicitudes), $claves, 'límite de solicitudes (throttle:login)');
        $this->assertContains(config('cache.prefix').$fallos, $claves, 'contador de fallos');

        // Y ninguna clave ni valor guarda el correo o la IP en claro.
        foreach (DB::table('cache')->get() as $fila) {
            foreach (['persona.unica', 'empresa-ficticia', '10.20.9.9'] as $dato) {
                $this->assertStringNotContainsString($dato, $fila->key);
                $this->assertStringNotContainsString($dato, (string) $fila->value);
            }
        }
    }
}
