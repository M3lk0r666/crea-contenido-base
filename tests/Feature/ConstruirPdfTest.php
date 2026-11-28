<?php

namespace Tests\Feature;

use App\Enums\OutputMode;
use App\Models\Category;
use App\Models\Media;
use App\Models\Page;
use App\Models\Project;
use App\Models\Section;
use App\Models\User;
use App\Services\Build\ConstructorDeDocumento;
use App\Services\Build\OpcionesDeConstruccion;
use App\Services\Documento\ArmadorDeDocumento;
use App\Services\Documento\OpcionesDeArmado;
use App\Services\Pdf\GeneradorDePdf;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * La versión para imprimir.
 *
 * Casi todo se comprueba sobre el HTML que se le entrega a Dompdf: ahí se ve
 * el orden, el índice y los enlaces. Del PDF mismo solo se comprueba que
 * salga y que sea un PDF; abrirlo y medirlo es trabajo del ojo, no del test.
 */
class ConstruirPdfTest extends TestCase
{
    use RefreshDatabase;

    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==';

    private function usuario(string $rol): User
    {
        $this->seed(RolesSeeder::class);

        return User::factory()->create()->assignRole($rol);
    }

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

        $zoom = Section::factory()->create([
            'project_id' => $proyecto->id,
            'name' => 'Zoom Phone',
            'slug' => 'zoom',
            'description' => 'Altas y cambios.',
            'position' => 1,
        ]);

        $usuarios = Category::factory()->create([
            'section_id' => $zoom->id,
            'name' => 'Usuarios',
            'position' => 1,
        ]);

        Storage::disk('public')->put('proyectos/captura.png', base64_decode(self::PNG));

        Media::factory()->create([
            'project_id' => $proyecto->id,
            'path' => 'imagenes/captura.png',
            'disk_path' => 'proyectos/captura.png',
            'mime' => 'image/png',
        ]);

        Media::factory()->create([
            'project_id' => $proyecto->id,
            'path' => 'documentos/tarifas.pdf',
            'disk_path' => 'proyectos/captura.png',
            'kind' => Media::DOCUMENTO,
            'mime' => 'application/pdf',
            'original_name' => 'tarifas.pdf',
        ]);

        Page::factory()->create([
            'section_id' => $zoom->id,
            'category_id' => $usuarios->id,
            'title' => 'Dar de alta un usuario',
            'slug' => 'alta-usuario',
            'summary' => 'Registrar a una persona.',
            'portal_path' => 'Administración de telefonía > Usuarios',
            'body_md' => "## Pasos\n![Captura](imagenes/captura.png)\n1. Abrir el portal.\n\n"
                ."Consulta las [tarifas](documentos/tarifas.pdf).\n",
            'position' => 1,
        ]);

        // Un borrador, que no debe salir en el PDF del cliente.
        Page::factory()->borrador()->create([
            'section_id' => $zoom->id,
            'title' => 'Alta de área común',
            'slug' => 'area-comun',
            'position' => 2,
        ]);

        return $proyecto->fresh();
    }

    private function armar(Project $proyecto): \App\Services\Documento\DocumentoArmado
    {
        return app(ArmadorDeDocumento::class)->armar($proyecto, new OpcionesDeArmado(
            incluirBorradores: false,
            imagenes: 'incrustada',
        ));
    }

    public function test_el_html_del_pdf_lleva_portada_indice_y_las_paginas_en_orden(): void
    {
        $proyecto = $this->proyectoCompleto();

        $html = app(GeneradorDePdf::class)->html($this->armar($proyecto));

        // Portada
        $this->assertStringContainsString('<h1>Telefonía Zoom</h1>', $html);
        $this->assertStringContainsString('<p class="subtitulo">Guía de operación</p>', $html);
        $this->assertStringContainsString('<b>Versión</b> 1.2', $html);

        // Índice con enlace interno a la página
        $this->assertStringContainsString('<h2>Contenido</h2>', $html);
        $this->assertStringContainsString('href="#zoom-alta-usuario"', $html);
        $this->assertStringContainsString('id="zoom-alta-usuario"', $html);

        // Y el orden: el índice antes que el contenido
        $this->assertLessThan(
            strpos($html, 'id="zoom-alta-usuario"'),
            strpos($html, 'href="#zoom-alta-usuario"')
        );

        // El pie del proyecto se repite en cada hoja
        $this->assertStringContainsString('<div id="pie">Netjer · Uso interno</div>', $html);
    }

    public function test_el_borrador_se_queda_fuera(): void
    {
        $proyecto = $this->proyectoCompleto();

        $html = app(GeneradorDePdf::class)->html($this->armar($proyecto));

        $this->assertStringNotContainsString('Alta de área común', $html);
    }

    public function test_los_colores_del_estilo_entran_ya_resueltos(): void
    {
        $proyecto = $this->proyectoCompleto();

        $html = app(GeneradorDePdf::class)->html($this->armar($proyecto));

        // Dompdf no entiende var(), así que no debe quedar ninguna.
        $estilos = substr($html, strpos($html, '<style>'), strpos($html, '</style>') - strpos($html, '<style>'));

        $paleta = app(\App\Services\Estilo\CatalogoDeEstilos::class)
            ->resolver($proyecto->estiloEfectivo())
            ->paleta();

        $this->assertStringContainsString($paleta['primario'], $estilos);
        $this->assertStringContainsString($paleta['secundario'], $estilos);
        $this->assertStringContainsString($paleta['acento'], $estilos);
        $this->assertStringNotContainsString('var(--', $estilos);
    }

    public function test_el_adjunto_pierde_el_enlace_pero_no_el_nombre(): void
    {
        $proyecto = $this->proyectoCompleto();

        $html = app(GeneradorDePdf::class)->html($this->armar($proyecto));

        // En papel no se descarga nada, y un data: URI de varios megas
        // metido en el href solo infla el archivo.
        $this->assertStringContainsString('>tarifas</a>', $html);
        $this->assertStringNotContainsString('download="tarifas.pdf"', $html);
        $this->assertDoesNotMatchRegularExpression(
            '~<a[^>]*class="[^"]*adjunto[^"]*"[^>]*href=~i',
            $html
        );
    }

    public function test_se_construye_desde_el_portal_y_sale_un_pdf(): void
    {
        $proyecto = $this->proyectoCompleto();
        $admin = $this->usuario('admin');

        $build = app(ConstructorDeDocumento::class)->construir(
            $proyecto,
            new OpcionesDeConstruccion(modo: OutputMode::Pdf),
            $admin
        );

        $this->assertTrue($build->estaLista());
        $this->assertSame(OutputMode::Pdf, $build->output_mode);
        $this->assertStringEndsWith('.pdf', $build->filename);
        $this->assertGreaterThan(1000, $build->size);

        $bytes = Storage::disk('builds')->get($build->disk_path);

        $this->assertStringStartsWith('%PDF-', $bytes);

        $this->assertStringContainsString(
            'no lleva menú ni buscador',
            implode("\n", $build->avisos())
        );

        $this->assertStringContainsString(
            'adjuntos no van dentro del PDF',
            implode("\n", $build->avisos())
        );
    }

    public function test_el_pdf_no_es_la_forma_habitual_de_entrega_de_un_proyecto(): void
    {
        $habituales = array_column(OutputMode::options(OutputMode::habituales()), 'id');

        $this->assertSame(['autocontenido', 'carpeta'], $habituales);
    }
}
