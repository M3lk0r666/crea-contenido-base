<?php

namespace Tests\Feature;

use App\Livewire\Buscador;
use App\Livewire\Content\ComentariosPagina;
use App\Livewire\Notificaciones;
use App\Models\Build;
use App\Models\Client;
use App\Models\Page;
use App\Models\PageComment;
use App\Models\Project;
use App\Models\Section;
use App\Models\User;
use App\Services\Avisos\Avisador;
use App\Services\Panel\ResumenDelPanel;
use Database\Seeders\RolesSeeder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Rediseño del panel: buscador de la barra, campana de avisos y actividad.
 *
 * Lo que se prueba es lo mismo que en el resto del sistema: que nadie vea
 * por estas vías lo que no podría abrir.
 */
class BuscadorYAvisosTest extends TestCase
{
    use RefreshDatabase;

    private function usuario(string $rol): User
    {
        $this->seed(RolesSeeder::class);

        return User::factory()->create()->assignRole($rol);
    }

    private function paginaEn(Project $proyecto, string $titulo): Page
    {
        $seccion = Section::factory()->create(['project_id' => $proyecto->id]);

        return Page::factory()->create(['section_id' => $seccion->id, 'title' => $titulo]);
    }

    public function test_el_buscador_pide_al_menos_dos_letras(): void
    {
        $admin = $this->usuario('admin');
        Project::factory()->create(['name' => 'Guía de Telefonía']);

        $this->assertSame([], Livewire::actingAs($admin)->test(Buscador::class)->set('q', 'G')->instance()->resultados());
    }

    public function test_el_buscador_encuentra_clientes_proyectos_y_paginas(): void
    {
        $admin = $this->usuario('admin');
        $cliente = Client::factory()->create(['name' => 'Telefonía UACM']);
        $proyecto = Project::factory()->create(['client_id' => $cliente->id, 'name' => 'Guía de Telefonía']);
        $this->paginaEn($proyecto, 'Alta de extensiones de telefonía');

        $grupos = collect(Livewire::actingAs($admin)->test(Buscador::class)->set('q', 'telefon')->instance()->resultados())
            ->pluck('grupo')->unique()->values()->all();

        $this->assertSame(['Clientes', 'Proyectos', 'Páginas'], $grupos);
    }

    /** Taller compartido: el buscador alcanza todo el contenido. */
    public function test_el_creador_encuentra_tambien_lo_que_no_tiene_asignado(): void
    {
        $creador = $this->usuario('creador');

        $suyo = Project::factory()->create(['name' => 'Manual propio']);
        $suyo->creators()->attach($creador);
        $otro = Project::factory()->create(['name' => 'Manual de otra persona']);
        $this->paginaEn($otro, 'Manual de respaldos');

        $titulos = collect(Livewire::actingAs($creador)->test(Buscador::class)->set('q', 'Manual')->instance()->resultados())
            ->pluck('titulo')->all();

        $this->assertContains('Manual propio', $titulos);
        $this->assertContains('Manual de otra persona', $titulos);
        $this->assertContains('Manual de respaldos', $titulos);
    }

    public function test_un_comentario_avisa_al_equipo_pero_no_a_quien_lo_escribe(): void
    {
        $admin = $this->usuario('admin');
        $creador = User::factory()->create()->assignRole('creador');

        $proyecto = Project::factory()->create();
        $proyecto->creators()->attach($creador);
        $pagina = $this->paginaEn($proyecto, 'Alta de usuario');

        Livewire::actingAs($creador)
            ->test(ComentariosPagina::class, ['page' => $pagina])
            ->set('nuevo', 'Falta la captura del paso 3.')
            ->call('comentar');

        $this->assertSame(1, $admin->unreadNotifications()->count());
        $this->assertSame(0, $creador->notifications()->count());
        $this->assertSame('comentario', $admin->notifications()->first()->data['clase']);
    }

    public function test_agregar_a_un_proyecto_avisa_solo_a_los_nuevos(): void
    {
        $admin = $this->usuario('admin');
        $nuevo = User::factory()->create()->assignRole('creador');
        $proyecto = Project::factory()->create();

        app(Avisador::class)->asignados($proyecto, [$nuevo->id, $admin->id], $admin);

        $this->assertSame(1, $nuevo->notifications()->count());
        $this->assertSame(0, $admin->notifications()->count(), 'Quien agrega no se avisa a sí mismo.');
    }

    public function test_la_campana_abre_el_aviso_y_lo_marca_leido(): void
    {
        $admin = $this->usuario('admin');
        $otro = User::factory()->create()->assignRole('admin');
        $proyecto = Project::factory()->create();

        app(Avisador::class)->construccion(Build::factory()->create(['project_id' => $proyecto->id]), $otro);
        $aviso = $admin->notifications()->first();

        Livewire::actingAs($admin)
            ->test(Notificaciones::class)
            ->assertSee('Se construyó')
            ->call('abrir', $aviso->id)
            ->assertRedirect(route('admin.builds.index'));

        $this->assertNotNull($aviso->fresh()->read_at);
    }

    public function test_no_se_puede_abrir_el_aviso_de_otra_persona(): void
    {
        $admin = $this->usuario('admin');
        $otro = User::factory()->create()->assignRole('admin');
        $proyecto = Project::factory()->create();

        app(Avisador::class)->construccion(Build::factory()->create(['project_id' => $proyecto->id]), $admin);
        $ajeno = $otro->notifications()->first();

        try {
            Livewire::actingAs($admin)->test(Notificaciones::class)->call('abrir', $ajeno->id);
            $this->fail('Abrió un aviso que no era suyo.');
        } catch (ModelNotFoundException) {
            // En el navegador esto es un 404.
        }

        $this->assertNull($ajeno->fresh()->read_at);
    }

    /** Taller compartido: la actividad del panel mezcla todo lo que hay. */
    public function test_la_actividad_mezcla_notas_y_construcciones_de_todos(): void
    {
        $creador = $this->usuario('creador');

        $suyo = Project::factory()->create(['name' => 'Suyo']);
        $suyo->creators()->attach($creador);
        $pagina = $this->paginaEn($suyo, 'Página propia');
        PageComment::create(['page_id' => $pagina->id, 'user_id' => $creador->id, 'body' => 'Revisar']);
        Build::factory()->create(['project_id' => $suyo->id]);

        $deOtro = Project::factory()->create(['name' => 'De otra persona']);
        Build::factory()->create(['project_id' => $deOtro->id]);

        $actividad = app(ResumenDelPanel::class)->para($creador)['actividad'];

        $this->assertEqualsCanonicalizing(
            ['comentario', 'construccion', 'construccion'],
            $actividad->pluck('tipo')->all()
        );
        $this->assertTrue(
            $actividad->contains(fn ($e) => str_contains($e['titulo'], 'De otra persona')),
            'La construcción del otro proyecto también debería aparecer.'
        );
    }

    public function test_el_modo_oscuro_se_ofrece_en_todo_el_portal(): void
    {
        $admin = $this->usuario('admin');

        foreach (['admin.dashboard', 'admin.clients.index', 'admin.projects.index', 'admin.builds.index'] as $ruta) {
            $this->actingAs($admin)->get(route($ruta))->assertOk()->assertSee('Cambiar tema');
        }
    }
}
