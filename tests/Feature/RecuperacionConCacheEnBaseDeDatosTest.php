<?php

namespace Tests\Feature;

use App\Support\RecuperacionDeContrasena;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/**
 * Fase 6.7.5.1 (H.3, D.7): los límites de recuperación con la caché en la base
 * de datos, como en XAMPP y producción. La aplicación se arranca con
 * CACHE_STORE=database y SESSION_DRIVER=database desde el principio.
 */
class RecuperacionConCacheEnBaseDeDatosTest extends TestCase
{
    use RefreshDatabase;

    private array $antes = [];

    protected function setUp(): void
    {
        foreach (['CACHE_STORE' => 'database', 'SESSION_DRIVER' => 'database'] as $k => $v) {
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

    public function test_los_contadores_viven_en_la_tabla_cache_y_no_guardan_el_correo(): void
    {
        $this->assertSame('database', config('cache.default'));
        Notification::fake();

        for ($i = 0; $i < 5; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => '10.9.0.1'])
                ->post('/forgot-password', ['email' => "Persona.Unica{$i}@empresa-ficticia.test"])->assertStatus(302);
        }
        $this->withServerVariables(['REMOTE_ADDR' => '10.9.0.1'])
            ->post('/forgot-password', ['email' => 'otra@empresa-ficticia.test'])->assertStatus(429)
            ->assertSee(RecuperacionDeContrasena::MENSAJE_LIMITE);

        $claves = DB::table('cache')->pluck('key')->implode(' ');
        $this->assertNotSame('', $claves, 'Los contadores deben estar en la tabla cache.');
        $this->assertStringNotContainsStringIgnoringCase('persona.unica', $claves);
        $this->assertStringNotContainsStringIgnoringCase('empresa-ficticia', $claves);
        $this->assertStringNotContainsString('10.9.0.1', $claves);
    }

    public function test_el_contador_por_correo_se_lee_de_la_tabla_y_no_de_la_memoria(): void
    {
        Notification::fake();
        for ($i = 0; $i < 3; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => "10.9.1.{$i}"])
                ->post('/forgot-password', ['email' => 'persistente@empresa-ficticia.test'])->assertStatus(302);
        }

        // El contador está en la tabla (DatabaseStore la consulta en cada
        // solicitud). La prueba entre procesos de verdad se hace en MariaDB con
        // el servidor HTTP de varios procesos.
        $this->assertTrue(DB::table('cache')->where('value', 'i:3;')->exists(), 'El contador por correo vale 3 en la tabla.');

        $this->withServerVariables(['REMOTE_ADDR' => '10.9.1.9'])
            ->post('/forgot-password', ['email' => 'PERSISTENTE@empresa-ficticia.test'])->assertStatus(429);
    }
}
