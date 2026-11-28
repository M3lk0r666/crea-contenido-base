<?php

namespace Tests\Feature;

use App\Enums\OutputMode;
use App\Models\Build;
use App\Models\Project;
use App\Services\Build\LimpiadorDeConstrucciones;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Limpieza de construcciones.
 *
 * Lo que se cuida aquí es que liberar disco no se lleve por delante ni el
 * historial ni el último archivo entregado: borrar de más es peor que no
 * borrar, porque lo que se borra no se puede volver a bajar.
 */
class LimpiarConstruccionesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('builds');
    }

    private function limpiador(): LimpiadorDeConstrucciones
    {
        return app(LimpiadorDeConstrucciones::class);
    }

    private function construccion(
        Project $proyecto,
        string $ruta,
        OutputMode $modo = OutputMode::SelfContained,
        ?Carbon $cuando = null,
    ): Build {
        Storage::disk('builds')->put($ruta, str_repeat('x', 1000));

        $build = Build::factory()->create([
            'project_id' => $proyecto->id,
            'output_mode' => $modo,
            'disk_path' => $ruta,
            'filename' => basename($ruta),
            'size' => 1000,
        ]);

        if ($cuando) {
            $build->forceFill(['created_at' => $cuando])->save();
        }

        return $build;
    }

    public function test_conserva_las_ultimas_y_borra_el_resto(): void
    {
        $proyecto = Project::factory()->create();

        foreach (range(1, 5) as $n) {
            $this->construccion($proyecto, 'proyectos/1/doc-'.$n.'.html');
        }

        $resumen = $this->limpiador()->podar($proyecto, conservar: 3);

        $this->assertSame(2, $resumen->archivos());
        $this->assertCount(3, Storage::disk('builds')->allFiles());

        // Las dos primeras son las más viejas: se van ellas.
        $this->assertFalse(Storage::disk('builds')->exists('proyectos/1/doc-1.html'));
        $this->assertFalse(Storage::disk('builds')->exists('proyectos/1/doc-2.html'));
        $this->assertTrue(Storage::disk('builds')->exists('proyectos/1/doc-5.html'));
    }

    public function test_el_historial_queda_completo_y_marcado(): void
    {
        $proyecto = Project::factory()->create();
        $vieja = $this->construccion($proyecto, 'proyectos/1/vieja.html');
        $this->construccion($proyecto, 'proyectos/1/nueva.html');

        $this->limpiador()->podar($proyecto, conservar: 1);

        $this->assertSame(2, Build::count(), 'No se borra ninguna fila: el historial se conserva.');
        $this->assertTrue($vieja->fresh()->fueDepurada());
        $this->assertFalse($vieja->fresh()->estaLista());
    }

    public function test_cada_formato_se_cuenta_aparte(): void
    {
        $proyecto = Project::factory()->create();

        $this->construccion($proyecto, 'proyectos/1/uno.html');
        $this->construccion($proyecto, 'proyectos/1/dos.html');
        $pdf = $this->construccion($proyecto, 'proyectos/1/uno.pdf', OutputMode::Pdf);

        $this->limpiador()->podar($proyecto, conservar: 1);

        $this->assertTrue(
            Storage::disk('builds')->exists($pdf->disk_path),
            'El PDF es el único de su formato: conservar «la última» no puede llevárselo.'
        );
        $this->assertTrue(Storage::disk('builds')->exists('proyectos/1/dos.html'));
        $this->assertFalse(Storage::disk('builds')->exists('proyectos/1/uno.html'));
    }

    public function test_el_paquete_del_cliente_no_compite_con_el_proyecto(): void
    {
        $proyecto = Project::factory()->create();

        // El paquete se guarda contra el proyecto pero vive en otra carpeta.
        $paquete = $this->construccion($proyecto, 'clientes/1/paquete.html');
        $this->construccion($proyecto, 'proyectos/1/uno.html');
        $this->construccion($proyecto, 'proyectos/1/dos.html');

        $this->limpiador()->podar($proyecto, conservar: 1);

        $this->assertTrue(
            Storage::disk('builds')->exists($paquete->disk_path),
            'Construir el proyecto no puede borrar el paquete del cliente.'
        );
    }

    public function test_la_mas_reciente_no_se_borra_por_vieja(): void
    {
        $proyecto = Project::factory()->create();

        $antigua = $this->construccion($proyecto, 'proyectos/1/antigua.html', cuando: now()->subDays(200));
        $vieja = $this->construccion($proyecto, 'proyectos/1/vieja.html', cuando: now()->subDays(100));

        $this->limpiador()->podar($proyecto, conservar: 5, dias: 30);

        $this->assertFalse(Storage::disk('builds')->exists($antigua->disk_path));
        $this->assertTrue(
            Storage::disk('builds')->exists($vieja->disk_path),
            'Aunque pase de la edad, la última entrega de cada formato se queda.'
        );
    }

    public function test_solo_toca_el_proyecto_que_se_le_nombra(): void
    {
        $uno = Project::factory()->create();
        $otro = Project::factory()->create();

        $this->construccion($uno, 'proyectos/1/uno.html');
        $this->construccion($uno, 'proyectos/1/dos.html');
        $ajena = $this->construccion($otro, 'proyectos/2/uno.html');
        $this->construccion($otro, 'proyectos/2/dos.html');

        $this->limpiador()->podar($uno, conservar: 1);

        $this->assertTrue(Storage::disk('builds')->exists($ajena->disk_path));
        $this->assertFalse(Storage::disk('builds')->exists('proyectos/1/uno.html'));
    }

    public function test_simular_no_borra_nada(): void
    {
        $proyecto = Project::factory()->create();
        $vieja = $this->construccion($proyecto, 'proyectos/1/vieja.html');
        $this->construccion($proyecto, 'proyectos/1/nueva.html');

        $resumen = $this->limpiador()->podar($proyecto, conservar: 1, simular: true);

        $this->assertSame(1, $resumen->archivos());
        $this->assertSame(1000, $resumen->bytes());
        $this->assertTrue(Storage::disk('builds')->exists($vieja->disk_path));
        $this->assertFalse($vieja->fresh()->fueDepurada());
    }

    public function test_encuentra_los_archivos_que_nadie_reclama(): void
    {
        $proyecto = Project::factory()->create();
        $suya = $this->construccion($proyecto, 'proyectos/1/suya.html');

        Storage::disk('builds')->put('proyectos/9/huerfano.html', 'x');

        $sueltos = $this->limpiador()->huerfanos();

        $this->assertSame(['proyectos/9/huerfano.html'], array_column($sueltos, 'ruta'));

        $this->limpiador()->barrer($sueltos);

        $this->assertFalse(Storage::disk('builds')->exists('proyectos/9/huerfano.html'));
        $this->assertTrue(Storage::disk('builds')->exists($suya->disk_path));
    }

    public function test_el_comando_avisa_de_los_huerfanos_sin_borrarlos(): void
    {
        Storage::disk('builds')->put('proyectos/9/huerfano.html', 'x');

        $this->artisan('contenido:limpiar-construcciones')
            ->expectsOutputToContain('--huerfanos')
            ->assertExitCode(0);

        $this->assertTrue(Storage::disk('builds')->exists('proyectos/9/huerfano.html'));

        $this->artisan('contenido:limpiar-construcciones', ['--huerfanos' => true])
            ->assertExitCode(0);

        $this->assertFalse(Storage::disk('builds')->exists('proyectos/9/huerfano.html'));
    }
}
