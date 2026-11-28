<?php

namespace Tests\Feature;

use App\Models\Build;
use App\Models\Client;
use App\Models\Page;
use App\Models\Project;
use App\Models\Section;
use App\Models\User;
use App\Services\Panel\ResumenDelPanel;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * El panel.
 *
 * Lo que importa no es cómo se ve, sino que las cifras estén acotadas: un
 * creador no puede ver de reojo cuántos clientes o páginas tienen los demás.
 */
class PanelTest extends TestCase
{
    use RefreshDatabase;

    private function usuario(string $rol): User
    {
        $this->seed(RolesSeeder::class);

        return User::factory()->create()->assignRole($rol);
    }

    /** Un proyecto con N páginas publicadas y M borradores. */
    private function proyectoCon(int $publicadas, int $borradores, ?Client $cliente = null): Project
    {
        $proyecto = Project::factory()->create(
            $cliente ? ['client_id' => $cliente->id] : []
        );

        $seccion = Section::factory()->create(['project_id' => $proyecto->id]);

        Page::factory()->count($publicadas)->create(['section_id' => $seccion->id]);
        Page::factory()->borrador()->count($borradores)->create(['section_id' => $seccion->id]);

        return $proyecto;
    }

    public function test_el_admin_ve_las_cifras_de_todo(): void
    {
        $admin = $this->usuario('admin');

        $this->proyectoCon(3, 1);
        $this->proyectoCon(2, 0);

        $resumen = app(ResumenDelPanel::class)->para($admin);

        $this->assertSame(2, $resumen['clientes']['total']);
        $this->assertSame(2, $resumen['proyectos']['total']);
        $this->assertSame(6, $resumen['paginas']['total']);
        $this->assertSame(5, $resumen['paginas']['publicadas']);
        $this->assertSame(1, $resumen['paginas']['borradores']);
    }

    /**
     * Taller compartido: el panel de un creador cuenta lo mismo que el de un
     * administrador. Se comparan los dos resúmenes en vez de escribir las
     * cifras a mano, que es lo que se rompe cada vez que cambia un factory.
     */
    public function test_el_creador_cuenta_lo_mismo_que_un_administrador(): void
    {
        $creador = $this->usuario('creador');

        $suyo = $this->proyectoCon(4, 2);
        $suyo->creators()->attach($creador);

        $otro = $this->proyectoCon(10, 5);
        Build::factory()->create(['project_id' => $otro->id]);

        $resumen = app(ResumenDelPanel::class)->para($creador);
        $deAdmin = app(ResumenDelPanel::class)->para($this->usuario('admin'));

        foreach (['proyectos', 'clientes', 'paginas', 'construcciones'] as $bloque) {
            $this->assertSame(
                $deAdmin[$bloque]['total'],
                $resumen[$bloque]['total'],
                "El creador debería contar los mismos {$bloque} que un administrador."
            );
        }

        $this->assertSame(2, $resumen['proyectos']['total']);
        $this->assertSame(1, $resumen['construcciones']['total']);
        $this->assertContains($suyo->id, $resumen['recientes']->pluck('id')->all());
        $this->assertContains($otro->id, $resumen['recientes']->pluck('id')->all());
    }

    public function test_las_construcciones_suman_lo_que_ocupan(): void
    {
        $admin = $this->usuario('admin');
        $proyecto = $this->proyectoCon(1, 0);

        Build::factory()->count(2)->create([
            'project_id' => $proyecto->id,
            'size' => 5 * 1024 * 1024,
        ]);

        $resumen = app(ResumenDelPanel::class)->para($admin);

        $this->assertSame(2, $resumen['construcciones']['total']);
        $this->assertSame(10 * 1024 * 1024, $resumen['construcciones']['bytes']);
        $this->assertSame('10 MB', $resumen['construcciones']['legible']);
        $this->assertNotNull($resumen['construcciones']['ultima']);
    }

    public function test_sin_nada_todavia_no_truena_ni_divide_entre_cero(): void
    {
        $admin = $this->usuario('admin');

        $this->actingAs($admin)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Todavía no hay proyectos')
            ->assertSee('Todavía no hay actividad');

        $resumen = app(ResumenDelPanel::class)->para($admin);

        $this->assertSame(0, $resumen['paginas']['total']);
        $this->assertSame('0 B', $resumen['construcciones']['legible']);
    }

    public function test_el_panel_dibuja_los_proyectos_recientes(): void
    {
        $admin = $this->usuario('admin');

        $cliente = Client::factory()->create(['name' => 'UACM']);
        $this->proyectoCon(2, 0, $cliente)->update(['name' => 'Guía de Telefonía']);

        $this->actingAs($admin)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Guía de Telefonía')
            ->assertSee('UACM')
            ->assertSee('Avance del contenido')
            ->assertSee('Actividad reciente');
    }
}
