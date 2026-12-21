<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\File;

/**
 * Fase 8.0.3 (bloque D) · PoliticaDeInicioDeSesionTest con la caché en archivos,
 * en una carpeta propia de pruebas (storage/framework/testing/cache-archivos),
 * nunca en la caché habitual.
 */
class PoliticaDeInicioDeSesionConCacheEnArchivosTest extends PoliticaDeInicioDeSesionTest
{
    private string $carpeta;

    protected function setUp(): void
    {
        parent::setUp();
        $this->carpeta = storage_path('framework/testing/cache-archivos-'.getmypid());
        config(['cache.default' => 'file', 'cache.stores.file.path' => $this->carpeta, 'cache.stores.file.lock_path' => $this->carpeta]);
        app('cache')->forgetDriver('file');
        // El RateLimiter ya existe (con los limitadores definidos al arrancar): solo se le cambia el almacén.
        $limitador = app(\Illuminate\Cache\RateLimiter::class);
        (fn () => $this->cache = app('cache')->store('file'))->call($limitador);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->carpeta);
        parent::tearDown();
    }

    public function test_los_archivos_de_cache_no_guardan_correo_ni_ip(): void
    {
        $this->assertSame('file', config('cache.default'));
        for ($i = 0; $i < 3; $i++) {
            $this->intento();
        }
        $archivos = File::allFiles($this->carpeta);
        $this->assertNotEmpty($archivos);
        foreach ($archivos as $a) {
            $contenido = File::get($a->getPathname());
            foreach (['politica', 'ejemplo.test', '10.30.0'] as $dato) {
                $this->assertStringNotContainsString($dato, $contenido);
                $this->assertStringNotContainsString($dato, $a->getPathname());
            }
        }
    }
}
