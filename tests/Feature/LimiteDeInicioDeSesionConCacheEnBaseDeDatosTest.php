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

        // El contador de la ruta (throttle:login) se guarda con la clave en md5.
        $claves = DB::table('cache')->pluck('key')->all();
        $this->assertContains(config('cache.prefix').md5('login'.'persona.unica@empresa-ficticia.test|10.20.9.9'), $claves);

        // Hallazgo T-70 (8.0.1, sin corregir): Fortify, además, guarda su propio
        // contador con el correo y la IP en claro dentro de la clave. Se registra
        // como hallazgo; esta prueba no fija ese comportamiento como correcto.
    }
}
