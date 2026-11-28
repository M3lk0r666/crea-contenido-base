<?php

namespace Tests\Feature;

use App\Enums\PageStatus;
use App\Enums\SectionStatus;
use App\Models\Client;
use App\Models\Media;
use App\Models\Page;
use App\Models\Section;
use App\Models\User;
use Database\Seeders\RolesSeeder;
use App\Services\Import\ImportadorDeCarpeta;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Importa una carpeta con la forma del generador anterior (construir.py).
 */
class ImportarCarpetaTest extends TestCase
{
    use RefreshDatabase;

    private string $carpeta;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');

        $this->carpeta = sys_get_temp_dir().'/guia-prueba-'.uniqid();
        $this->prepararCarpeta();
    }

    protected function tearDown(): void
    {
        $this->borrarCarpeta($this->carpeta);
        parent::tearDown();
    }

    private function prepararCarpeta(): void
    {
        $c = $this->carpeta;

        foreach (['contenido/zoom', 'contenido/telefonos', 'imagenes/zoom', 'documentos'] as $sub) {
            mkdir($c.'/'.$sub, 0777, true);
        }

        file_put_contents($c.'/guia.txt', <<<'TXT'
        # Configuración
        titulo: Guía de Administración de Telefonía
        subtitulo: UACM · Sede GaDi
        version: 1.2
        archivo_salida: Guia-Telefonia-UACM.html
        plataformas: zoom, telefonos
        TXT);

        file_put_contents($c.'/contenido/zoom/_plataforma.txt', <<<'TXT'
        nombre: Zoom Phone
        descripcion: Administración diaria del portal.
        estado: activa
        categorias: Usuarios | Teléfonos y aprovisionamiento
        frecuentes: alta-usuario, no-existe
        ejemplo: Ej. dar de alta usuario
        TXT);

        file_put_contents($c.'/contenido/zoom/10-alta-usuario.md', <<<'MD'
        ---
        titulo: Dar de alta un usuario
        categoria: Usuarios
        ruta: Administración de usuario > Usuarios
        resumen: Invitar a un usuario por correo.
        etiquetas: alta, nuevo usuario
        actualizado: 2026-11-08
        ---
        ## Pasos
        ![Agregar usuarios](imagenes/zoom/alta-1.png)
        1. Abrir **Usuarios**.
        MD);

        file_put_contents($c.'/contenido/zoom/20-agregar-telefono.md', <<<'MD'
        ---
        titulo: Agregar un teléfono
        categoria: Teléfonos y aprovisionamiento
        estado: borrador
        ---
        ## Pasos
        1. Capturar la MAC.
        MD);

        // Categoría que no está declarada en _plataforma.txt
        file_put_contents($c.'/contenido/zoom/30-contactos.md', <<<'MD'
        ---
        titulo: Contactos externos
        categoria: Configuración de la cuenta
        ---
        Texto.
        MD);

        // Archivo sin encabezado: debe avisar y omitirse
        file_put_contents($c.'/contenido/zoom/99-roto.md', "Sin encabezado.\n");

        file_put_contents($c.'/contenido/telefonos/_plataforma.txt', <<<'TXT'
        nombre: Uso de teléfonos
        estado: en preparación
        categorias: Grandstream GRP2602P
        TXT);

        file_put_contents($c.'/contenido/telefonos/10-conociendo.md', <<<'MD'
        ---
        titulo: GRP2602P · Conociendo el teléfono
        categoria: Grandstream GRP2602P
        ---
        Vista general.
        MD);

        // Una imagen real y un PDF simulado
        $imagen = imagecreatetruecolor(400, 300);
        imagejpeg($imagen, $c.'/imagenes/zoom/alta-1.png');
        imagedestroy($imagen);

        file_put_contents($c.'/documentos/UACM_GRP2602P.pdf', '%PDF-1.4 contenido');
    }

    private function borrarCarpeta(string $ruta): void
    {
        if (! is_dir($ruta)) {
            return;
        }

        foreach (scandir($ruta) ?: [] as $archivo) {
            if ($archivo === '.' || $archivo === '..') {
                continue;
            }

            $completa = $ruta.'/'.$archivo;
            is_dir($completa) ? $this->borrarCarpeta($completa) : @unlink($completa);
        }

        @rmdir($ruta);
    }

    public function test_importa_el_proyecto_con_su_estructura(): void
    {
        $cliente = Client::factory()->create(['slug' => 'uacm']);

        $resultado = app(ImportadorDeCarpeta::class)->importar($this->carpeta, $cliente);
        $proyecto = $resultado['proyecto'];

        $this->assertSame('Guía de Administración de Telefonía', $proyecto->name);
        $this->assertSame('1.2', $proyecto->version);
        $this->assertSame('Guia-Telefonia-UACM.html', $proyecto->output_filename);
        $this->assertSame(2, $resultado['secciones']);
        $this->assertSame(4, $resultado['paginas']);
    }

    public function test_respeta_el_orden_de_secciones_y_paginas(): void
    {
        $cliente = Client::factory()->create();
        $proyecto = app(ImportadorDeCarpeta::class)->importar($this->carpeta, $cliente)['proyecto'];

        $this->assertSame(
            ['zoom', 'telefonos'],
            $proyecto->sections()->pluck('slug')->all()
        );

        $zoom = Section::firstWhere('slug', 'zoom');

        // 10- antes que 20- antes que 30-
        $this->assertSame(
            ['alta-usuario', 'agregar-telefono', 'contactos'],
            $zoom->pages()->pluck('slug')->all()
        );
    }

    public function test_conserva_el_markdown_y_los_datos_de_cada_pagina(): void
    {
        $cliente = Client::factory()->create();
        app(ImportadorDeCarpeta::class)->importar($this->carpeta, $cliente);

        $pagina = Page::firstWhere('slug', 'alta-usuario');

        $this->assertSame('Dar de alta un usuario', $pagina->title);
        $this->assertSame('Invitar a un usuario por correo.', $pagina->summary);
        $this->assertSame('Administración de usuario > Usuarios', $pagina->portal_path);
        $this->assertStringContainsString('![Agregar usuarios](imagenes/zoom/alta-1.png)', $pagina->body_md);
        $this->assertSame(PageStatus::Publicada, $pagina->status);
        $this->assertSame('Usuarios', $pagina->category->name);
    }

    public function test_el_estado_borrador_y_las_secciones_en_preparacion_se_respetan(): void
    {
        $cliente = Client::factory()->create();
        app(ImportadorDeCarpeta::class)->importar($this->carpeta, $cliente);

        $this->assertSame(PageStatus::Borrador, Page::firstWhere('slug', 'agregar-telefono')->status);
        $this->assertSame(SectionStatus::EnPreparacion, Section::firstWhere('slug', 'telefonos')->status);
    }

    public function test_el_titulo_con_prefijo_conserva_su_nombre_completo(): void
    {
        $cliente = Client::factory()->create();
        app(ImportadorDeCarpeta::class)->importar($this->carpeta, $cliente);

        $pagina = Page::firstWhere('slug', 'conociendo');

        $this->assertSame('GRP2602P · Conociendo el teléfono', $pagina->title);
        $this->assertSame('Conociendo el teléfono', $pagina->tituloDeMenu());
    }

    public function test_las_imagenes_y_pdfs_conservan_su_ruta_del_markdown(): void
    {
        $cliente = Client::factory()->create();
        $resultado = app(ImportadorDeCarpeta::class)->importar($this->carpeta, $cliente);

        $this->assertSame(2, $resultado['medios']);
        $this->assertDatabaseHas('media', ['path' => 'imagenes/zoom/alta-1.png', 'kind' => Media::IMAGEN]);
        $this->assertDatabaseHas('media', ['path' => 'documentos/UACM_GRP2602P.pdf', 'kind' => Media::DOCUMENTO]);
    }

    public function test_avisa_de_lo_que_no_pudo_resolver(): void
    {
        $cliente = Client::factory()->create();
        $avisos = app(ImportadorDeCarpeta::class)->importar($this->carpeta, $cliente)['avisos'];

        $texto = implode("\n", $avisos);

        $this->assertStringContainsString('99-roto.md', $texto);
        $this->assertStringContainsString('Configuración de la cuenta', $texto);
        $this->assertStringContainsString('no-existe', $texto);
    }

    public function test_las_tareas_frecuentes_quedan_enlazadas(): void
    {
        $cliente = Client::factory()->create();
        app(ImportadorDeCarpeta::class)->importar($this->carpeta, $cliente);

        $zoom = Section::firstWhere('slug', 'zoom');

        $this->assertSame(['alta-usuario'], $zoom->featuredPages()->pluck('slug')->all());
    }

    public function test_importar_dos_veces_no_duplica_nada(): void
    {
        $cliente = Client::factory()->create();
        $importador = app(ImportadorDeCarpeta::class);

        $importador->importar($this->carpeta, $cliente);
        $importador->importar($this->carpeta, $cliente);

        $this->assertSame(1, $cliente->projects()->count());
        $this->assertSame(4, Page::count());
        $this->assertSame(2, Media::count());
    }

    /**
      * Ya no limita el acceso —esto es un taller compartido—, pero el aviso
      * sigue valiendo: un proyecto sin nadie a cargo es un proyecto huérfano.
      */
    public function test_sin_creadores_el_proyecto_queda_con_un_aviso(): void
    {
        $cliente = Client::factory()->create();

        $resultado = app(ImportadorDeCarpeta::class)->importar($this->carpeta, $cliente);

        $this->assertSame(0, $resultado['creadores']);
        $this->assertStringContainsString(
            'no tiene creadores asignados',
            implode("\n", $resultado['avisos'])
        );
    }

    public function test_el_proyecto_importado_queda_asignado_a_los_creadores_indicados(): void
    {
        $this->seed(RolesSeeder::class);
        $cliente = Client::factory()->create();
        $creador = User::factory()->create()->assignRole('creador');

        $resultado = app(ImportadorDeCarpeta::class)
            ->importar($this->carpeta, $cliente, null, [$creador->id]);

        $this->assertSame(1, $resultado['creadores']);
        $this->assertTrue(
            $resultado['proyecto']->creators()->whereKey($creador->getKey())->exists(),
            'El creador indicado debería quedar a cargo del proyecto importado.'
        );
    }

    public function test_el_creador_asignado_ve_el_proyecto_importado_en_su_listado(): void
    {
        $this->seed(RolesSeeder::class);
        $cliente = Client::factory()->create();
        $creador = User::factory()->create()->assignRole('creador');

        $proyecto = app(ImportadorDeCarpeta::class)
            ->importar($this->carpeta, $cliente, null, [$creador->id])['proyecto'];

        \Livewire\Livewire::actingAs($creador)
            ->test(\App\Livewire\Projects\Table::class)
            ->assertSee($proyecto->name);
    }

    public function test_avisa_cuando_ya_existe_otro_proyecto_con_el_mismo_nombre(): void
    {
        $cliente = Client::factory()->create();

        \App\Models\Project::factory()->create([
            'client_id' => $cliente->id,
            'name' => 'Guía de Administración de Telefonía',
            'slug' => 'guia-telefonia',
        ]);

        $avisos = app(ImportadorDeCarpeta::class)->importar($this->carpeta, $cliente)['avisos'];

        $this->assertStringContainsString('guia-telefonia', implode("\n", $avisos));
    }

    public function test_se_puede_importar_sobre_un_proyecto_que_ya_existe(): void
    {
        $cliente = Client::factory()->create();

        $anterior = \App\Models\Project::factory()->create([
            'client_id' => $cliente->id,
            'name' => 'Guía de Administración de Telefonía',
            'slug' => 'guia-telefonia',
        ]);

        $resultado = app(ImportadorDeCarpeta::class)
            ->importar($this->carpeta, $cliente, null, [], 'guia-telefonia');

        $this->assertSame($anterior->id, $resultado['proyecto']->id);
        $this->assertSame(1, $cliente->projects()->count());
    }

    public function test_el_comando_asigna_los_creadores_indicados(): void
    {
        $this->seed(RolesSeeder::class);
        Client::factory()->create(['slug' => 'uacm', 'name' => 'UACM']);
        $creador = User::factory()->create(['email' => 'creador@prueba.test'])->assignRole('creador');

        $this->artisan('contenido:importar', [
            'carpeta' => $this->carpeta,
            '--cliente' => 'uacm',
            '--creadores' => 'creador@prueba.test',
        ])->assertSuccessful();

        $this->assertSame(1, $creador->fresh()->projects()->count());
    }

    public function test_el_comando_falla_si_un_creador_no_existe(): void
    {
        Client::factory()->create(['slug' => 'uacm']);

        $this->artisan('contenido:importar', [
            'carpeta' => $this->carpeta,
            '--cliente' => 'uacm',
            '--creadores' => 'nadie@prueba.test',
        ])->assertFailed();
    }

    public function test_el_comando_de_consola_importa_la_carpeta(): void
    {
        Client::factory()->create(['slug' => 'uacm', 'name' => 'UACM']);

        $this->artisan('contenido:importar', [
            'carpeta' => $this->carpeta,
            '--cliente' => 'uacm',
        ])->assertSuccessful();

        $this->assertDatabaseHas('projects', ['name' => 'Guía de Administración de Telefonía']);
    }

    public function test_el_comando_avisa_si_el_cliente_no_existe(): void
    {
        $this->artisan('contenido:importar', [
            'carpeta' => $this->carpeta,
            '--cliente' => 'no-existe',
        ])->assertFailed();
    }
}
