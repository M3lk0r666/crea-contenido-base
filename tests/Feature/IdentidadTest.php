<?php

namespace Tests\Feature;

use App\Livewire\Clients\Form as ClienteForm;
use App\Livewire\Settings\Form as ConfiguracionForm;
use App\Models\Client;
use App\Models\Page;
use App\Models\Project;
use App\Models\Section;
use App\Models\User;
use App\Services\Ajustes\AjustesDelSistema;
use App\Services\Documento\ArmadorDeDocumento;
use App\Services\Documento\OpcionesDeArmado;
use App\Services\Media\AlmacenDeLogos;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Identidad de la empresa y de cada cliente: los datos de configuración, el
 * logo de cada uno y cómo llegan al documento entregado.
 */
class IdentidadTest extends TestCase
{
    use RefreshDatabase;

    private function usuario(string $rol): User
    {
        $this->seed(RolesSeeder::class);

        return User::factory()->create()->assignRole($rol);
    }

    private function logoDePrueba(string $nombre = 'logo.png'): UploadedFile
    {
        return UploadedFile::fake()->image($nombre, 600, 200);
    }

    public function test_el_admin_captura_los_datos_de_la_empresa(): void
    {
        Livewire::actingAs($this->usuario('admin'))
            ->test(ConfiguracionForm::class)
            ->set('emisores.1.nombre', 'Netjer Networks')
            ->set('emisores.1.correo', 'soporte@netjer.mx')
            ->set('emisores.1.pie', 'Netjer · Uso interno')
            ->call('guardar')
            ->assertHasNoErrors();

        $ajustes = app(AjustesDelSistema::class);

        $this->assertSame('Netjer Networks', $ajustes->obtener('empresa_nombre'));
        $this->assertSame('Netjer · Uso interno', $ajustes->pieDeDocumento());
    }

    public function test_sin_pie_capturado_se_firma_con_el_nombre_de_la_empresa(): void
    {
        $ajustes = app(AjustesDelSistema::class);
        $ajustes->guardar(['empresa_nombre' => 'Netjer', 'pie_documento' => '']);

        $this->assertSame('Netjer', $ajustes->pieDeDocumento());
    }

    public function test_la_configuracion_muestra_empresa_y_la_vista_del_correo(): void
    {
        $this->actingAs($this->usuario('admin'))
            ->get(route('admin.settings.index'))
            ->assertOk()
            ->assertSee('Quién emite')
            ->assertSee('Correo (SMTP)')
            ->assertSee('Destinatarios de alertas');
    }

    public function test_el_creador_no_entra_a_la_configuracion(): void
    {
        $this->actingAs($this->usuario('creador'))
            ->get(route('admin.settings.index'))
            ->assertForbidden();
    }

    public function test_el_logo_de_la_empresa_se_guarda_reducido(): void
    {
        Storage::fake('public');

        Livewire::actingAs($this->usuario('admin'))
            ->test(ConfiguracionForm::class)
            ->set('emisores.1.nombre', 'Netjer')
            ->set('logo1', $this->logoDePrueba())
            ->call('guardar')
            ->assertHasNoErrors();

        $ruta = app(AjustesDelSistema::class)->obtener('empresa_logo');

        $this->assertNotSame('', $ruta);
        Storage::disk('public')->assertExists($ruta);

        // Viaja dentro del documento: se reduce al alto de la barra.
        [, $alto] = getimagesizefromstring(Storage::disk('public')->get($ruta));
        $this->assertLessThanOrEqual(96, $alto);
    }

    public function test_el_logo_de_la_empresa_se_puede_quitar(): void
    {
        Storage::fake('public');

        $componente = Livewire::actingAs($this->usuario('admin'))
            ->test(ConfiguracionForm::class)
            ->set('emisores.1.nombre', 'Netjer')
            ->set('logo1', $this->logoDePrueba())
            ->call('guardar');

        $ruta = app(AjustesDelSistema::class)->obtener('empresa_logo');

        $componente->call('quitarLogo', 1);

        Storage::disk('public')->assertMissing($ruta);
        $this->assertSame('', app(AjustesDelSistema::class)->obtener('empresa_logo'));
    }

    public function test_un_archivo_que_no_es_imagen_no_se_acepta_como_logo(): void
    {
        Storage::fake('public');

        // Se rechaza al elegirlo: la vista dibuja una miniatura y un PDF
        // tumbaría la pantalla si llegara a cargarse.
        Livewire::actingAs($this->usuario('admin'))
            ->test(ConfiguracionForm::class)
            ->set('emisores.1.nombre', 'Netjer')
            ->set('logo1', UploadedFile::fake()->create('contrato.pdf', 50, 'application/pdf'))
            ->assertHasErrors('logo1')
            ->assertSet('logo', null);
    }

    public function test_al_dar_de_alta_un_cliente_se_puede_subir_su_logo(): void
    {
        Storage::fake('public');

        Livewire::actingAs($this->usuario('admin'))
            ->test(ClienteForm::class)
            ->call('crear')
            ->set('name', 'Universidad Autónoma de la Ciudad de México')
            ->set('logo', $this->logoDePrueba('uacm.png'))
            ->call('guardar')
            ->assertHasNoErrors();

        $cliente = Client::firstWhere('name', 'Universidad Autónoma de la Ciudad de México');

        $this->assertNotNull($cliente->logo_path);
        Storage::disk('public')->assertExists($cliente->logo_path);
    }

    public function test_al_cambiar_el_logo_de_un_cliente_no_queda_el_anterior(): void
    {
        Storage::fake('public');

        $cliente = Client::factory()->create();

        $componente = Livewire::actingAs($this->usuario('admin'))
            ->test(ClienteForm::class)
            ->call('editar', $cliente->id)
            ->set('logo', $this->logoDePrueba('viejo.png'))
            ->call('guardar');

        $anterior = $cliente->refresh()->logo_path;

        $componente->call('editar', $cliente->id)
            ->set('logo', $this->logoDePrueba('nuevo.png'))
            ->call('guardar');

        $nuevo = $cliente->refresh()->logo_path;

        $this->assertNotSame($anterior, $nuevo);
        Storage::disk('public')->assertMissing($anterior);
        Storage::disk('public')->assertExists($nuevo);
    }

    public function test_los_dos_logos_llegan_al_documento(): void
    {
        Storage::fake('public');

        $logos = app(AlmacenDeLogos::class);

        app(AjustesDelSistema::class)->guardar([
            'empresa_nombre' => 'Netjer',
            'empresa_logo' => $logos->guardar($this->logoDePrueba('netjer.png'), 'empresa'),
        ]);

        $cliente = Client::factory()->create([
            'logo_path' => $logos->guardar($this->logoDePrueba('uacm.png'), 'cliente-uacm'),
        ]);

        $proyecto = Project::factory()->create(['client_id' => $cliente->id]);
        $seccion = Section::factory()->create(['project_id' => $proyecto->id]);
        Page::factory()->create(['section_id' => $seccion->id]);

        // En el portal basta la dirección del archivo.
        $enPantalla = app(ArmadorDeDocumento::class)->armar($proyecto, OpcionesDeArmado::paraVistaPrevia());

        $this->assertStringContainsString('logos/empresa-', (string) $enPantalla->logoIzquierdo);
        $this->assertStringContainsString('logos/cliente-uacm-', (string) $enPantalla->logoDerecho);

        // Al entregar, el logo tiene que viajar dentro del archivo.
        $entregado = app(ArmadorDeDocumento::class)->armar($proyecto, new OpcionesDeArmado(imagenes: 'incrustada'));

        $this->assertStringStartsWith('data:image/png;base64,', (string) $entregado->logoIzquierdo);
        $this->assertStringStartsWith('data:image/png;base64,', (string) $entregado->logoDerecho);
        $this->assertSame('Netjer', $entregado->datos()['pie']);
    }

    public function test_sin_logos_el_documento_se_arma_igual(): void
    {
        $proyecto = Project::factory()->create();
        $seccion = Section::factory()->create(['project_id' => $proyecto->id]);
        Page::factory()->create(['section_id' => $seccion->id]);

        $documento = app(ArmadorDeDocumento::class)->armar($proyecto, OpcionesDeArmado::paraVistaPrevia());

        $this->assertNull($documento->logoIzquierdo);
        $this->assertNull($documento->logoDerecho);

        $this->actingAs($this->usuario('admin'))
            ->get(route('admin.projects.preview', $proyecto->id))
            ->assertOk()
            ->assertDontSee('class="logo-izquierdo"', false);
    }

    public function test_la_vista_previa_muestra_los_logos_de_la_empresa_y_del_cliente(): void
    {
        Storage::fake('public');

        $logos = app(AlmacenDeLogos::class);

        app(AjustesDelSistema::class)->guardar([
            'empresa_logo' => $logos->guardar($this->logoDePrueba('netjer.png'), 'empresa'),
        ]);

        $cliente = Client::factory()->create([
            'logo_path' => $logos->guardar($this->logoDePrueba('uacm.png'), 'cliente-uacm'),
        ]);

        $proyecto = Project::factory()->create(['client_id' => $cliente->id]);
        $seccion = Section::factory()->create(['project_id' => $proyecto->id]);
        Page::factory()->create(['section_id' => $seccion->id]);

        $this->actingAs($this->usuario('admin'))
            ->get(route('admin.projects.preview', $proyecto->id))
            ->assertOk()
            ->assertSee('class="logo-izquierdo"', false)
            ->assertSee('class="logo-derecho"', false);
    }
}
