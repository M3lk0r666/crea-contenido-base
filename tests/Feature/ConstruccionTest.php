<?php

namespace Tests\Feature;

use App\Enums\BuildStatus;
use App\Enums\OutputMode;
use App\Jobs\ConstruirDocumento;
use App\Livewire\Builds\Launcher;
use App\Models\Build;
use App\Models\Media;
use App\Models\Page;
use App\Models\Project;
use App\Models\Section;
use App\Models\User;
use App\Services\Build\ConstructorDeDocumento;
use App\Services\Build\OpcionesDeConstruccion;
use App\Services\Build\RevisorDelDocumento;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use RuntimeException;
use Tests\TestCase;
use ZipArchive;
use Spatie\Permission\Models\Role;
use App\Support\PermisosDelSistema;

/**
 * Fase 5: el archivo que se le entrega al cliente.
 *
 * Lo que se comprueba aquí no es que "construya", sino que lo construido se
 * pueda abrir con doble clic en otra computadora, sin red y sin instalar nada.
 */
class ConstruccionTest extends TestCase
{
    use RefreshDatabase;

    /** PNG de 1x1, suficiente para que GD lo reconozca. */
    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==';

    private function usuario(string $rol): User
    {
        $this->seed(RolesSeeder::class);

        return User::factory()->create()->assignRole($rol);
    }

    private function constructor(): ConstructorDeDocumento
    {
        return app(ConstructorDeDocumento::class);
    }

    /** Proyecto con una página publicada, una imagen y un PDF adjunto. */
    private function proyectoCompleto(): Project
    {
        Storage::fake('public');
        Storage::fake('builds');

        $proyecto = Project::factory()->create(['name' => 'Telefonía Zoom', 'output_filename' => 'guia.html']);
        $seccion = Section::factory()->create(['project_id' => $proyecto->id, 'slug' => 'zoom']);

        Storage::disk('public')->put('proyectos/captura.png', base64_decode(self::PNG));
        Storage::disk('public')->put('proyectos/guia.pdf', '%PDF-1.4 contenido de prueba');

        Media::factory()->create([
            'project_id' => $proyecto->id,
            'path' => 'imagenes/captura.png',
            'disk_path' => 'proyectos/captura.png',
            'mime' => 'image/png',
            'kind' => Media::IMAGEN,
        ]);

        Media::factory()->create([
            'project_id' => $proyecto->id,
            'path' => 'documentos/guia.pdf',
            'disk_path' => 'proyectos/guia.pdf',
            'mime' => 'application/pdf',
            'kind' => Media::DOCUMENTO,
        ]);

        Page::factory()->create([
            'section_id' => $seccion->id,
            'title' => 'Dar de alta un usuario',
            'slug' => 'alta-usuario',
            'body_md' => "## Pasos\n![Captura](imagenes/captura.png)\n1. Abrir el portal.\n\n"
                ."[Descargar la guía rápida](documentos/guia.pdf)\n",
        ]);

        return $proyecto;
    }

    private function contenido(Build $build): string
    {
        return Storage::disk('builds')->get($build->disk_path);
    }

    /**
     * El HTML de las páginas viaja dentro del JSON del documento, así que para
     * revisarlo hay que sacarlo de ahí: en el archivo las comillas van escapadas.
     */
    private function paginasDe(string $html): string
    {
        preg_match('#<script type="application/json" id="datos-documento">(.*?)</script>#s', $html, $partes);

        $this->assertNotEmpty($partes, 'El documento no trae sus datos.');

        $datos = json_decode($partes[1], true, 512, JSON_THROW_ON_ERROR);

        $todo = '';

        foreach ($datos['secciones'] as $seccion) {
            foreach ($seccion['paginas'] as $pagina) {
                $todo .= $pagina['html'];
            }
        }

        return $todo;
    }

    /** @return array<string, mixed> */
    private function datosDe(string $html): array
    {
        preg_match('#<script type="application/json" id="datos-documento">(.*?)</script>#s', $html, $partes);

        return json_decode($partes[1], true, 512, JSON_THROW_ON_ERROR);
    }

    public function test_el_archivo_unico_se_abre_sin_red(): void
    {
        $build = $this->constructor()->construir(
            $this->proyectoCompleto(),
            new OpcionesDeConstruccion(modo: OutputMode::SelfContained)
        );

        $html = $this->contenido($build);

        $this->assertSame('guia.html', $build->filename);
        $this->assertStringContainsString('<!DOCTYPE html>', $html);

        // Nada que descargar: ni hojas de estilo, ni scripts, ni imágenes externas.
        $this->assertStringNotContainsString('<link ', $html);
        $this->assertStringNotContainsString('<script src=', $html);
        $this->assertStringNotContainsString('src="/storage', $html);
        $this->assertStringNotContainsString('http://', $html);
    }

    public function test_la_imagen_y_el_pdf_viajan_dentro_del_archivo(): void
    {
        $build = $this->constructor()->construir(
            $this->proyectoCompleto(),
            new OpcionesDeConstruccion(modo: OutputMode::SelfContained)
        );

        $paginas = $this->paginasDe($this->contenido($build));

        $this->assertStringContainsString('src="data:image/png;base64,', $paginas);
        $this->assertStringContainsString('href="data:application/pdf;base64,', $paginas);
        $this->assertStringContainsString('download="guia.pdf"', $paginas);
    }

    public function test_el_modo_carpeta_entrega_un_zip_que_se_descomprime(): void
    {
        $build = $this->constructor()->construir(
            $this->proyectoCompleto(),
            new OpcionesDeConstruccion(modo: OutputMode::Folder)
        );

        $this->assertSame('guia.zip', $build->filename);

        $temporal = tempnam(sys_get_temp_dir(), 'zip');
        file_put_contents($temporal, $this->contenido($build));

        $zip = new ZipArchive;
        $this->assertTrue($zip->open($temporal) === true);

        $dentro = [];

        for ($i = 0; $i < $zip->numFiles; $i++) {
            $dentro[] = $zip->getNameIndex($i);
        }

        $html = $zip->getFromName('index.html');
        $zip->close();
        @unlink($temporal);

        $this->assertContains('index.html', $dentro);
        $this->assertContains('imagenes/captura.png', $dentro);
        $this->assertContains('documentos/guia.pdf', $dentro);
        $this->assertContains('LEEME.txt', $dentro);

        // El HTML apunta a los archivos de al lado, no a direcciones del servidor.
        $paginas = $this->paginasDe($html);

        $this->assertStringContainsString('src="imagenes/captura.png"', $paginas);
        $this->assertStringContainsString('href="documentos/guia.pdf"', $paginas);
    }

    public function test_los_borradores_nunca_se_entregan(): void
    {
        $proyecto = $this->proyectoCompleto();

        Page::factory()->borrador()->create([
            'section_id' => $proyecto->sections()->first()->id,
            'title' => 'Página a medias',
            'slug' => 'a-medias',
        ]);

        $build = $this->constructor()->construir(
            $proyecto,
            new OpcionesDeConstruccion(modo: OutputMode::SelfContained)
        );

        $this->assertStringNotContainsString('Página a medias', $this->contenido($build));
        $this->assertStringNotContainsString('a-medias', $this->contenido($build));
        $this->assertSame(1, $build->pages_count);
    }

    public function test_el_documento_entregado_no_lleva_el_aviso_de_vista_previa(): void
    {
        $build = $this->constructor()->construir(
            $this->proyectoCompleto(),
            new OpcionesDeConstruccion(modo: OutputMode::SelfContained)
        );

        $html = $this->contenido($build);

        // La clase existe en el CSS; lo que no debe existir es el bloque.
        $this->assertStringNotContainsString('<div class="aviso-previa">', $html);
        $this->assertFalse($this->datosDe($html)['vista_previa']);
    }

    public function test_sin_paginas_publicadas_no_se_construye(): void
    {
        Storage::fake('builds');

        $proyecto = Project::factory()->create();
        $seccion = Section::factory()->create(['project_id' => $proyecto->id]);
        Page::factory()->borrador()->create(['section_id' => $seccion->id]);

        $this->expectException(RuntimeException::class);

        $this->constructor()->construir($proyecto, new OpcionesDeConstruccion(modo: OutputMode::SelfContained));
    }

    public function test_la_revision_separa_lo_que_impide_de_lo_que_solo_conviene_saber(): void
    {
        $proyecto = $this->proyectoCompleto();

        Page::factory()->borrador()->create(['section_id' => $proyecto->sections()->first()->id]);

        Page::factory()->create([
            'section_id' => $proyecto->sections()->first()->id,
            'slug' => 'con-hueco',
            'body_md' => "![Falta](imagenes/no-existe.png)\n\nVer [nada](#zoom/inexistente).\n",
        ]);

        $revision = app(RevisorDelDocumento::class)->revisar($proyecto);

        $this->assertTrue($revision->sePuedeConstruir());
        $this->assertTrue($revision->tieneAdvertencias());

        $texto = implode("\n", $revision->advertencias);

        $this->assertStringContainsString('no-existe.png', $texto);
        $this->assertStringContainsString('borrador', $texto);
        $this->assertSame(2, $revision->resumen['paginas']);
    }

    public function test_un_enlace_roto_se_avisa_una_vez_aunque_esten_en_varias_paginas(): void
    {
        $proyecto = $this->proyectoCompleto();
        $seccion = $proyecto->sections()->first();

        foreach (['Alta de usuario', 'Alta de área común', 'Ajustar extensión'] as $i => $titulo) {
            Page::factory()->create([
                'section_id' => $seccion->id,
                'title' => $titulo,
                'slug' => 'rota-'.$i,
                'body_md' => "Ver [licencias](#zoom/licencias).\n",
            ]);
        }

        $avisos = app(RevisorDelDocumento::class)->revisar($proyecto)->advertencias;

        // Lo que hay que arreglar es el destino, y es uno solo.
        $delEnlace = array_values(array_filter(
            $avisos,
            fn (string $aviso) => str_contains($aviso, '#zoom/licencias')
        ));

        $this->assertCount(1, $delEnlace);
        $this->assertStringContainsString('lo usan 3 páginas', $delEnlace[0]);
        $this->assertStringContainsString('Alta de usuario', $delEnlace[0]);
    }

    public function test_la_construccion_queda_registrada_con_sus_avisos(): void
    {
        $proyecto = $this->proyectoCompleto();
        $admin = $this->usuario('admin');

        Page::factory()->create([
            'section_id' => $proyecto->sections()->first()->id,
            'slug' => 'con-hueco',
            'body_md' => "![Falta](imagenes/no-existe.png)\n",
        ]);

        $build = $this->constructor()->construir(
            $proyecto,
            new OpcionesDeConstruccion(modo: OutputMode::SelfContained),
            $admin
        );

        $this->assertTrue($build->estaLista());
        $this->assertSame($admin->id, $build->user_id);
        $this->assertGreaterThan(0, $build->size);
        $this->assertNotEmpty($build->avisos());
    }

    public function test_al_borrar_el_registro_se_borra_el_archivo(): void
    {
        $build = $this->constructor()->construir(
            $this->proyectoCompleto(),
            new OpcionesDeConstruccion(modo: OutputMode::SelfContained)
        );

        $ruta = $build->disk_path;
        $build->delete();

        Storage::disk('builds')->assertMissing($ruta);
    }

    public function test_solo_se_descarga_con_el_permiso(): void
    {
        $proyecto = $this->proyectoCompleto();
        $creador = $this->usuario('creador');

        $build = $this->constructor()->construir(
            $proyecto,
            new OpcionesDeConstruccion(modo: OutputMode::SelfContained)
        );

        // Sin el permiso de descargar no pasa, tenga el proyecto o no.
        Role::findByName('creador', 'web')->syncPermissions(['proyectos.ver']);

        $this->actingAs($creador->fresh())
            ->get(route('admin.builds.download', $build->id))
            ->assertForbidden();

        Role::findByName('creador', 'web')->syncPermissions(PermisosDelSistema::todos());

        $this->actingAs($creador->fresh())
            ->get(route('admin.builds.download', $build->id))
            ->assertOk()
            ->assertDownload('guia.html');
    }

    public function test_una_construccion_sin_archivo_no_se_descarga(): void
    {
        $build = $this->constructor()->construir(
            $this->proyectoCompleto(),
            new OpcionesDeConstruccion(modo: OutputMode::SelfContained)
        );

        Storage::disk('builds')->delete($build->disk_path);

        $this->actingAs($this->usuario('admin'))
            ->get(route('admin.builds.download', $build->id))
            ->assertNotFound();
    }

    public function test_el_boton_construir_genera_el_archivo_desde_el_portal(): void
    {
        $proyecto = $this->proyectoCompleto();

        Livewire::actingAs($this->usuario('admin'))
            ->test(Launcher::class, ['project' => $proyecto])
            ->dispatch('construccion-abrir')
            ->assertSet('abierto', true)
            ->call('construir');

        $this->assertDatabaseCount('builds', 1);
        $this->assertTrue(Build::first()->estaLista());
    }

    /*
     * La cola. En las pruebas el conector es «sync», así que el trabajo corre
     * dentro del propio dispatch: lo que se comprueba aquí es que la fila que
     * se registra al encolar sea la misma que acaba teniendo el archivo, y que
     * un tropiezo deje el motivo escrito donde se puede leer desde el portal.
     */

    public function test_construir_manda_el_trabajo_a_la_cola_y_deja_la_fila_esperando(): void
    {
        Queue::fake();

        $proyecto = $this->proyectoCompleto();

        Livewire::actingAs($this->usuario('admin'))
            ->test(Launcher::class, ['project' => $proyecto])
            ->dispatch('construccion-abrir')
            ->call('construir');

        $construccion = Build::firstOrFail();

        $this->assertSame(BuildStatus::EnCola, $construccion->status);
        $this->assertSame('guia.html', $construccion->filename, 'El nombre se sabe antes de construir.');

        Queue::assertPushed(
            ConstruirDocumento::class,
            fn (ConstruirDocumento $trabajo) => $trabajo->construccion->is($construccion)
        );
    }

    public function test_el_trabajo_llena_la_misma_fila_y_no_crea_otra(): void
    {
        $proyecto = $this->proyectoCompleto();

        $construccion = $this->constructor()->encolar(
            $proyecto,
            new OpcionesDeConstruccion(modo: OutputMode::SelfContained),
            $this->usuario('admin'),
        );

        $this->assertSame(1, Build::count(), 'La fila de la cola y la del resultado son la misma.');
        $this->assertTrue($construccion->fresh()->estaLista());
        $this->assertGreaterThan(0, $construccion->fresh()->pages_count);
    }

    public function test_si_la_construccion_truena_la_fila_guarda_el_motivo(): void
    {
        Storage::fake('builds');

        // Sin páginas publicadas no hay nada que entregar: la revisión lo impide.
        $proyecto = Project::factory()->create();
        $quien = $this->usuario('admin');

        try {
            $this->constructor()->encolar(
                $proyecto,
                new OpcionesDeConstruccion(modo: OutputMode::SelfContained),
                $quien,
            );
        } catch (RuntimeException) {
            // «sync» relanza lo que falló, pero solo después de marcar la fila.
        }

        $fila = Build::firstOrFail();

        $this->assertSame(BuildStatus::Fallida, $fila->status);
        $this->assertNotEmpty($fila->error, 'El motivo se guarda para poder leerlo desde el portal.');
    }

    /** Lo que decide es el permiso, no tener el proyecto asignado. */
    public function test_un_rol_sin_el_permiso_de_construir_no_construye(): void
    {
        $proyecto = $this->proyectoCompleto();
        $usuario = $this->usuario('creador');
        Role::findByName('creador', 'web')->syncPermissions(['proyectos.ver', 'contenido.ver']);

        Livewire::actingAs($usuario->fresh())
            ->test(Launcher::class, ['project' => $proyecto])
            ->dispatch('construccion-abrir')
            ->assertForbidden();
    }

    public function test_el_historial_le_muestra_al_creador_todas_las_construcciones(): void
    {
        $this->proyectoCompleto();

        $creador = $this->usuario('creador');

        $suyo = Project::factory()->create(['name' => 'Proyecto propio']);
        $suyo->creators()->attach($creador);

        Build::factory()->create(['project_id' => $suyo->id, 'filename' => 'propio.html']);
        Build::factory()->create(['filename' => 'de-otra-persona.html']);

        Livewire::actingAs($creador)
            ->test(\App\Livewire\Builds\Table::class)
            ->assertSee('propio.html')
            ->assertSee('de-otra-persona.html');
    }

    public function test_la_tabla_filtra_por_formato_y_por_avisos_y_cuenta_cada_pestana(): void
    {
        $admin = $this->usuario('admin');
        $autor = User::factory()->create(['name' => 'Ana Redactora']);

        Build::factory()->create(['filename' => 'guia.pdf', 'output_mode' => OutputMode::Pdf, 'user_id' => $autor->id]);
        Build::factory()->create(['filename' => 'guia.zip', 'output_mode' => OutputMode::Folder, 'warnings' => ['Falta una imagen']]);
        Build::factory()->create(['filename' => 'guia.html', 'output_mode' => OutputMode::SelfContained]);

        $tabla = Livewire::actingAs($admin)->test(\App\Livewire\Builds\Table::class);

        $this->assertSame(['' => 3, 'pdf' => 1, 'zip' => 1, 'html' => 1, 'avisos' => 1], $tabla->instance()->conteoPorPestana());

        // Antes salía «Usuario dado de baja» en todas las filas: faltaba user_id en el SELECT.
        $tabla->assertSee('Ana Redactora');

        $tabla->call('verPestana', 'pdf')
            ->assertSee('guia.pdf')->assertDontSee('guia.zip')->assertDontSee('guia.html');

        $tabla->call('verPestana', 'avisos')
            ->assertSee('guia.zip')->assertSee('1 aviso')->assertDontSee('guia.pdf');

        $tabla->call('verPestana', '')
            ->assertSee('guia.pdf')->assertSee('guia.zip')->assertSee('guia.html');
    }

    /** Taller compartido: el resumen cuenta todas las construcciones. */
    public function test_el_resumen_de_construcciones_las_cuenta_todas(): void
    {
        $creador = $this->usuario('creador');
        $suyo = Project::factory()->create();
        $suyo->creators()->attach($creador);

        Build::factory()->create(['project_id' => $suyo->id, 'size' => 3 * 1048576]);
        Build::factory()->create(['size' => 9 * 1048576]);

        Livewire::actingAs($creador)
            ->test(\App\Livewire\Builds\Resumen::class)
            ->assertViewHas('total', 2)
            ->assertViewHas('bytes', 12 * 1048576)
            ->assertViewHas('proyectos', 2);
    }
}
