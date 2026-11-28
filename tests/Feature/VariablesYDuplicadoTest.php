<?php

namespace Tests\Feature;

use App\Livewire\Content\Structure;
use App\Livewire\Content\TraerPaginas;
use App\Livewire\Projects\Duplicar as DuplicarProyecto;
use App\Models\Category;
use App\Models\Client;
use App\Models\Media;
use App\Models\Page;
use App\Models\Project;
use App\Models\Section;
use App\Models\User;
use App\Services\Documento\ArmadorDeDocumento;
use App\Services\Documento\OpcionesDeArmado;
use App\Services\Duplicar\Duplicador;
use App\Services\Variables\VariablesDelProyecto;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;
use Spatie\Permission\Models\Role;

/**
 * Fase 6A: reutilizar lo ya escrito.
 *
 * El caso que importa: la misma guía para otra sede. Se duplica, se cambian
 * las variables y el documento nuevo queda correcto sin tocar una página.
 */
class VariablesYDuplicadoTest extends TestCase
{
    use RefreshDatabase;

    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==';

    private function usuario(string $rol): User
    {
        $this->seed(RolesSeeder::class);

        return User::factory()->create()->assignRole($rol);
    }

    private function variables(): VariablesDelProyecto
    {
        return app(VariablesDelProyecto::class);
    }

    /** Proyecto con una imagen y una página que usa {{sede}}. */
    private function proyectoConSede(array $valores = ['sede' => 'Centro']): Project
    {
        Storage::fake('public');

        $proyecto = Project::factory()->create([
            'name' => 'Telefonía {{sede}}',
            'subtitle' => 'Guía de la sede {{sede}}',
            'settings' => ['variables' => $valores],
        ]);

        $seccion = Section::factory()->create(['project_id' => $proyecto->id, 'slug' => 'zoom']);
        $categoria = Category::factory()->create(['section_id' => $seccion->id, 'name' => 'Usuarios']);

        Storage::disk('public')->put('proyectos/captura.png', base64_decode(self::PNG));

        Media::factory()->create([
            'project_id' => $proyecto->id,
            'path' => 'imagenes/captura.png',
            'disk_path' => 'proyectos/captura.png',
            'mime' => 'image/png',
        ]);

        Page::factory()->create([
            'section_id' => $seccion->id,
            'category_id' => $categoria->id,
            'title' => 'Alta de usuario en {{sede}}',
            'slug' => 'alta-usuario',
            'summary' => 'Para la sede {{sede}}.',
            'portal_path' => 'Sitio {{sede}} > Usuarios',
            'body_md' => "## Pasos\n![Captura](imagenes/captura.png)\n1. Entrar al sitio {{sede}}.\n",
        ]);

        return $proyecto;
    }

    public function test_la_variable_se_cambia_por_su_valor_en_todo_el_documento(): void
    {
        $documento = app(ArmadorDeDocumento::class)
            ->armar($this->proyectoConSede(['sede' => 'Casa Libertad']), OpcionesDeArmado::paraVistaPrevia());

        $datos = $documento->datos();
        $pagina = $datos['secciones'][0]['paginas'][0];

        $this->assertSame('Telefonía Casa Libertad', $datos['titulo']);
        $this->assertSame('Guía de la sede Casa Libertad', $datos['subtitulo']);
        $this->assertSame('Alta de usuario en Casa Libertad', $pagina['titulo']);
        $this->assertSame('Para la sede Casa Libertad.', $pagina['resumen']);
        $this->assertSame('Sitio Casa Libertad > Usuarios', $pagina['ruta']);
        $this->assertStringContainsString('Entrar al sitio Casa Libertad', $pagina['html']);
        $this->assertStringNotContainsString('{{sede}}', $pagina['html']);
    }

    public function test_una_variable_sin_valor_se_queda_a_la_vista_y_se_avisa(): void
    {
        $documento = app(ArmadorDeDocumento::class)
            ->armar($this->proyectoConSede([]), OpcionesDeArmado::paraVistaPrevia());

        $avisos = implode("\n", $documento->avisos);

        $this->assertStringContainsString('sede', $avisos);
        $this->assertStringContainsString('no tiene valor', $avisos);

        // Se queda escrita: así el revisor la encuentra en vez de verla desaparecer.
        $this->assertStringContainsString('{{sede}}', $documento->datos()['secciones'][0]['paginas'][0]['html']);
    }

    public function test_el_nombre_de_la_variable_no_distingue_mayusculas_ni_espacios(): void
    {
        $valores = ['sede' => 'Norte'];

        $this->assertSame('Norte', $this->variables()->aplicar('{{ SEDE }}', $valores));
        $this->assertSame('Norte', $this->variables()->aplicar('{{Sede}}', $valores));
    }

    public function test_el_sistema_detecta_las_variables_que_usa_el_contenido(): void
    {
        $proyecto = $this->proyectoConSede(['sede' => 'Centro']);

        Page::factory()->create([
            'section_id' => $proyecto->sections()->first()->id,
            'body_md' => 'Marcar al {{conmutador}} y preguntar por {{responsable}}.',
        ]);

        $usadas = $this->variables()->usadasEn($proyecto);

        $this->assertSame(['conmutador', 'responsable', 'sede'], array_keys($usadas));
        $this->assertSame('Centro', $usadas['sede']);
        $this->assertSame('', $usadas['conmutador']);
    }

    public function test_al_duplicar_se_copia_el_contenido_y_las_imagenes(): void
    {
        $origen = $this->proyectoConSede();
        $otroCliente = Client::factory()->create();

        $copia = app(Duplicador::class)->proyecto($origen, [
            'name' => 'Telefonía Norte',
            'client_id' => $otroCliente->id,
            'variables' => ['sede' => 'Norte'],
        ]);

        $this->assertNotSame($origen->id, $copia->id);
        $this->assertSame($otroCliente->id, $copia->client_id);
        $this->assertSame(1, $copia->sections()->count());
        $this->assertSame(1, $copia->pages()->count());

        // Los archivos son propios: borrar uno no debe romper el otro.
        $medioOriginal = Media::where('project_id', $origen->id)->first();
        $medioCopia = Media::where('project_id', $copia->id)->first();

        $this->assertSame($medioOriginal->path, $medioCopia->path, 'La ruta del Markdown se conserva.');
        $this->assertNotSame($medioOriginal->disk_path, $medioCopia->disk_path, 'El archivo debe ser otro.');
        Storage::disk('public')->assertExists($medioCopia->disk_path);
    }

    public function test_la_copia_usa_sus_propias_variables(): void
    {
        $origen = $this->proyectoConSede(['sede' => 'Centro']);

        $copia = app(Duplicador::class)->proyecto($origen, [
            'name' => 'Telefonía Norte',
            'variables' => ['sede' => 'Norte'],
        ]);

        $armador = app(ArmadorDeDocumento::class);

        $this->assertStringContainsString(
            'Entrar al sitio Norte',
            $armador->armar($copia, OpcionesDeArmado::paraVistaPrevia())->datos()['secciones'][0]['paginas'][0]['html']
        );

        // Y el original se queda como estaba.
        $this->assertStringContainsString(
            'Entrar al sitio Centro',
            $armador->armar($origen, OpcionesDeArmado::paraVistaPrevia())->datos()['secciones'][0]['paginas'][0]['html']
        );
    }

    public function test_al_borrar_el_original_la_copia_sigue_completa(): void
    {
        $origen = $this->proyectoConSede();

        $copia = app(Duplicador::class)->proyecto($origen, ['name' => 'Telefonía Norte']);
        $rutaCopia = Media::where('project_id', $copia->id)->first()->disk_path;

        $origen->delete();

        Storage::disk('public')->assertExists($rutaCopia);
        $this->assertSame(1, $copia->fresh()->pages()->count());
    }

    public function test_duplicar_una_seccion_la_deja_en_el_mismo_proyecto(): void
    {
        $proyecto = $this->proyectoConSede();
        $seccion = $proyecto->sections()->first();

        $copia = app(Duplicador::class)->seccion($seccion);

        $this->assertSame($proyecto->id, $copia->project_id);
        $this->assertStringEndsWith('(copia)', $copia->name);
        $this->assertNotSame($seccion->slug, $copia->slug);
        $this->assertSame($seccion->pages()->count(), $copia->pages()->count());
    }

    public function test_duplicar_una_pagina_la_deja_al_final_de_su_seccion(): void
    {
        $proyecto = $this->proyectoConSede();
        $pagina = $proyecto->pages()->first();

        $copia = app(Duplicador::class)->pagina($pagina);

        $this->assertSame($pagina->section_id, $copia->section_id);
        $this->assertNotSame($pagina->slug, $copia->slug);
        $this->assertGreaterThan($pagina->position, $copia->position);
    }

    public function test_se_traen_paginas_de_otro_proyecto_con_sus_imagenes(): void
    {
        $origen = $this->proyectoConSede();

        $destino = Project::factory()->create();
        $seccionDestino = Section::factory()->create(['project_id' => $destino->id]);

        $copias = app(Duplicador::class)->paginasA(
            [$origen->pages()->first()],
            $seccionDestino
        );

        $this->assertCount(1, $copias);
        $this->assertSame($seccionDestino->id, $copias[0]->section_id);

        // La categoría era del otro proyecto: la copia queda suelta.
        $this->assertNull($copias[0]->category_id);

        $medio = Media::where('project_id', $destino->id)->first();

        $this->assertNotNull($medio, 'La imagen que usa la página debe viajar con ella.');
        $this->assertSame('imagenes/captura.png', $medio->path);
    }

    public function test_el_boton_duplicar_crea_el_documento_desde_el_portal(): void
    {
        $origen = $this->proyectoConSede();

        Livewire::actingAs($this->usuario('admin'))
            ->test(DuplicarProyecto::class)
            ->dispatch('proyecto-duplicar', id: $origen->id)
            ->assertSet('abierto', true)
            ->set('name', 'Telefonía San Lorenzo')
            ->set('variables.0.valor', 'San Lorenzo')
            ->call('duplicar');

        $copia = Project::firstWhere('name', 'Telefonía San Lorenzo');

        $this->assertNotNull($copia);
        $this->assertSame('San Lorenzo', $copia->settings['variables']['sede']);
    }

    /** Lo que decide es el permiso de crear proyectos, que el creador ya tiene. */
    public function test_un_rol_sin_el_permiso_de_crear_no_duplica_proyectos(): void
    {
        $origen = $this->proyectoConSede();
        $usuario = $this->usuario('creador');
        Role::findByName('creador', 'web')->syncPermissions(['proyectos.ver']);

        Livewire::actingAs($usuario->fresh())
            ->test(DuplicarProyecto::class)
            ->dispatch('proyecto-duplicar', id: $origen->id)
            ->assertForbidden();
    }

    /** Taller compartido: puede traer páginas de cualquier proyecto. */
    public function test_el_creador_trae_paginas_de_cualquier_proyecto(): void
    {
        $destino = $this->proyectoConSede();
        $creador = $this->usuario('creador');
        $destino->creators()->attach($creador);

        $suyo = Project::factory()->create(['name' => 'Proyecto propio']);
        $suyo->creators()->attach($creador);
        Section::factory()->create(['project_id' => $suyo->id]);

        $otro = Project::factory()->create(['name' => 'Proyecto de otra persona']);
        Section::factory()->create(['project_id' => $otro->id]);

        Livewire::actingAs($creador)
            ->test(TraerPaginas::class, ['project' => $destino])
            ->dispatch('paginas-traer', sectionId: $destino->sections()->first()->id)
            ->assertSee('Proyecto propio')
            ->assertSee('Proyecto de otra persona');
    }

    public function test_duplicar_una_seccion_desde_la_pantalla_de_contenido(): void
    {
        $proyecto = $this->proyectoConSede();

        Livewire::actingAs($this->usuario('admin'))
            ->test(Structure::class, ['project' => $proyecto])
            ->call('duplicarSeccion', $proyecto->sections()->first()->id);

        $this->assertSame(2, $proyecto->sections()->count());
    }
}
