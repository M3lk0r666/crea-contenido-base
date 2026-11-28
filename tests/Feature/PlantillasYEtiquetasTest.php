<?php

namespace Tests\Feature;

use App\Enums\ProjectType;
use App\Livewire\Content\Etiquetas as EtiquetasPanel;
use App\Livewire\Content\PageEditor;
use App\Livewire\Content\PageForm;
use App\Models\Page;
use App\Models\PageComment;
use App\Models\PageTemplate;
use App\Models\Project;
use App\Models\Section;
use App\Models\User;
use App\Services\Estado\EstadoDelContenido;
use App\Services\Etiquetas\EtiquetasDelProyecto;
use Database\Seeders\PageTemplatesSeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Fase 6C: arrancar una página sin partir de cero, mantener las etiquetas en
 * orden y saber qué le falta al documento.
 */
class PlantillasYEtiquetasTest extends TestCase
{
    use RefreshDatabase;

    private function usuario(string $rol): User
    {
        $this->seed(RolesSeeder::class);

        return User::factory()->create()->assignRole($rol);
    }

    private function seccion(?ProjectType $tipo = null): Section
    {
        $proyecto = Project::factory()->create(['type' => $tipo ?? ProjectType::Manual]);

        return Section::factory()->create(['project_id' => $proyecto->id]);
    }

    public function test_hay_una_plantilla_base_para_cualquier_documento(): void
    {
        $this->seed(PageTemplatesSeeder::class);

        $base = PageTemplate::where('is_default', true)->first();

        $this->assertNotNull($base, 'Debe haber una plantilla propuesta por omisión.');
        $this->assertTrue($base->esGeneral(), 'La base no depende del tipo de documento.');
        $this->assertStringContainsString('## Pasos', $base->body_md);
        $this->assertStringContainsString('## Verificar', $base->body_md);
    }

    public function test_sembrar_dos_veces_no_duplica_ni_pisa_las_plantillas(): void
    {
        $this->seed(PageTemplatesSeeder::class);

        PageTemplate::where('slug', 'procedimiento-base')->update(['body_md' => 'ajustada a mano']);

        $this->seed(PageTemplatesSeeder::class);

        $this->assertSame(5, PageTemplate::count());
        $this->assertSame('ajustada a mano', PageTemplate::where('slug', 'procedimiento-base')->first()->body_md);
    }

    public function test_cada_documento_ve_sus_plantillas_y_las_generales(): void
    {
        $this->seed(PageTemplatesSeeder::class);

        $guia = PageTemplate::paraTipo(ProjectType::Guia)->get()->pluck('slug');

        $this->assertContains('guia-rapida-equipo', $guia);
        $this->assertContains('procedimiento-base', $guia, 'Las generales se ofrecen siempre.');
        $this->assertNotContains('referencia-tabla', $guia, 'Las de otro tipo no.');
    }

    public function test_la_pagina_nueva_arranca_con_la_plantilla_elegida(): void
    {
        $this->seed(PageTemplatesSeeder::class);

        $seccion = $this->seccion();
        $plantilla = PageTemplate::where('slug', 'procedimiento-base')->first();

        Livewire::actingAs($this->usuario('admin'))
            ->test(PageForm::class)
            ->call('crear', $seccion->id)
            ->assertSet('template_id', $plantilla->id)
            ->set('title', 'Dar de alta un usuario')
            ->call('guardar')
            ->assertHasNoErrors();

        $pagina = Page::firstWhere('title', 'Dar de alta un usuario');

        $this->assertStringContainsString('## Pasos', $pagina->body_md);
    }

    public function test_la_pagina_en_blanco_se_crea_vacia(): void
    {
        $this->seed(PageTemplatesSeeder::class);

        $seccion = $this->seccion();

        Livewire::actingAs($this->usuario('admin'))
            ->test(PageForm::class)
            ->call('crear', $seccion->id)
            ->set('title', 'Sin estructura')
            ->set('template_id', PageTemplate::where('slug', 'en-blanco')->first()->id)
            ->call('guardar');

        $this->assertSame('', (string) Page::firstWhere('title', 'Sin estructura')->body_md);
    }

    public function test_al_editar_una_pagina_la_plantilla_no_pisa_lo_escrito(): void
    {
        $this->seed(PageTemplatesSeeder::class);

        $pagina = Page::factory()->create([
            'section_id' => $this->seccion()->id,
            'body_md' => 'Contenido que ya costó trabajo.',
        ]);

        Livewire::actingAs($this->usuario('admin'))
            ->test(PageForm::class)
            ->call('editar', $pagina->id)
            ->assertSet('template_id', null)
            ->set('summary', 'Un resumen nuevo')
            ->call('guardar');

        $this->assertSame('Contenido que ya costó trabajo.', $pagina->fresh()->body_md);
    }

    public function test_el_editor_ofrece_plantillas_solo_con_la_pagina_vacia(): void
    {
        $this->seed(PageTemplatesSeeder::class);

        $pagina = Page::factory()->create(['section_id' => $this->seccion()->id, 'body_md' => '']);

        $componente = Livewire::actingAs($this->usuario('admin'))
            ->test(PageEditor::class, ['page' => $pagina])
            ->assertSee('Procedimiento (base)');

        $componente->call('usarPlantilla', PageTemplate::where('slug', 'procedimiento-base')->first()->id);

        $this->assertStringContainsString('## Pasos', $componente->get('body_md'));

        // Con contenido ya escrito, no se ofrecen.
        $componente->assertDontSee('La página está vacía');
    }

    public function test_las_etiquetas_se_cuentan_por_pagina(): void
    {
        $seccion = $this->seccion();

        Page::factory()->create(['section_id' => $seccion->id, 'tags' => 'alta, usuario']);
        Page::factory()->create(['section_id' => $seccion->id, 'tags' => 'Alta, licencia']);

        $resumen = app(EtiquetasDelProyecto::class)->resumen($seccion->project);

        // La forma exacta que se muestra puede ser «alta» o «Alta»; lo que
        // importa es que cuenten como una sola y que vaya primero por uso.
        $this->assertSame('alta', mb_strtolower($resumen[0]['etiqueta']));
        $this->assertSame(2, $resumen[0]['paginas'], 'Alta y alta son la misma etiqueta.');
        $this->assertCount(3, $resumen);
    }

    public function test_se_muestra_la_forma_mas_usada_de_cada_etiqueta(): void
    {
        $seccion = $this->seccion();

        Page::factory()->create(['section_id' => $seccion->id, 'tags' => 'Área Común']);
        Page::factory()->create(['section_id' => $seccion->id, 'tags' => 'área común']);
        Page::factory()->create(['section_id' => $seccion->id, 'tags' => 'área común']);

        $resumen = app(EtiquetasDelProyecto::class)->resumen($seccion->project);

        $this->assertSame('área común', $resumen[0]['etiqueta']);
        $this->assertSame(3, $resumen[0]['paginas']);
    }

    public function test_renombrar_una_etiqueta_la_cambia_en_todas_las_paginas(): void
    {
        $seccion = $this->seccion();

        $a = Page::factory()->create(['section_id' => $seccion->id, 'tags' => 'area comun, recepción']);
        $b = Page::factory()->create(['section_id' => $seccion->id, 'tags' => 'Área Común']);
        $c = Page::factory()->create(['section_id' => $seccion->id, 'tags' => 'otra cosa']);

        $cambiadas = app(EtiquetasDelProyecto::class)
            ->renombrar($seccion->project, 'area comun', 'área común');

        $this->assertSame(2, $cambiadas);
        $this->assertStringContainsString('área común', $a->fresh()->tags);
        $this->assertStringContainsString('recepción', $a->fresh()->tags, 'Las demás no se tocan.');
        $this->assertSame('área común', $b->fresh()->tags);
        $this->assertSame('otra cosa', $c->fresh()->tags);
    }

    public function test_renombrar_hacia_una_existente_no_la_deja_repetida(): void
    {
        $seccion = $this->seccion();
        $pagina = Page::factory()->create(['section_id' => $seccion->id, 'tags' => 'alta, altas']);

        app(EtiquetasDelProyecto::class)->renombrar($seccion->project, 'altas', 'alta');

        $this->assertSame('alta', $pagina->fresh()->tags);
    }

    public function test_quitar_una_etiqueta_la_borra_de_todas(): void
    {
        $seccion = $this->seccion();
        $pagina = Page::factory()->create(['section_id' => $seccion->id, 'tags' => 'alta, obsoleta']);

        Livewire::actingAs($this->usuario('admin'))
            ->test(EtiquetasPanel::class, ['project' => $seccion->project])
            ->dispatch('etiquetas-abrir')
            ->call('quitar', 'obsoleta');

        $this->assertSame('alta', $pagina->fresh()->tags);
    }

    public function test_el_estado_dice_que_falta(): void
    {
        $seccion = $this->seccion();

        Page::factory()->create([
            'section_id' => $seccion->id,
            'title' => 'Completa',
            'summary' => 'Tiene resumen',
            'tags' => 'alta',
            'body_md' => "## Pasos\n![Captura](imagenes/x.png)\n1. Hacer algo.",
        ]);

        Page::factory()->create([
            'section_id' => $seccion->id,
            'title' => 'A medias',
            'summary' => null,
            'tags' => null,
            'body_md' => 'Texto sin captura.',
        ]);

        $estado = app(EstadoDelContenido::class)->de($seccion->project);

        $this->assertSame(2, $estado['paginas']);

        $titulos = array_column($estado['pendientes'], 'titulo');

        $this->assertContains('Sin resumen', $titulos);
        $this->assertContains('Sin etiquetas', $titulos);
        $this->assertContains('Sin capturas', $titulos);

        $sinResumen = collect($estado['pendientes'])->firstWhere('titulo', 'Sin resumen');

        $this->assertSame(1, $sinResumen['total']);
        $this->assertSame('A medias', $sinResumen['ejemplos'][0]['titulo']);
    }

    public function test_un_documento_completo_no_reporta_pendientes(): void
    {
        $seccion = $this->seccion();
        $admin = $this->usuario('admin');

        $pagina = Page::factory()->create([
            'section_id' => $seccion->id,
            'summary' => 'Con resumen',
            'tags' => 'alta',
            'body_md' => "![Captura](imagenes/x.png)\n1. Paso.",
        ]);

        $estado = app(EstadoDelContenido::class)->de($seccion->project);

        $this->assertSame([], $estado['pendientes']);
        $this->assertSame(0, $estado['notas_pendientes']);

        // Una nota sin resolver sí debe contarse.
        PageComment::create(['page_id' => $pagina->id, 'user_id' => $admin->id, 'body' => 'Revisar']);

        $this->assertSame(1, app(EstadoDelContenido::class)->de($seccion->project)['notas_pendientes']);
    }

    public function test_la_ficha_del_proyecto_muestra_el_estado(): void
    {
        $seccion = $this->seccion();
        Page::factory()->create(['section_id' => $seccion->id, 'summary' => null]);

        $this->actingAs($this->usuario('admin'))
            ->get(route('admin.projects.show', $seccion->project_id))
            ->assertOk()
            ->assertSee('Estado del contenido')
            ->assertSee('Sin resumen');
    }
}
