<?php

namespace Tests\Feature;

use App\Livewire\Content\Capturas;
use App\Models\Media;
use App\Models\Page;
use App\Models\Project;
use App\Models\Section;
use App\Models\User;
use App\Rules\ContenidoReal;
use App\Services\Media\AlmacenDeLogos;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Livewire\Livewire;
use Tests\TestCase;
use ZipArchive;

/**
 * Seguridad de las subidas (fase 6.6.6.1, T-34).
 *
 * Que el temporal de Livewire no caiga en una carpeta pública y que un
 * archivo cuyo contenido no corresponde a su extensión no se guarde.
 */
class SeguridadDeSubidasTest extends TestCase
{
    use RefreshDatabase;

    private string $carpeta;

    protected function setUp(): void
    {
        parent::setUp();
        $this->carpeta = sys_get_temp_dir().'/seguridad-subidas-'.uniqid();
        mkdir($this->carpeta);
    }

    protected function tearDown(): void
    {
        foreach (glob($this->carpeta.'/*') ?: [] as $f) {
            @unlink($f);
        }
        @rmdir($this->carpeta);
        parent::tearDown();
    }

    private function archivo(string $nombre, string $contenido): string
    {
        file_put_contents($ruta = $this->carpeta.'/'.$nombre, $contenido);

        return $ruta;
    }

    private function png(int $ancho = 40, int $alto = 30): string
    {
        $imagen = imagecreatetruecolor($ancho, $alto);
        ob_start();
        imagepng($imagen);
        imagedestroy($imagen);

        return (string) ob_get_clean();
    }

    /** Un PDF mínimo pero bien formado (con tabla xref y startxref correctos). */
    private function pdf(): string
    {
        $objetos = ["<< /Type /Catalog /Pages 2 0 R >>", "<< /Type /Pages /Kids [3 0 R] /Count 1 >>", "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 200 200] >>"];
        $pdf = "%PDF-1.4\n";
        $desplazamientos = [];
        foreach ($objetos as $i => $objeto) {
            $desplazamientos[] = strlen($pdf);
            $pdf .= ($i + 1)." 0 obj\n{$objeto}\nendobj\n";
        }
        $xref = strlen($pdf);
        $pdf .= "xref\n0 4\n0000000000 65535 f \n";
        foreach ($desplazamientos as $d) {
            $pdf .= sprintf("%010d 00000 n \n", $d);
        }

        return $pdf."trailer\n<< /Size 4 /Root 1 0 R >>\nstartxref\n{$xref}\n%%EOF\n";
    }

    private function docx(string $nombre, array $entradas): string
    {
        $zip = new ZipArchive;
        $zip->open($ruta = $this->carpeta.'/'.$nombre, ZipArchive::CREATE);
        foreach ($entradas as $entrada => $contenido) {
            $zip->addFromString($entrada, $contenido);
        }
        $zip->close();

        return $ruta;
    }

    public function test_el_temporal_de_livewire_va_a_un_disco_privado(): void
    {
        $this->assertSame('local', config('livewire.temporary_file_upload.disk'));

        $raiz = realpath(config('filesystems.disks.local.root')) ?: config('filesystems.disks.local.root');
        $this->assertStringNotContainsString(realpath(public_path()), $raiz);
        $this->assertStringNotContainsString(realpath(storage_path('app/public')) ?: storage_path('app/public'), $raiz);
        $this->assertNotContains('svg', config('livewire.temporary_file_upload.preview_mimes'));

        // Ningún enlace de public/ apunta a la carpeta privada.
        foreach (config('filesystems.links', []) as $enlace => $destino) {
            $this->assertStringNotContainsString('app/private', $destino);
        }
    }

    public function test_el_filtro_temporal_solo_deja_las_extensiones_que_algun_componente_admite(): void
    {
        $reglas = config('livewire.temporary_file_upload.rules');

        foreach (['p.php', 'p.phtml', 'p.html', 'p.svg', 'p.txt', 'p.exe'] as $nombre) {
            $v = Validator::make(['f' => UploadedFile::fake()->create($nombre, 1)], ['f' => $reglas]);
            $this->assertTrue($v->fails(), "{$nombre} debería rechazarse en el temporal");
        }

        foreach (['p.png', 'p.jpg', 'p.webp', 'p.gif', 'p.pdf', 'p.docx'] as $nombre) {
            $v = Validator::make(['f' => UploadedFile::fake()->create($nombre, 1)], ['f' => $reglas]);
            $this->assertFalse($v->fails(), "{$nombre} debería pasar el filtro temporal");
        }
    }

    public function test_imagenes_reales_pasan_y_las_falsas_o_danadas_no(): void
    {
        $regla = new ContenidoReal(['imagen']);

        $this->assertNull($regla->motivo($this->archivo('ok.png', $this->png()), 'png'));
        $this->assertNotNull($regla->motivo($this->archivo('texto.png', str_repeat('esto no es un png', 10)), 'png'));
        $this->assertNotNull($regla->motivo($this->archivo('html.png', '<html><body>hola</body></html>'), 'png'));
        $this->assertNotNull($regla->motivo($this->archivo('truncada.png', substr($this->png(300, 200), 0, 120)), 'png'));
        $this->assertNotNull($regla->motivo($this->archivo('cambiada.jpg', $this->png()), 'jpg'), 'Un PNG con extensión .jpg no coincide');
        $this->assertNotNull($regla->motivo($this->archivo('ok.pdf', $this->pdf()), 'pdf'), 'Un PDF no es una imagen');
    }

    public function test_pdf_reales_pasan_y_los_falsos_no(): void
    {
        $regla = new ContenidoReal(['pdf']);

        $this->assertNull($regla->motivo($this->archivo('ok.pdf', $this->pdf()), 'pdf'));
        $this->assertNotNull($regla->motivo($this->archivo('falso.pdf', "%PDF-1.4\nesto no es un pdf\n"), 'pdf'));
        $this->assertNotNull($regla->motivo($this->archivo('cortado.pdf', substr($this->pdf(), 0, -40)), 'pdf'));
        $this->assertNotNull($regla->motivo($this->docx('zip.pdf', ['a.txt' => 'hola']), 'pdf'));
    }

    public function test_docx_reales_pasan_y_los_falsos_o_bombas_no(): void
    {
        $regla = new ContenidoReal(['docx']);
        $tipos = '<Types><Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/></Types>';

        $this->assertNull($regla->motivo($this->docx('ok.docx', ['[Content_Types].xml' => $tipos, 'word/document.xml' => '<w:document/>']), 'docx'));
        $this->assertNotNull($regla->motivo($this->archivo('texto.docx', 'no soy un docx'), 'docx'));
        $this->assertNotNull($regla->motivo($this->docx('sin-documento.docx', ['[Content_Types].xml' => $tipos]), 'docx'));
        $this->assertNotNull($regla->motivo($this->docx('excel.docx', [
            '[Content_Types].xml' => '<Types><Override ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/></Types>',
            'word/document.xml' => '<x/>',
        ]), 'docx'));
        // Bomba de compresión pequeña: 30 MB de ceros comprimen a unos 30 KB (proporción > 100).
        $this->assertNotNull($regla->motivo($this->docx('bomba.docx', [
            '[Content_Types].xml' => $tipos, 'word/document.xml' => '<w:document/>', 'word/media/relleno.bin' => str_repeat("\0", 30 * 1024 * 1024),
        ]), 'docx'));
    }

    public function test_capturas_no_guarda_un_texto_con_extension_de_imagen(): void
    {
        Storage::fake('public');
        $this->seed(RolesSeeder::class);
        $usuario = User::factory()->create()->assignRole('admin');
        $proyecto = Project::factory()->create();
        $seccion = Section::factory()->create(['project_id' => $proyecto->id, 'slug' => 'zoom']);
        $pagina = Page::factory()->create(['section_id' => $seccion->id, 'body_md' => '']);

        Livewire::actingAs($usuario)->test(Capturas::class, ['page' => $pagina])
            ->set('archivos', [UploadedFile::fake()->createWithContent('falso.png', str_repeat('esto no es un png', 10))]);

        $this->assertSame(0, Media::count());

        Livewire::actingAs($usuario)->test(Capturas::class, ['page' => $pagina])
            ->set('archivos', [UploadedFile::fake()->image('bueno.png', 120, 80)]);

        $this->assertSame(1, Media::count());
    }

    public function test_los_logos_validan_el_contenido(): void
    {
        $reglas = app(AlmacenDeLogos::class)->reglaDeValidacion();

        $falso = UploadedFile::fake()->createWithContent('logo.png', str_repeat('texto', 50));
        $bueno = UploadedFile::fake()->image('logo.png', 200, 100);

        $this->assertTrue(Validator::make(['logo' => $falso], ['logo' => $reglas])->fails());
        $this->assertFalse(Validator::make(['logo' => $bueno], ['logo' => $reglas])->fails());
    }

    public function test_el_almacen_publico_tiene_su_proteccion_para_apache(): void
    {
        $htaccess = storage_path('app/public/.htaccess');

        $this->assertFileExists($htaccess);
        $contenido = (string) file_get_contents($htaccess);
        $this->assertStringContainsString('Require all denied', $contenido);
        $this->assertStringContainsString('SetHandler none', $contenido);
        $this->assertStringContainsString('nosniff', $contenido);
    }
}
