<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;

/**
 * Fase 8.0.3 (bloque D) · PoliticaDeInicioDeSesionTest con CACHE_STORE=database
 * (como XAMPP y producción). Con phpunit.mariadb.xml.dist valida MariaDB.
 */
class PoliticaDeInicioDeSesionConCacheEnBaseDeDatosTest extends PoliticaDeInicioDeSesionTest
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

    public function test_la_tabla_cache_no_guarda_correo_ni_ip(): void
    {
        $this->assertSame('database', config('cache.default'));
        for ($i = 0; $i < 6; $i++) {
            $this->intento();
        }
        $this->intento('nadie-politica@ejemplo.test', ip: '10.30.0.77');

        $filas = DB::table('cache')->get();
        $this->assertGreaterThanOrEqual(4, $filas->count());
        foreach ($filas as $f) {
            foreach (['politica', 'ejemplo.test', '10.30.0'] as $dato) {
                $this->assertStringNotContainsString($dato, $f->key);
                $this->assertStringNotContainsString($dato, (string) $f->value);
            }
        }
    }
}
