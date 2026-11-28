<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Media;
use App\Models\Page;
use App\Models\Project;
use App\Models\Section;
use App\Models\User;
use App\Services\Documento\ArmadorDeDocumento;
use App\Services\Documento\OpcionesDeArmado;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use Spatie\Permission\Models\Role;

/**
 * Fase 3: el documento que se arma desde la base de datos y la vista previa
 * del portal. Lo que se revisa aquí es lo que después se entrega al cliente.
 */
class VistaPreviaTest extends TestCase
{
    use RefreshDatabase;

    private function usuario(string $rol): User
    {
        $this->seed(RolesSeeder::class);

        return User::factory()->create()->assignRole($rol);
    }

    private function armador(): ArmadorDeDocumento
    {
        return app(ArmadorDeDocumento::class);
    }

    /** Un proyecto con una sección, una categoría y una página publicada. */
    private function proyecto(array $atributos = []): Project
    {
        $proyecto = Project::factory()->create($atributos + ['version' => '1.2']);

        $seccion = Section::factory()->create([
            'project_id' => $proyecto->id,
            'name' => 'Zoom Phone',
            'slug' => 'zoom',
        ]);

        $categoria = Category::factory()->create([
            'section_id' => $seccion->id,
            'name' => 'Usuarios',
        ]);

        Page::factory()->create([
            'section_id' => $seccion->id,
            'category_id' => $categoria->id,
            'title' => 'Dar de alta un usuario',
            'slug' => 'alta-usuario',
            'tags' => 'alta, extensión',
            'body_md' => "## Pasos\n1. Abrir el portal.\n\n> **Importante:** revisar licencias.\n",
        ]);

        return $proyecto;
    }

    public function test_el_documento_lleva_los_datos_del_proyecto_y_sus_paginas(): void
    {
        $documento = $this->armador()->armar($this->proyecto(['name' => 'Telefonía Zoom']));

        $datos = $documento->datos();

        $this->assertSame('Telefonía Zoom', $datos['titulo']);
        $this->assertSame('1.2', $datos['version']);
        $this->assertCount(1, $datos['secciones']);
        $this->assertSame(1, $documento->totalPaginas);

        $pagina = $datos['secciones'][0]['paginas'][0];

        $this->assertSame('alta-usuario', $pagina['id']);
        $this->assertSame('Usuarios', $pagina['categoria']);
        $this->assertStringContainsString('<h2>Pasos</h2>', $pagina['html']);
        $this->assertStringContainsString('nota-advertencia', $pagina['html']);

        // El buscador del documento indexa texto, no etiquetas.
        $this->assertStringNotContainsString('<', $pagina['texto']);
        $this->assertStringContainsString('Abrir el portal', $pagina['texto']);
    }

    public function test_los_borradores_solo_aparecen_cuando_se_piden(): void
    {
        $proyecto = $this->proyecto();
        $seccion = $proyecto->sections()->first();

        Page::factory()->borrador()->create([
            'section_id' => $seccion->id,
            'title' => 'Alta de área común',
            'slug' => 'area-comun',
        ]);

        $conBorradores = $this->armador()->armar($proyecto, OpcionesDeArmado::paraVistaPrevia(true));
        $soloPublicadas = $this->armador()->armar($proyecto, OpcionesDeArmado::paraVistaPrevia(false));

        $this->assertSame(2, $conBorradores->totalPaginas);
        $this->assertSame(1, $soloPublicadas->totalPaginas);

        $marcadas = collect($conBorradores->datos()['secciones'][0]['paginas'])
            ->where('borrador', true)
            ->pluck('id');

        $this->assertSame(['area-comun'], $marcadas->all());
    }

    public function test_avisa_cuando_falta_una_imagen_o_un_enlace_no_lleva_a_nada(): void
    {
        $proyecto = $this->proyecto();

        Page::factory()->create([
            'section_id' => $proyecto->sections()->first()->id,
            'title' => 'Página con pendientes',
            'slug' => 'pendientes',
            'body_md' => "![Captura](imagenes/no-existe.png)\n\nVer [otra cosa](#zoom/inexistente).\n",
        ]);

        $avisos = implode("\n", $this->armador()->armar($proyecto)->avisos);

        $this->assertStringContainsString('imagenes/no-existe.png', $avisos);
        $this->assertStringContainsString('zoom/inexistente', $avisos);
    }

    public function test_un_enlace_a_una_pagina_que_si_existe_no_genera_aviso(): void
    {
        $proyecto = $this->proyecto();

        Page::factory()->create([
            'section_id' => $proyecto->sections()->first()->id,
            'slug' => 'enlaza',
            'body_md' => "Ver [el alta](#zoom/alta-usuario).\n",
        ]);

        $documento = $this->armador()->armar($proyecto);

        $this->assertFalse($documento->tieneAvisos(), implode("\n", $documento->avisos));
    }

    public function test_al_entregar_la_imagen_viaja_dentro_del_documento(): void
    {
        Storage::fake('public');

        $proyecto = $this->proyecto();

        Storage::disk('public')->put('proyectos/zoom/captura.png', base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg=='
        ));

        Media::factory()->create([
            'project_id' => $proyecto->id,
            'path' => 'imagenes/captura.png',
            'disk_path' => 'proyectos/zoom/captura.png',
            'mime' => 'image/png',
        ]);

        Page::factory()->create([
            'section_id' => $proyecto->sections()->first()->id,
            'slug' => 'con-imagen',
            'body_md' => "![Captura](imagenes/captura.png)\n",
        ]);

        $incrustado = $this->armador()->armar($proyecto, new OpcionesDeArmado(imagenes: 'incrustada'));
        $carpeta = $this->armador()->armar($proyecto, new OpcionesDeArmado(imagenes: 'carpeta'));

        $html = fn ($documento) => collect($documento->datos()['secciones'][0]['paginas'])
            ->firstWhere('id', 'con-imagen')['html'];

        $this->assertStringContainsString('src="data:image/png;base64,', $html($incrustado));
        $this->assertStringContainsString('src="imagenes/captura.png"', $html($carpeta));

        // Al entregar como carpeta hay que saber qué archivos copiar.
        $this->assertArrayHasKey('imagenes/captura.png', $carpeta->medios);
    }

    public function test_la_seccion_en_preparacion_llega_al_documento_marcada(): void
    {
        $proyecto = $this->proyecto();

        Section::factory()->enPreparacion()->create([
            'project_id' => $proyecto->id,
            'name' => 'Red y cableado',
            'slug' => 'red',
            'description' => 'Switches y VLAN de voz.',
        ]);

        $secciones = collect($this->armador()->armar($proyecto)->datos()['secciones']);
        $red = $secciones->firstWhere('id', 'red');

        $this->assertNotNull($red, 'La sección en preparación debe anunciarse en el documento.');
        $this->assertFalse($red['activa']);
        $this->assertSame([], $red['paginas']);
    }

    public function test_el_admin_abre_la_vista_previa_y_puede_dejar_fuera_los_borradores(): void
    {
        $proyecto = $this->proyecto();

        Page::factory()->borrador()->create([
            'section_id' => $proyecto->sections()->first()->id,
            'title' => 'Alta de área común',
            'slug' => 'area-comun',
        ]);

        $this->actingAs($this->usuario('admin'))
            ->get(route('admin.projects.preview', $proyecto->id))
            ->assertOk()
            ->assertSee('Vista previa')
            ->assertSee('area-comun', false);

        $this->actingAs($this->usuario('admin'))
            ->get(route('admin.projects.preview', ['project' => $proyecto->id, 'borradores' => 0]))
            ->assertOk()
            ->assertDontSee('area-comun', false);
    }

    public function test_el_documento_trae_sus_estilos_y_su_comportamiento_incrustados(): void
    {
        $respuesta = $this->actingAs($this->usuario('admin'))
            ->get(route('admin.projects.preview', $this->proyecto()->id));

        $html = $respuesta->getContent();

        $this->assertStringContainsString('<style>', $html);
        $this->assertStringContainsString('id="datos-documento"', $html);

        // Nada que el documento tenga que descargar: se abre sin red.
        $this->assertStringNotContainsString('<link ', $html);
        $this->assertStringNotContainsString('<script src=', $html);
        $this->assertStringNotContainsString('rappasoft', $html);
        $this->assertStringNotContainsString('livewire', $html);

        // El JSON no debe poder cerrar la etiqueta <script> antes de tiempo.
        $this->assertStringNotContainsString('</script>"', $html);
    }

    public function test_el_creador_ve_la_vista_previa_de_cualquier_proyecto(): void
    {
        $creador = $this->usuario('creador');
        $suyo = $this->proyecto();
        $otro = $this->proyecto();

        $suyo->creators()->attach($creador);

        $this->actingAs($creador)
            ->get(route('admin.projects.preview', $suyo->id))
            ->assertOk();

        $this->actingAs($creador)
            ->get(route('admin.projects.preview', $otro->id))
            ->assertOk();
    }

    /** Lo que decide es el permiso. */
    public function test_un_rol_sin_la_vista_previa_no_la_abre(): void
    {
        $usuario = $this->usuario('creador');
        $proyecto = $this->proyecto();
        Role::findByName('creador', 'web')->syncPermissions(['proyectos.ver']);

        $this->actingAs($usuario->fresh())
            ->get(route('admin.projects.preview', $proyecto->id))
            ->assertForbidden();
    }
}
