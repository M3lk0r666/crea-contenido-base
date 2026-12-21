<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;

/**
 * Fase 8.0.3 (H-8.0.3-05) · AtomicidadDeInicioDeSesionTest con CACHE_STORE=database:
 * los bloqueos viven en la tabla `cache_locks` (la de la migración original de
 * caché; no hace falta otra). Con phpunit.mariadb.xml.dist valida MariaDB.
 */
class AtomicidadDeInicioDeSesionConCacheEnBaseDeDatosTest extends AtomicidadDeInicioDeSesionTest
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

    public function test_los_bloqueos_usan_cache_locks_sin_correo_ni_ip(): void
    {
        $this->assertSame('database', config('cache.default'));
        $nombres = [];
        DB::listen(function ($consulta) use (&$nombres) {
            if (str_contains($consulta->sql, 'cache_locks')) {
                $nombres[] = json_encode($consulta->bindings);
            }
        });

        $this->post('/login', ['email' => 'Atomico@Ejemplo.test', 'password' => 'equivocada']);
        $this->flushSession();
        $this->post('/login', ['email' => 'atomico@ejemplo.test', 'password' => 'Clave-Ficticia-Atomica-1'])->assertRedirect();

        $this->assertNotEmpty($nombres, 'se usaron bloqueos en la base');
        $todo = implode("\n", $nombres);
        $this->assertStringContainsString('bloqueo:login-fallos:', $todo);
        $this->assertStringNotContainsStringIgnoringCase('atomico@ejemplo.test', $todo);
        $this->assertStringNotContainsString('127.0.0.1', $todo);
        $this->assertSame(0, DB::table('cache_locks')->count(), 'todos liberados');
    }
}
