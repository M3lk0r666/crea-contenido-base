<?php

namespace Tests\Feature;

use App\Livewire\Content\PageForm;
use App\Livewire\Content\SectionForm;
use App\Livewire\Content\Structure;
use App\Models\Category;
use App\Models\Page;
use App\Models\Project;
use App\Models\Section;
use App\Models\User;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;
use Spatie\Permission\Models\Role;

class ContentStructureTest extends TestCase
{
    use RefreshDatabase;

    private function usuario(string $rol): User
    {
        $this->seed(RolesSeeder::class);

        return User::factory()->create()->assignRole($rol);
    }

    public function test_el_admin_ve_la_estructura_de_cualquier_proyecto(): void
    {
        $proyecto = Project::factory()->create();
        $seccion = Section::factory()->create(['project_id' => $proyecto->id, 'name' => 'Zoom Phone']);
        $categoria = Category::factory()->create(['section_id' => $seccion->id, 'name' => 'Usuarios']);
        Page::factory()->create([
            'section_id' => $seccion->id,
            'category_id' => $categoria->id,
            'title' => 'Dar de alta un usuario',
        ]);

        $this->actingAs($this->usuario('admin'))
            ->get(route('admin.projects.content', $proyecto->id))
            ->assertOk()
            ->assertSee('Zoom Phone')
            ->assertSee('Usuarios')
            ->assertSee('Dar de alta un usuario');
    }

    /** Taller compartido: entra esté asignado o no. */
    public function test_un_creador_entra_al_contenido_de_cualquier_proyecto(): void
    {
        $proyecto = Project::factory()->create();

        $this->actingAs($this->usuario('creador'))
            ->get(route('admin.projects.content', $proyecto->id))
            ->assertOk();
    }

    public function test_un_rol_sin_el_permiso_de_contenido_no_entra(): void
    {
        $proyecto = Project::factory()->create();
        $usuario = $this->usuario('creador');
        Role::findByName('creador', 'web')->syncPermissions(['proyectos.ver']);

        $this->actingAs($usuario->fresh())
            ->get(route('admin.projects.content', $proyecto->id))
            ->assertForbidden();
    }

    public function test_se_crea_una_seccion_y_toma_su_slug_del_nombre(): void
    {
        $proyecto = Project::factory()->create();

        Livewire::actingAs($this->usuario('admin'))
            ->test(SectionForm::class)
            ->call('crear', $proyecto->id)
            ->set('name', 'Uso de teléfonos')
            ->call('guardar')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('sections', [
            'project_id' => $proyecto->id,
            'slug' => 'uso-de-telefonos',
        ]);
    }

    public function test_el_slug_de_la_pagina_ignora_el_prefijo_del_titulo(): void
    {
        $seccion = Section::factory()->create();

        Livewire::actingAs($this->usuario('admin'))
            ->test(PageForm::class)
            ->call('crear', $seccion->id)
            ->set('title', 'GRP2670 · Transferir una llamada')
            ->call('guardar')
            ->assertHasNoErrors();

        $pagina = Page::firstWhere('section_id', $seccion->id);

        $this->assertSame('transferir-una-llamada', $pagina->slug);
        $this->assertSame('Transferir una llamada', $pagina->tituloDeMenu());
    }

    public function test_dos_secciones_pueden_tener_paginas_con_el_mismo_slug(): void
    {
        $uno = Section::factory()->create();
        $dos = Section::factory()->create();

        Page::factory()->create(['section_id' => $uno->id, 'title' => 'Transferir', 'slug' => 'transferir']);
        Page::factory()->create(['section_id' => $dos->id, 'title' => 'Transferir', 'slug' => 'transferir']);

        $this->assertSame(2, Page::where('slug', 'transferir')->count());
    }

    public function test_las_paginas_nuevas_se_colocan_al_final(): void
    {
        $seccion = Section::factory()->create();
        $categoria = Category::factory()->create(['section_id' => $seccion->id]);

        $primera = Page::factory()->create(['section_id' => $seccion->id, 'category_id' => $categoria->id]);
        $segunda = Page::factory()->create(['section_id' => $seccion->id, 'category_id' => $categoria->id]);

        $this->assertSame(1, $primera->position);
        $this->assertSame(2, $segunda->position);
    }

    public function test_se_reordenan_las_paginas_arrastrando(): void
    {
        $proyecto = Project::factory()->create();
        $seccion = Section::factory()->create(['project_id' => $proyecto->id]);
        $categoria = Category::factory()->create(['section_id' => $seccion->id]);

        $a = Page::factory()->create(['section_id' => $seccion->id, 'category_id' => $categoria->id]);
        $b = Page::factory()->create(['section_id' => $seccion->id, 'category_id' => $categoria->id]);
        $c = Page::factory()->create(['section_id' => $seccion->id, 'category_id' => $categoria->id]);

        Livewire::actingAs($this->usuario('admin'))
            ->test(Structure::class, ['project' => $proyecto])
            ->call('reordenar', 'pagina', (string) $categoria->id, [$c->id, $a->id, $b->id]);

        $this->assertSame(1, $c->fresh()->position);
        $this->assertSame(2, $a->fresh()->position);
        $this->assertSame(3, $b->fresh()->position);
    }

    public function test_reordenar_no_toca_paginas_de_otra_categoria(): void
    {
        $proyecto = Project::factory()->create();
        $seccion = Section::factory()->create(['project_id' => $proyecto->id]);
        $mia = Category::factory()->create(['section_id' => $seccion->id]);
        $otra = Category::factory()->create(['section_id' => $seccion->id]);

        $propia = Page::factory()->create(['section_id' => $seccion->id, 'category_id' => $mia->id]);
        $ajena = Page::factory()->create(['section_id' => $seccion->id, 'category_id' => $otra->id]);
        $posicionAjena = $ajena->position;

        Livewire::actingAs($this->usuario('admin'))
            ->test(Structure::class, ['project' => $proyecto])
            ->call('reordenar', 'pagina', (string) $mia->id, [$ajena->id, $propia->id]);

        $this->assertSame($posicionAjena, $ajena->fresh()->position);
    }

    public function test_al_borrar_una_categoria_sus_paginas_quedan_sin_categoria(): void
    {
        $proyecto = Project::factory()->create();
        $seccion = Section::factory()->create(['project_id' => $proyecto->id]);
        $categoria = Category::factory()->create(['section_id' => $seccion->id]);
        $pagina = Page::factory()->create(['section_id' => $seccion->id, 'category_id' => $categoria->id]);

        Livewire::actingAs($this->usuario('admin'))
            ->test(Structure::class, ['project' => $proyecto])
            ->call('eliminarCategoria', $categoria->id);

        $this->assertNull($pagina->fresh()->category_id);
        $this->assertDatabaseMissing('categories', ['id' => $categoria->id]);
    }

    public function test_al_borrar_una_seccion_se_va_su_contenido(): void
    {
        $proyecto = Project::factory()->create();
        $seccion = Section::factory()->create(['project_id' => $proyecto->id]);
        $categoria = Category::factory()->create(['section_id' => $seccion->id]);
        $pagina = Page::factory()->create(['section_id' => $seccion->id, 'category_id' => $categoria->id]);

        Livewire::actingAs($this->usuario('admin'))
            ->test(Structure::class, ['project' => $proyecto])
            ->call('eliminarSeccion', $seccion->id);

        $this->assertDatabaseMissing('categories', ['id' => $categoria->id]);
        $this->assertDatabaseMissing('pages', ['id' => $pagina->id]);
    }

    /**
      * Montar la pantalla solo pide «proyectos.ver»; lo que pide
      * «contenido.editar» es la acción de reordenar, así que hay que
      * llamarla para probar el candado.
      */
    public function test_un_rol_sin_el_permiso_de_contenido_no_puede_reordenar(): void
    {
        $proyecto = Project::factory()->create();
        $seccion = Section::factory()->create(['project_id' => $proyecto->id]);
        $usuario = $this->usuario('creador');
        Role::findByName('creador', 'web')->syncPermissions(['proyectos.ver', 'contenido.ver']);

        Livewire::actingAs($usuario->fresh())
            ->test(Structure::class, ['project' => $proyecto])
            ->call('reordenar', 'seccion', null, [$seccion->id])
            ->assertForbidden();
    }

    public function test_la_estructura_marca_estado_y_capturas_de_cada_pagina(): void
    {
        $proyecto = Project::factory()->create();
        $seccion = Section::factory()->create(['project_id' => $proyecto->id]);
        Page::factory()->create([
            'section_id' => $seccion->id,
            'title' => 'Con imagen',
            'status' => 'publicada',
            'body_md' => "Paso uno\n![Pantalla](imagenes/a.png)",
        ]);
        Page::factory()->create([
            'section_id' => $seccion->id,
            'title' => 'Sin imagen',
            'status' => 'borrador',
            'body_md' => 'Solo texto',
        ]);

        Livewire::actingAs($this->usuario('admin'))
            ->test(Structure::class, ['project' => $proyecto])
            ->assertViewHas('sinCapturas', 1)
            ->assertSee('1 captura')
            ->assertSee('Sin captura')
            ->assertSee('Borrador')
            ->assertSee('Sin capturas');
    }
}
