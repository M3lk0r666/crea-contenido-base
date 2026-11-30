<?php

namespace Tests\Feature;

use App\Enums\PageStatus;
use App\Enums\SectionStatus;
use App\Livewire\Projects\Form;
use App\Models\Client;
use App\Models\Media;
use App\Models\Page;
use App\Models\Project;
use App\Models\Section;
use App\Models\User;
use App\Services\Markdown\MarkdownRenderer;
use App\Services\Markdown\TiposDeNota;
use App\Services\Media\BibliotecaDeMedios;
use App\Services\Plantilla\PlantillaDeProyecto;
use App\Services\Variables\VariablesDelProyecto;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * El contenido con el que nace un proyecto nuevo.
 *
 * Hay dos clases de prueba aquí y la segunda es la que importa.
 *
 * Las primeras comprueban el mecanismo: que se siembre al crear, que no se
 * siembre al editar, que nunca pise contenido. Eso es lo de siempre.
 *
 * Las últimas comprueban **el contenido mismo**: que use las ocho clases de
 * nota, que ninguna imagen falte, que ningún enlace interno lleve a una
 * página inexistente y que toda variable escrita esté declarada. Son las que
 * de verdad hacen falta, porque la plantilla está pensada para editarse sin
 * tocar código: alguien va a cambiar un .md, se le va a ir un enlace, y
 * entonces cada proyecto nuevo nacería con un aviso. Estas pruebas son lo
 * único que lo impide.
 */
class PlantillaDeProyectoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    private function plantilla(): PlantillaDeProyecto
    {
        return app(PlantillaDeProyecto::class);
    }

    private function admin(): User
    {
        $this->seed(RolesSeeder::class);

        return User::factory()->create()->assignRole('admin');
    }

    /** Un proyecto ya sembrado, sin pasar por el formulario. */
    private function sembrado(): Project
    {
        $proyecto = Project::factory()->create();
        $this->plantilla()->aplicar($proyecto);

        return $proyecto->fresh();
    }

    // ───────────────────────── el mecanismo ─────────────────────────

    public function test_el_proyecto_nuevo_nace_con_el_contenido_de_ejemplo(): void
    {
        $cliente = Client::factory()->create();

        Livewire::actingAs($this->admin())
            ->test(Form::class)
            ->call('crear')
            ->set('client_id', $cliente->id)
            ->set('name', 'Guía nueva')
            ->call('guardar')
            ->assertHasNoErrors();

        $proyecto = Project::firstWhere('name', 'Guía nueva');

        $this->assertNotNull($proyecto);
        $this->assertSame(3, $proyecto->sections()->count());
        $this->assertSame(6, Page::whereIn('section_id', $proyecto->sections()->select('id'))->count());
    }

    public function test_al_desmarcar_la_casilla_el_proyecto_nace_vacio(): void
    {
        $cliente = Client::factory()->create();

        Livewire::actingAs($this->admin())
            ->test(Form::class)
            ->call('crear')
            ->set('client_id', $cliente->id)
            ->set('name', 'Viene de Word')
            ->set('conEjemplo', false)
            ->call('guardar')
            ->assertHasNoErrors();

        $this->assertSame(0, Project::firstWhere('name', 'Viene de Word')->sections()->count());
    }

    public function test_editar_un_proyecto_no_siembra_nada(): void
    {
        $proyecto = Project::factory()->create();

        Livewire::actingAs($this->admin())
            ->test(Form::class)
            ->call('editar', $proyecto->id)
            ->set('name', 'Renombrado')
            ->call('guardar')
            ->assertHasNoErrors();

        $this->assertSame(0, $proyecto->sections()->count());
    }

    /** Sembrar sobre lo escrito sería el peor error posible. */
    public function test_la_plantilla_nunca_pisa_contenido_existente(): void
    {
        $proyecto = Project::factory()->create();
        Section::factory()->create(['project_id' => $proyecto->id]);

        $resumen = $this->plantilla()->aplicar($proyecto);

        $this->assertFalse($resumen->aplicada);
        $this->assertStringContainsString('ya tiene contenido', (string) $resumen->motivo);
        $this->assertSame(1, $proyecto->sections()->count());
    }

    public function test_las_variables_capturadas_ganan_a_las_sugeridas(): void
    {
        $proyecto = Project::factory()->create([
            'settings' => ['variables' => ['sede' => 'GaDi']],
        ]);

        $this->plantilla()->aplicar($proyecto);

        $variables = app(VariablesDelProyecto::class)->de($proyecto->fresh());

        $this->assertSame('GaDi', $variables['sede'], 'Lo que alguien escribió no se toca.');
        $this->assertArrayHasKey('cliente', $variables, 'Las que faltaban sí se rellenan.');
    }

    public function test_la_estructura_ejercita_lo_que_el_sistema_ofrece(): void
    {
        $proyecto = $this->sembrado();
        $paginas = Page::whereIn('section_id', $proyecto->sections()->select('id'))->get();

        $this->assertTrue(
            $proyecto->sections()->where('status', SectionStatus::EnPreparacion)->exists(),
            'Falta una sección en preparación.'
        );
        $this->assertTrue(
            $paginas->contains(fn (Page $p) => $p->status === PageStatus::Borrador),
            'Falta una página en borrador.'
        );
        $this->assertTrue(
            $paginas->contains(fn (Page $p) => $p->category_id !== null),
            'Falta una página dentro de una categoría.'
        );
        $this->assertTrue(
            $paginas->contains(fn (Page $p) => str_contains($p->title, ' · ')),
            'Falta el título con punto medio.'
        );
        $this->assertTrue(
            $paginas->every(fn (Page $p) => filled($p->summary) && filled($p->tags)),
            'Toda página de ejemplo debe traer resumen y etiquetas.'
        );

        $frecuentes = $proyecto->sections->sum(fn (Section $s) => $s->featuredPages()->count());
        $this->assertGreaterThan(0, $frecuentes, 'Faltan tareas frecuentes.');
    }

    // ──────────────────────── el contenido ────────────────────────

    /**
     * La promesa de la plantilla es enseñar todo lo que se puede escribir.
     * Si alguien edita los .md y se lleva una nota por delante, esto avisa.
     */
    public function test_el_contenido_usa_las_ocho_clases_de_nota(): void
    {
        $html = $this->htmlDeTodasLasPaginas($this->sembrado());

        foreach (array_keys(TiposDeNota::TIPOS) as $tipo) {
            $this->assertStringContainsString(
                "nota-{$tipo}",
                $html,
                "El contenido de ejemplo ya no usa la nota «{$tipo}»."
            );
        }

        $this->assertStringContainsString(
            'nota-'.TiposDeNota::INFORMATIVA,
            $html,
            'Falta una cita sin palabra inicial, que es la nota informativa.'
        );
    }

    /**
     * Cero avisos: ninguna imagen referenciada puede faltar. La plantilla trae
     * sus imágenes consigo justamente para esto.
     */
    public function test_ninguna_pagina_deja_avisos_al_renderizar(): void
    {
        $proyecto = $this->sembrado();
        $motor = app(MarkdownRenderer::class)->conImagenes(
            app(BibliotecaDeMedios::class)->resolvedorDeUrls($proyecto)
        );

        foreach ($this->paginas($proyecto) as $pagina) {
            $this->assertSame(
                [],
                $motor->render($pagina->body_md)->avisos,
                "La página «{$pagina->title}» deja avisos."
            );
        }
    }

    public function test_los_enlaces_internos_llevan_a_paginas_que_existen(): void
    {
        $proyecto = $this->sembrado();

        $existentes = $this->paginas($proyecto)
            ->map(fn (Page $p) => $p->section->slug.'/'.$p->slug)
            ->all();

        $enlaces = [];

        foreach ($this->paginas($proyecto) as $pagina) {
            preg_match_all('/\]\(#([a-z0-9\-]+\/[a-z0-9\-]+)\)/i', (string) $pagina->body_md, $hallados);
            $enlaces = array_merge($enlaces, $hallados[1]);
        }

        $this->assertNotEmpty($enlaces, 'El ejemplo debe enseñar al menos un enlace interno.');

        foreach (array_unique($enlaces) as $enlace) {
            $this->assertContains($enlace, $existentes, "El enlace «#{$enlace}» no lleva a ninguna página.");
        }
    }

    public function test_las_variables_usadas_estan_declaradas_en_el_manifiesto(): void
    {
        $proyecto = $this->sembrado();
        $declaradas = array_keys($this->plantilla()->manifiesto()['variables'] ?? []);
        $usadas = [];

        foreach ($this->paginas($proyecto) as $pagina) {
            preg_match_all('/\{\{\s*([a-zA-Z0-9_.-]+)\s*\}\}/', (string) $pagina->body_md, $hallados);
            $usadas = array_merge($usadas, $hallados[1]);
        }

        $this->assertNotEmpty($usadas, 'El ejemplo debe enseñar al menos una variable.');

        foreach (array_unique($usadas) as $variable) {
            $this->assertContains(
                $variable,
                $declaradas,
                "El contenido usa «{{{$variable}}}» pero el manifiesto no la declara, así que "
                .'saldría sin reemplazar en el documento.'
            );
        }
    }

    public function test_las_imagenes_de_la_plantilla_quedan_en_la_biblioteca(): void
    {
        $proyecto = $this->sembrado();
        $rutas = array_keys($this->plantilla()->manifiesto()['imagenes'] ?? []);

        $this->assertNotEmpty($rutas);

        foreach ($rutas as $ruta) {
            $this->assertTrue(
                Media::where('project_id', $proyecto->id)->where('path', $ruta)->exists(),
                "La imagen «{$ruta}» no quedó dada de alta en el proyecto."
            );
        }
    }

    /** @return \Illuminate\Database\Eloquent\Collection<int, Page> */
    private function paginas(Project $proyecto)
    {
        return Page::with('section')
            ->whereIn('section_id', $proyecto->sections()->select('id'))
            ->get();
    }

    private function htmlDeTodasLasPaginas(Project $proyecto): string
    {
        $motor = app(MarkdownRenderer::class)->conImagenes(
            app(BibliotecaDeMedios::class)->resolvedorDeUrls($proyecto)
        );

        return $this->paginas($proyecto)
            ->map(fn (Page $p) => $motor->render($p->body_md)->html)
            ->implode("\n");
    }
}
