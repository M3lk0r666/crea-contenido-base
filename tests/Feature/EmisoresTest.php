<?php

namespace Tests\Feature;

use App\Livewire\Settings\Form as ConfiguracionForm;
use App\Models\User;
use App\Services\Ajustes\AjustesDelSistema;
use App\Services\Correo\PaletaDelCorreo;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Las dos empresas que emiten documentos.
 *
 * Netjer Networks México y Rexten México comparten el sistema, y cada una
 * tiene su nombre, su logo y su color. Un interruptor en Configuración dice
 * cuál emite, y al cambiarlo tiene que cambiar **todo**: el portal, el pie
 * de los documentos y la marca de los correos.
 *
 * Lo que de verdad se cuida aquí es que el cambio llegue entero. La
 * identidad se lee desde doce sitios con nombres como «empresa_logo»; esos
 * nombres se conservaron y ahora resuelven contra el emisor activo. Si esa
 * resolución se rompe, el síntoma no sería un error sino algo peor: un
 * documento entregado con el logo de la otra empresa.
 */
class EmisoresTest extends TestCase
{
    use RefreshDatabase;

    private function ajustes(): AjustesDelSistema
    {
        return app(AjustesDelSistema::class);
    }

    private function admin(): User
    {
        $this->seed(RolesSeeder::class);

        return User::factory()->create()->assignRole('admin');
    }

    /** Las dos empresas capturadas, con la 1 emitiendo. */
    private function dosEmpresas(): void
    {
        $ajustes = $this->ajustes();

        $ajustes->guardarEmisor(1, [
            'nombre' => 'Netjer Networks México', 'correo' => 'ti@netjer.mx',
            'logo' => 'logos/netjer.png', 'color' => '#0B57D0', 'pie' => 'Netjer · Uso interno',
        ]);
        $ajustes->guardarEmisor(2, [
            'nombre' => 'Rexten México', 'correo' => 'hola@rexten.mx',
            'logo' => 'logos/rexten.png', 'color' => '#A31F36', 'pie' => '',
        ]);
        $ajustes->guardar(['emisor_activo' => '1']);
    }

    // ───────────────────── el interruptor ─────────────────────

    public function test_el_interruptor_cambia_la_identidad_completa(): void
    {
        $this->dosEmpresas();
        $ajustes = $this->ajustes();

        $this->assertSame('Netjer Networks México', $ajustes->obtener('empresa_nombre'));
        $this->assertSame('logos/netjer.png', $ajustes->obtener('empresa_logo'));
        $this->assertSame('ti@netjer.mx', $ajustes->obtener('empresa_correo'));

        $ajustes->guardar(['emisor_activo' => '2']);

        $this->assertSame('Rexten México', $ajustes->obtener('empresa_nombre'));
        $this->assertSame('logos/rexten.png', $ajustes->obtener('empresa_logo'));
        $this->assertSame('hola@rexten.mx', $ajustes->obtener('empresa_correo'));
    }

    public function test_el_color_de_los_correos_sigue_al_emisor(): void
    {
        $this->dosEmpresas();

        $this->assertSame('#0B57D0', app(PaletaDelCorreo::class)->marca());

        $this->ajustes()->guardar(['emisor_activo' => '2']);

        $this->assertSame('#A31F36', app(PaletaDelCorreo::class)->marca());
    }

    public function test_el_pie_del_documento_sigue_al_emisor(): void
    {
        $this->dosEmpresas();

        $this->assertSame('Netjer · Uso interno', $this->ajustes()->pieDeDocumento());

        $this->ajustes()->guardar(['emisor_activo' => '2']);

        // Rexten no capturó pie: se firma con su nombre, no con el de Netjer.
        $this->assertSame('Rexten México', $this->ajustes()->pieDeDocumento());
    }

    public function test_un_emisor_activo_invalido_cae_al_primero(): void
    {
        $this->dosEmpresas();
        $this->ajustes()->guardar(['emisor_activo' => '7']);

        $this->assertSame(1, $this->ajustes()->emisorActivo());
        $this->assertSame('Netjer Networks México', $this->ajustes()->obtener('empresa_nombre'));
    }

    /**
     * Leer y escribir con el nombre viejo tienen que ir al mismo sitio. Si
     * escribir se saltara la clave en silencio, el dato se perdería sin que
     * nadie se entere.
     */
    public function test_guardar_con_el_nombre_viejo_escribe_en_el_emisor_activo(): void
    {
        $this->dosEmpresas();
        $this->ajustes()->guardar(['emisor_activo' => '2']);

        $this->ajustes()->guardar(['empresa_nombre' => 'Rexten (nuevo)']);

        $this->assertSame('Rexten (nuevo)', $this->ajustes()->emisores()[2]['nombre']);
        $this->assertSame(
            'Netjer Networks México',
            $this->ajustes()->emisores()[1]['nombre'],
            'Escribir en el emisor activo no debe tocar al otro.'
        );
    }

    /**
     * El tercer modo de acceso.
     *
     * Hay vistas que leen los ajustes como arreglo —«$ajustes['empresa_nombre']»—
     * en vez de llamar a obtener(). La traducción al emisor activo tiene que
     * cubrir también ese camino: si no, revienta con «Undefined array key»,
     * que es justo lo que pasó al hacer este cambio.
     */
    public function test_los_nombres_viejos_tambien_se_leen_como_arreglo(): void
    {
        $this->dosEmpresas();

        $todos = $this->ajustes()->todos();

        $this->assertSame('Netjer Networks México', $todos['empresa_nombre']);
        $this->assertSame('logos/netjer.png', $todos['empresa_logo']);
        $this->assertSame('#0B57D0', $todos['empresa_color']);

        $this->ajustes()->guardar(['emisor_activo' => '2']);

        $this->assertSame('Rexten México', $this->ajustes()->todos()['empresa_nombre']);
    }

    /** La portada pública saluda con el nombre de quien emite. */
    public function test_la_portada_saluda_con_la_empresa_que_emite(): void
    {
        $this->dosEmpresas();

        $this->get('/')->assertOk()->assertSee('Netjer Networks México');

        $this->ajustes()->guardar(['emisor_activo' => '2']);

        $this->get('/')->assertOk()->assertSee('Rexten México');
    }

    // ───────────────────── la pantalla ─────────────────────

    public function test_la_pantalla_guarda_las_dos_empresas_y_el_interruptor(): void
    {
        Livewire::actingAs($this->admin())
            ->test(ConfiguracionForm::class)
            ->set('emisores.1.nombre', 'Netjer Networks México')
            ->set('emisores.1.color', '#0B57D0')
            ->set('emisores.2.nombre', 'Rexten México')
            ->set('emisores.2.color', '#A31F36')
            ->set('emisorActivo', 2)
            ->call('guardar')
            ->assertHasNoErrors();

        $ajustes = $this->ajustes();

        $this->assertSame(2, $ajustes->emisorActivo());
        $this->assertSame('Rexten México', $ajustes->obtener('empresa_nombre'));
        $this->assertSame('Netjer Networks México', $ajustes->emisores()[1]['nombre']);
    }

    /** El que no emite puede estar a medias mientras se captura. */
    public function test_la_empresa_que_no_emite_puede_quedarse_sin_nombre(): void
    {
        Livewire::actingAs($this->admin())
            ->test(ConfiguracionForm::class)
            ->set('emisores.1.nombre', 'Netjer Networks México')
            ->set('emisores.2.nombre', '')
            ->set('emisorActivo', 1)
            ->call('guardar')
            ->assertHasNoErrors();

        $this->assertSame('Netjer Networks México', $this->ajustes()->obtener('empresa_nombre'));
    }

    public function test_no_se_puede_poner_a_emitir_una_empresa_sin_nombre(): void
    {
        Livewire::actingAs($this->admin())
            ->test(ConfiguracionForm::class)
            ->set('emisores.1.nombre', 'Netjer Networks México')
            ->set('emisores.2.nombre', '')
            ->set('emisorActivo', 2)
            ->call('guardar')
            ->assertHasErrors('emisores.2.nombre');
    }

    public function test_un_color_mal_escrito_no_se_guarda(): void
    {
        Livewire::actingAs($this->admin())
            ->test(ConfiguracionForm::class)
            ->set('emisores.1.nombre', 'Netjer')
            ->set('emisores.1.color', 'azulito')
            ->call('guardar')
            ->assertHasErrors('emisores.1.color');
    }

    public function test_la_pantalla_muestra_las_dos_empresas(): void
    {
        $this->dosEmpresas();

        $this->actingAs($this->admin())
            ->get(route('admin.settings.index'))
            ->assertOk()
            ->assertSee('Quién emite')
            ->assertSee('Netjer Networks México')
            ->assertSee('Rexten México');
    }
}
