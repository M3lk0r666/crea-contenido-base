<?php

namespace Tests\Feature;

use App\Livewire\Clients\Table;
use App\Livewire\IdentidadDeCuenta;
use App\Models\Client;
use App\Models\User;
use App\Services\Media\AlmacenDeLogos;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Fase 7.0: cierre visual de Editorial Sand. Lo que se puede comprobar en el
 * servidor de T-11 (puente oscuro retirado), T-14 (lámina de logotipos), T-45
 * (tooltips), T-59 (vistas sin uso retiradas), T-63 (identidad del marco),
 * T-64 (confirmar «Quitar foto») y el aviso de Jetstream con Editorial Sand.
 * Lo visual se comprueba además en el navegador (herramientas de la fase).
 */
class CierreVisualTest extends TestCase
{
    use RefreshDatabase;

    private function admin(string $nombre = 'Ana Admin'): User
    {
        $this->seed(RolesSeeder::class);

        return User::factory()->create(['name' => $nombre])->assignRole('admin');
    }

    public function test_el_puente_oscuro_se_retiro_y_quedan_solo_sus_reglas_vigentes(): void
    {
        $this->assertFileDoesNotExist(resource_path('css/oscuro-puente.css'));
        $css = file_get_contents(resource_path('css/app.css'));
        $this->assertStringNotContainsString('oscuro-puente.css";', $css);
        $this->assertStringContainsString('.dark { color-scheme: dark; }', $css);
        $this->assertStringContainsString('.dark .documento { color-scheme: light; background-color: #fff; }', $css);
        // El azul marino del puente no vuelve
        $this->assertStringNotContainsString('rgb(15 23 42)', $css);
    }

    public function test_t63_la_identidad_del_marco_se_redibuja_con_el_aviso_de_jetstream(): void
    {
        $usuario = $this->admin('Nombre Viejo');
        $this->actingAs($usuario);

        $html = $this->get('/admin')->assertOk()->getContent();
        $this->assertSame(3, substr_count($html, 'data-identidad-cuenta='));
        $this->assertStringContainsString('Nombre Viejo', $html);

        foreach (['lateral', 'boton', 'menu', 'perfil'] as $lugar) {
            $componente = Livewire::test(IdentidadDeCuenta::class, ['lugar' => $lugar])->assertSee('Nombre Viejo');
            $usuario->forceFill(['name' => 'Nombre Nuevo'])->save();
            $componente->dispatch('refresh-navigation-menu')->assertSee('Nombre Nuevo')->assertDontSee('Nombre Viejo');
            $usuario->forceFill(['name' => 'Nombre Viejo'])->save();
        }
    }

    public function test_t63_el_boton_de_la_cuenta_conserva_su_nombre_accesible(): void
    {
        $this->actingAs($this->admin('Lucía Prueba'));
        $html = $this->get('/admin')->getContent();
        $this->assertMatchesRegularExpression('#<span class="sr-only">Tu cuenta: <span data-cuenta-nombre>Lucía Prueba</span></span>#', $html);
    }

    public function test_t64_quitar_foto_pide_confirmacion_y_usa_la_accion_de_jetstream(): void
    {
        Storage::fake('public');
        $usuario = $this->admin();
        $usuario->forceFill(['profile_photo_path' => 'profile-photos/ficticia.png'])->save();
        Storage::disk('public')->put('profile-photos/ficticia.png', 'x');
        $this->actingAs($usuario);

        $html = $this->get('/user/profile')->assertOk()->getContent();
        $this->assertStringContainsString('data-quitar-foto', $html);
        $this->assertStringContainsString('$wireui.confirmDialog', $html);
        $this->assertStringContainsString("method: 'deleteProfilePhoto'", $html);
        // Ya no hay un clic que borre sin preguntar
        $this->assertStringNotContainsString('wire:click="deleteProfilePhoto"', $html);
    }

    public function test_t14_logotipo_inexistente_sale_como_iniciales_y_no_como_imagen_rota(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('logos/existe.png', 'x');
        $logos = app(AlmacenDeLogos::class);
        $this->assertNotNull($logos->urlSiExiste('logos/existe.png'));
        $this->assertNull($logos->urlSiExiste('logos/no-existe.png'));
        $this->assertNull($logos->urlSiExiste(null));

        $this->actingAs($this->admin());
        $cliente = Client::create(['name' => 'Archivo Perdido Prueba', 'slug' => 'archivo-perdido-prueba', 'logo_path' => 'logos/no-existe.png', 'is_active' => true]);
        $html = $this->get(route('admin.clients.show', $cliente->getRouteKey()))->assertOk()->getContent();
        $this->assertStringNotContainsString('logos/no-existe.png', $html);
        $this->assertMatchesRegularExpression('#ui-identidad-lg" data-lamina-logo>\s*<span aria-hidden="true">AP</span>#', $html);
    }

    public function test_t14_la_lamina_de_logotipos_es_fija_en_los_dos_temas(): void
    {
        $css = file_get_contents(resource_path('css/app.css'));
        $this->assertStringContainsString('--ui-logo-lamina: 250 248 244;', $css);
        // Solo se define en :root: .dark no la redefine
        $this->assertSame(1, substr_count($css, '--ui-logo-lamina:'));
        $this->assertStringContainsString('.ui-identidad > img {', $css);
        // La lámina no altera el logotipo: ni filtros ni inversión en sus reglas ni en logos.js
        preg_match_all('/^.*(ui-lamina-logo|ui-identidad[^{]*> img).*$/m', $css, $reglas);
        $this->assertNotEmpty($reglas[0]);
        foreach ([...$reglas[0], file_get_contents(resource_path('js/logos.js'))] as $texto) {
            $this->assertStringNotContainsString('filter:', $texto);
            $this->assertStringNotContainsString('invert', $texto);
        }
    }

    public function test_t45_las_vistas_activas_no_usan_title_como_tooltip(): void
    {
        $sinUso = ['deliverable', 'terms.blade', 'policy.blade', 'api'.DIRECTORY_SEPARATOR, 'auth'.DIRECTORY_SEPARATOR.'register', 'auth'.DIRECTORY_SEPARATOR.'verify-email'];
        $con = [];
        $archivos = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(resource_path('views')));
        foreach ($archivos as $archivo) {
            $ruta = $archivo->getPathname();
            if (! str_ends_with($ruta, '.blade.php') || collect($sinUso)->contains(fn ($x) => str_contains($ruta, $x))) {
                continue;
            }
            // title= como atributo de una etiqueta (no :title, ni el título de la pestaña)
            if (preg_match('/<(?!x-|title)[a-z][^>]*\s(?<![:\w-])title="/i', file_get_contents($ruta))) {
                $con[] = str_replace(resource_path('views').DIRECTORY_SEPARATOR, '', $ruta);
            }
        }
        $this->assertSame([], $con);
    }

    public function test_t59_vistas_y_componentes_sin_uso_retirados(): void
    {
        foreach (['components/welcome', 'components/application-logo', 'components/application-mark', 'layouts/app', 'navigation-menu',
            'components/nav-link', 'components/responsive-nav-link', 'components/dropdown', 'components/dropdown-link', 'components/switchable-team'] as $vista) {
            $this->assertFileDoesNotExist(resource_path("views/{$vista}.blade.php"), $vista);
        }
        $this->assertFileDoesNotExist(app_path('View/Components/AppLayout.php'));
        // Las funciones de Jetstream que siguen apagadas conservan sus vistas (documentado en T-59)
        $this->assertFileExists(resource_path('views/auth/register.blade.php'));
    }

    public function test_aviso_de_jetstream_con_editorial_sand(): void
    {
        $this->actingAs($this->admin());
        $html = $this->withSession(['flash.banner' => 'Aviso ficticio de prueba', 'flash.bannerStyle' => 'success'])
            ->get('/admin')->getContent();
        $this->assertStringContainsString('data-banner', $html);
        $this->assertStringContainsString('Aviso ficticio de prueba', $html);
        $this->assertStringContainsString('bg-ui-success-soft', $html);
        $this->assertStringContainsString('aria-label="Cerrar aviso"', $html);
        $this->assertStringNotContainsString('bg-indigo-500', $html);
    }

    public function test_el_boton_sin_variante_ya_es_el_primario_de_editorial_sand(): void
    {
        $html = (string) $this->blade('<x-button>Guardar</x-button>');
        $this->assertStringContainsString('ui-btn-primario', $html);
        $this->assertStringContainsString('type="submit"', $html);
        $this->assertStringNotContainsString('indigo', $html);
    }

    public function test_tablas_selector_de_filas_con_nombre_accesible(): void
    {
        $this->actingAs($this->admin());
        $this->get('/admin/clientes')->assertOk();
        $html = Livewire::test(Table::class)->html();
        $this->assertStringContainsString('aria-label="Filas por página"', $html);
    }
}
