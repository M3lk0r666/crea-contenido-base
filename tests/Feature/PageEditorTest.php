<?php

namespace Tests\Feature;

use App\Livewire\Content\PageEditor;
use App\Livewire\Content\PageForm;
use App\Models\Category;
use App\Models\Media;
use App\Models\Page;
use App\Models\Project;
use App\Models\Section;
use App\Models\User;
use App\Services\Media\BibliotecaDeMedios;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;
use Spatie\Permission\Models\Role;

class PageEditorTest extends TestCase
{
    use RefreshDatabase;

    private function usuario(string $rol): User
    {
        $this->seed(RolesSeeder::class);

        return User::factory()->create()->assignRole($rol);
    }

    private function pagina(): Page
    {
        $proyecto = Project::factory()->create();
        $seccion = Section::factory()->create(['project_id' => $proyecto->id, 'slug' => 'zoom']);

        return Page::factory()->create(['section_id' => $seccion->id, 'body_md' => '']);
    }

    public function test_al_guardar_se_conserva_el_markdown_y_su_html(): void
    {
        $pagina = $this->pagina();

        Livewire::actingAs($this->usuario('admin'))
            ->test(PageEditor::class, ['page' => $pagina])
            ->set('body_md', "## Pasos\n1. Abrir el portal.")
            ->call('guardar');

        $pagina->refresh();

        $this->assertStringContainsString('1. Abrir el portal.', $pagina->body_md);
        $this->assertStringContainsString('<h2>Pasos</h2>', $pagina->body_html);
    }

    public function test_la_vista_previa_muestra_el_resultado_mientras_se_escribe(): void
    {
        Livewire::actingAs($this->usuario('admin'))
            ->test(PageEditor::class, ['page' => $this->pagina()])
            ->set('body_md', '> **Importante:** revisar licencias.')
            ->assertSee('nota-advertencia', false)
            ->assertSee('revisar licencias');
    }

    public function test_avisa_cuando_el_markdown_apunta_a_una_captura_que_no_existe(): void
    {
        Livewire::actingAs($this->usuario('admin'))
            ->test(PageEditor::class, ['page' => $this->pagina()])
            ->set('body_md', '![Falta](imagenes/no-existe.png)')
            ->assertSee('No se encontró la imagen');
    }

    public function test_avisa_cuando_un_enlace_interno_no_lleva_a_ninguna_pagina(): void
    {
        Livewire::actingAs($this->usuario('admin'))
            ->test(PageEditor::class, ['page' => $this->pagina()])
            ->set('body_md', 'Ver [esto](#zoom/pagina-inexistente).')
            ->assertSee('no apunta a ninguna página');
    }

    public function test_no_avisa_cuando_el_enlace_interno_si_existe(): void
    {
        $pagina = $this->pagina();
        Page::factory()->create([
            'section_id' => $pagina->section_id,
            'slug' => 'asignar-telefono',
        ]);

        Livewire::actingAs($this->usuario('admin'))
            ->test(PageEditor::class, ['page' => $pagina])
            ->set('body_md', 'Ver [esto](#zoom/asignar-telefono).')
            ->assertDontSee('no apunta a ninguna página');
    }

    public function test_una_captura_subida_se_resuelve_en_la_vista_previa(): void
    {
        Storage::fake('public');

        $pagina = $this->pagina();
        $proyecto = $pagina->section->project;

        $medio = app(BibliotecaDeMedios::class)->guardar(
            $proyecto,
            UploadedFile::fake()->image('alta-usuario-1.png', 800, 600),
            'zoom'
        );

        $this->assertSame('imagenes/zoom/alta-usuario-1.png', $medio->path);

        Livewire::actingAs($this->usuario('admin'))
            ->test(PageEditor::class, ['page' => $pagina])
            ->set('body_md', "![Alta]({$medio->path})")
            ->assertDontSee('No se encontró la imagen');
    }

    public function test_dos_capturas_con_el_mismo_nombre_no_se_pisan(): void
    {
        Storage::fake('public');
        $proyecto = Project::factory()->create();
        $biblioteca = app(BibliotecaDeMedios::class);

        $una = $biblioteca->guardar($proyecto, UploadedFile::fake()->image('paso.png'), 'zoom');
        $dos = $biblioteca->guardar($proyecto, UploadedFile::fake()->image('paso.png'), 'zoom');

        $this->assertSame('imagenes/zoom/paso.png', $una->path);
        $this->assertSame('imagenes/zoom/paso-2.png', $dos->path);
        $this->assertNotSame($una->disk_path, $dos->disk_path);
    }

    /** Taller compartido: abre el editor de cualquier página. */
    public function test_el_creador_abre_el_editor_de_un_proyecto_que_no_tiene_asignado(): void
    {
        $pagina = $this->pagina();

        $this->actingAs($this->usuario('creador'))
            ->get(route('admin.pages.edit', $pagina->id))
            ->assertOk();
    }

    /** Lo que decide es el permiso. */
    public function test_un_rol_sin_el_permiso_de_contenido_no_abre_el_editor(): void
    {
        $pagina = $this->pagina();
        $usuario = $this->usuario('creador');
        Role::findByName('creador', 'web')->syncPermissions(['proyectos.ver']);

        $this->actingAs($usuario->fresh())
            ->get(route('admin.pages.edit', $pagina->id))
            ->assertForbidden();
    }

    public function test_el_creador_asignado_si_abre_el_editor(): void
    {
        $creador = $this->usuario('creador');
        $pagina = $this->pagina();
        $creador->projects()->attach($pagina->section->project);

        $this->actingAs($creador)
            ->get(route('admin.pages.edit', $pagina->id))
            ->assertOk()
            ->assertSee($pagina->title);
    }

    public function test_el_editor_ya_no_lista_las_capturas(): void
    {
        // Viven en su propio cajón: subir una captura no tiene por qué
        // volver a dibujar la vista previa de la página entera. Se busca el
        // nombre del archivo, no el título del apartado: ese texto sigue
        // estando, en el botón que abre el cajón.
        $pagina = $this->pagina();

        Media::factory()->create([
            'project_id' => $pagina->section->project_id,
            'path' => 'imagenes/zoom/alta-usuario.png',
            'original_name' => 'alta-usuario.png',
        ]);

        Livewire::actingAs($this->usuario('admin'))
            ->test(PageEditor::class, ['page' => $pagina])
            ->assertOk()
            ->assertDontSee('alta-usuario.png');
    }

    public function test_el_editor_muestra_el_indice_del_documento_con_la_pagina_actual(): void
    {
        $proyecto = Project::factory()->create();
        $seccion = Section::factory()->create(['project_id' => $proyecto->id, 'name' => 'Zoom Phone', 'slug' => 'zoom']);
        $categoria = Category::factory()->create(['section_id' => $seccion->id, 'name' => 'Usuarios']);
        $actual = Page::factory()->create(['section_id' => $seccion->id, 'category_id' => $categoria->id, 'title' => 'Dar de alta', 'body_md' => '']);
        Page::factory()->create(['section_id' => $seccion->id, 'category_id' => $categoria->id, 'title' => 'Dar de baja', 'body_md' => '']);
        $otro = Page::factory()->create(['title' => 'Página de otro proyecto']);

        Livewire::actingAs($this->usuario('admin'))
            ->test(PageEditor::class, ['page' => $actual])
            ->assertSee('1.1.1')
            ->assertSee('Dar de baja')
            ->assertSee(route('admin.pages.edit', $actual->id), false)
            ->assertDontSee('Página de otro proyecto');
    }

    public function test_los_datos_de_la_pagina_aceptan_quitar_la_categoria(): void
    {
        $seccion = Section::factory()->create();
        $categoria = Category::factory()->create(['section_id' => $seccion->id]);
        $pagina = Page::factory()->create(['section_id' => $seccion->id, 'category_id' => $categoria->id]);

        Livewire::actingAs($this->usuario('admin'))
            ->test(PageForm::class)
            ->call('editar', $pagina->id)
            ->set('category_id', '')
            ->call('guardar')
            ->assertHasNoErrors();

        $this->assertNull($pagina->fresh()->category_id);
    }
}
