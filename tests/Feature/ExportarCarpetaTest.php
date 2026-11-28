<?php

namespace Tests\Feature;

use App\Enums\OutputMode;
use App\Enums\PageStatus;
use App\Enums\SectionStatus;
use App\Livewire\Builds\Launcher;
use App\Models\Category;
use App\Models\Client;
use App\Models\Media;
use App\Models\Page;
use App\Models\Project;
use App\Models\Section;
use App\Models\User;
use App\Services\Build\ConstructorDeDocumento;
use App\Services\Build\OpcionesDeConstruccion;
use App\Services\Export\ExportadorDeCarpeta;
use App\Services\Import\ImportadorDeCarpeta;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;
use ZipArchive;

/**
 * Exportar el contenido a carpeta.
 *
 * La prueba que importa es la de ida y vuelta: exportar, volver a importar y
 * comprobar que queda el mismo documento. Mientras eso se cumpla, los dos
 * lados no se pueden desincronizar sin que alguien se entere.
 */
class ExportarCarpetaTest extends TestCase
{
    use RefreshDatabase;

    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==';

    private function usuario(string $rol): User
    {
        $this->seed(RolesSeeder::class);

        return User::factory()->create()->assignRole($rol);
    }

    /** Un proyecto con todo lo que el formato sabe representar. */
    private function proyectoCompleto(): Project
    {
        Storage::fake('public');
        Storage::fake('builds');

        $proyecto = Project::factory()->create([
            'name' => 'Telefonía Zoom',
            'subtitle' => 'Guía de operación',
            'version' => '1.2',
            'output_filename' => 'guia.html',
            'settings' => ['pie' => 'Netjer · Uso interno'],
        ]);

        $seccion = Section::factory()->create([
            'project_id' => $proyecto->id,
            'name' => 'Zoom Phone',
            'slug' => 'zoom',
            'description' => 'Altas y cambios.',
            'search_placeholder' => 'dar de alta…',
            'position' => 1,
        ]);

        Section::factory()->enPreparacion()->create([
            'project_id' => $proyecto->id,
            'name' => 'Red',
            'slug' => 'red',
            'position' => 2,
        ]);

        $usuarios = Category::factory()->create(['section_id' => $seccion->id, 'name' => 'Usuarios', 'position' => 1]);
        Category::factory()->create(['section_id' => $seccion->id, 'name' => 'Referencia', 'position' => 2]);

        Storage::disk('public')->put('proyectos/captura.png', base64_decode(self::PNG));

        Media::factory()->create([
            'project_id' => $proyecto->id,
            'path' => 'imagenes/captura.png',
            'disk_path' => 'proyectos/captura.png',
            'mime' => 'image/png',
        ]);

        $alta = Page::factory()->create([
            'section_id' => $seccion->id,
            'category_id' => $usuarios->id,
            'title' => 'Dar de alta un usuario',
            'slug' => 'alta-usuario',
            'summary' => 'Registrar a una persona.',
            'portal_path' => 'Administración de telefonía > Usuarios',
            'tags' => 'alta, usuario',
            'body_md' => "## Pasos\n![Captura](imagenes/captura.png)\n1. Abrir el portal.\n",
            'position' => 1,
        ]);

        Page::factory()->borrador()->create([
            'section_id' => $seccion->id,
            'title' => 'Alta de área común',
            'slug' => 'area-comun',
            'position' => 2,
        ]);

        $seccion->featuredPages()->sync([$alta->id => ['position' => 1]]);

        return $proyecto->fresh();
    }

    /** Descomprime el ZIP exportado en una carpeta temporal. */
    private function descomprimir(string $rutaZip): string
    {
        $destino = sys_get_temp_dir().'/exportado-'.uniqid();
        mkdir($destino, 0775, true);

        $temporal = tempnam(sys_get_temp_dir(), 'zip');
        file_put_contents($temporal, Storage::disk('builds')->get($rutaZip));

        $zip = new ZipArchive;
        $this->assertTrue($zip->open($temporal) === true);
        $zip->extractTo($destino);
        $zip->close();

        @unlink($temporal);

        return $destino;
    }

    public function test_la_carpeta_tiene_la_estructura_que_el_importador_entiende(): void
    {
        $proyecto = $this->proyectoCompleto();

        app(ExportadorDeCarpeta::class)->aZip($proyecto, 'export/prueba.zip');

        $carpeta = $this->descomprimir('export/prueba.zip');

        $this->assertFileExists($carpeta.'/guia.txt');
        $this->assertFileExists($carpeta.'/LEEME.txt');
        $this->assertFileExists($carpeta.'/contenido/zoom/_plataforma.txt');
        $this->assertFileExists($carpeta.'/imagenes/captura.png');

        $guia = file_get_contents($carpeta.'/guia.txt');

        $this->assertStringContainsString('titulo: Telefonía Zoom', $guia);
        $this->assertStringContainsString('version: 1.2', $guia);
        $this->assertStringContainsString('plataformas: zoom, red', $guia);

        $plataforma = file_get_contents($carpeta.'/contenido/zoom/_plataforma.txt');

        $this->assertStringContainsString('nombre: Zoom Phone', $plataforma);
        $this->assertStringContainsString('categorias: Usuarios | Referencia', $plataforma);
        $this->assertStringContainsString('frecuentes: alta-usuario', $plataforma);
    }

    public function test_cada_pagina_lleva_su_encabezado_y_su_texto(): void
    {
        $proyecto = $this->proyectoCompleto();

        app(ExportadorDeCarpeta::class)->aZip($proyecto, 'export/prueba.zip');
        $carpeta = $this->descomprimir('export/prueba.zip');

        $archivos = glob($carpeta.'/contenido/zoom/*.md');

        $this->assertCount(2, $archivos, 'Las dos páginas, borrador incluido.');

        $primera = file_get_contents($archivos[0]);

        $this->assertStringStartsWith("---\n", $primera);
        $this->assertStringContainsString('titulo: Dar de alta un usuario', $primera);
        $this->assertStringContainsString('categoria: Usuarios', $primera);
        $this->assertStringContainsString('etiquetas: alta, usuario', $primera);
        $this->assertStringContainsString('![Captura](imagenes/captura.png)', $primera);

        // El número del nombre conserva el orden.
        $this->assertStringContainsString('010-alta-usuario.md', $archivos[0]);
    }

    public function test_exportar_y_volver_a_importar_deja_el_mismo_documento(): void
    {
        $original = $this->proyectoCompleto();

        app(ExportadorDeCarpeta::class)->aZip($original, 'export/prueba.zip');
        $carpeta = $this->descomprimir('export/prueba.zip');

        $cliente = Client::factory()->create(['name' => 'Otro cliente']);

        $resultado = app(ImportadorDeCarpeta::class)->importar($carpeta, $cliente);
        $copia = $resultado['proyecto'];

        $this->assertSame($original->name, $copia->name);
        $this->assertSame($original->subtitle, $copia->subtitle);
        $this->assertSame($original->version, $copia->version);
        $this->assertSame($original->settings['pie'], $copia->settings['pie']);

        $this->assertSame($original->sections()->count(), $copia->sections()->count());
        $this->assertSame($original->pages()->count(), $copia->pages()->count());

        $seccion = $copia->sections()->where('slug', 'zoom')->first();

        $this->assertSame('Zoom Phone', $seccion->name);
        $this->assertSame('dar de alta…', $seccion->search_placeholder);
        $this->assertSame(['Usuarios', 'Referencia'], $seccion->categories()->orderBy('position')->pluck('name')->all());
        $this->assertSame(['alta-usuario'], $seccion->featuredPages()->pluck('slug')->all());

        // La sección en preparación conserva su estado.
        $this->assertSame(
            SectionStatus::EnPreparacion,
            $copia->sections()->where('slug', 'red')->first()->status
        );

        $pagina = $copia->pages()->where('pages.slug', 'alta-usuario')->first();

        $this->assertSame('Dar de alta un usuario', $pagina->title);
        $this->assertSame('Registrar a una persona.', $pagina->summary);
        $this->assertSame('Administración de telefonía > Usuarios', $pagina->portal_path);
        $this->assertSame('alta, usuario', $pagina->tags);
        $this->assertSame('Usuarios', $pagina->category->name);
        $this->assertStringContainsString('1. Abrir el portal.', $pagina->body_md);

        // El borrador sigue siendo borrador.
        $this->assertSame(
            PageStatus::Borrador,
            $copia->pages()->where('pages.slug', 'area-comun')->first()->status
        );

        // Y la imagen viajó.
        $this->assertSame(1, Media::where('project_id', $copia->id)->count());
    }

    public function test_se_construye_desde_el_portal_como_un_formato_mas(): void
    {
        $proyecto = $this->proyectoCompleto();
        $admin = $this->usuario('admin');

        $build = app(ConstructorDeDocumento::class)->construir(
            $proyecto,
            new OpcionesDeConstruccion(modo: OutputMode::Markdown),
            $admin
        );

        $this->assertTrue($build->estaLista());
        $this->assertSame(OutputMode::Markdown, $build->output_mode);
        $this->assertStringEndsWith('-contenido.zip', $build->filename);
        $this->assertStringContainsString('borradores incluidos', implode("\n", $build->avisos()));
    }

    public function test_el_modal_separa_lo_del_cliente_de_lo_nuestro(): void
    {
        $proyecto = $this->proyectoCompleto();

        $componente = Livewire::actingAs($this->usuario('admin'))
            ->test(Launcher::class, ['project' => $proyecto])
            ->dispatch('construccion-abrir');

        $modos = $componente->viewData('modos');

        $this->assertSame(
            ['autocontenido', 'carpeta', 'pdf'],
            array_column($modos['cliente'], 'id')
        );

        $this->assertSame(['markdown'], array_column($modos['fuente'], 'id'));
    }

    public function test_al_elegir_markdown_el_modal_avisa_que_van_los_borradores(): void
    {
        $proyecto = $this->proyectoCompleto();

        Livewire::actingAs($this->usuario('admin'))
            ->test(Launcher::class, ['project' => $proyecto])
            ->dispatch('construccion-abrir')
            ->set('modo', 'markdown')
            ->assertSee('es el fuente, no lo que ve el cliente')
            ->assertDontSee('Los borradores se quedan fuera');
    }

}
