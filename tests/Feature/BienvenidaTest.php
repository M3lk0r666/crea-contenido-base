<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use App\Services\Ajustes\AjustesDelSistema;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * La portada pública: lo único del sistema que se ve sin entrar.
 * Fase 6.7.4: identidad Doc's Studio, tema del portal y datos mínimos.
 */
class BienvenidaTest extends TestCase
{
    use RefreshDatabase;

    private function emisor(string $clave, string $valor): void
    {
        Setting::updateOrCreate(['key' => $clave], ['value' => $valor]);
        app(AjustesDelSistema::class)->olvidar();
    }

    public function test_la_raiz_muestra_la_bienvenida_sin_pedir_contrasena(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Documentación con propósito.')
            ->assertSee('desde la primera página hasta el documento final', false)
            ->assertSee('Iniciar sesión')
            ->assertSee(route('login'), false)
            ->assertSee('Los clientes no entran al portal');
    }

    public function test_la_marca_es_doc_s_studio_y_no_el_nombre_anterior(): void
    {
        $respuesta = $this->get('/')->assertOk();

        $respuesta->assertSee('<title>Doc’s Studio · Documentación con propósito</title>', false)
            ->assertSee('Doc<span class="text-ui-primary">’</span>s Studio', false)
            ->assertDontSee('Creador Studio')
            ->assertDontSee('Creador-Contenido');

        // Un solo H1, en Playfair (excepción a R-36 solo aquí).
        $this->assertSame(1, substr_count($respuesta->getContent(), '<h1'));
        $this->assertMatchesRegularExpression('/<h1[^>]*font-ui-display[^>]*font-medium/', $respuesta->getContent());
    }

    public function test_quien_ya_entro_ve_el_camino_al_panel_sin_redireccion(): void
    {
        $this->seed(RolesSeeder::class);

        $this->actingAs(User::factory()->create()->assignRole('admin'))
            ->get('/')
            ->assertOk()
            ->assertSee('Ir al panel')
            ->assertSee(route('admin.dashboard'), false)
            ->assertDontSee('Iniciar sesión');
    }

    public function test_no_ofrece_registro_ni_funciones_retiradas(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertDontSee('/register', false)
            ->assertDontSee('Crear cuenta')
            ->assertDontSee('Temas por cliente')
            ->assertDontSee('Un archivo para todo el cliente');
    }

    public function test_distingue_tema_estilo_e_identidades(): void
    {
        $this->get('/')
            ->assertSeeInOrder(['Tema del portal', 'Estilo documental', 'Identidad del emisor', 'Identidad del cliente']);
    }

    public function test_el_selector_de_tema_reutiliza_la_preferencia_del_portal(): void
    {
        $html = $this->get('/')->assertOk()->getContent();

        // Se lee antes de pintar (en el <head>, antes de los estilos) y se escribe con la misma clave.
        $cabeza = substr($html, 0, strpos($html, '</head>'));
        $this->assertStringContainsString("localStorage.getItem('portal-tema') === 'oscuro'", $cabeza);
        $this->assertLessThan(strpos($cabeza, '/build/assets/'), strpos($cabeza, 'portal-tema'));
        $this->assertStringContainsString("localStorage.setItem('portal-tema', oscuro ? 'oscuro' : 'claro')", $html);
        $this->assertStringContainsString('id="cambiar-tema"', $html);
        $this->assertStringContainsString('aria-pressed', $html);
    }

    public function test_toma_el_nombre_de_la_empresa_emisora_activa(): void
    {
        $this->emisor('emisor1_nombre', 'Empresa Demostración S.A.');

        $this->get('/')
            ->assertSee('Portal de documentación de')
            ->assertSee('Empresa Demostración S.A.');
    }

    public function test_sin_empresa_ni_logotipo_no_dibuja_el_bloque_del_emisor(): void
    {
        $this->emisor('emisor1_nombre', '');

        $this->get('/')
            ->assertOk()
            ->assertDontSee('data-emisor', false)
            ->assertDontSee('data-logo-emisor', false);
    }

    public function test_el_logotipo_se_muestra_completo_y_sin_recortes(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('logos/emisor1-prueba.png', UploadedFile::fake()->image('l.png', 320, 96)->getContent());
        $this->emisor('emisor1_nombre', 'Empresa Demostración');
        $this->emisor('emisor1_logo', 'logos/emisor1-prueba.png');

        $html = $this->get('/')->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/<img[^>]*logos\/emisor1-prueba\.png[^>]*>/', $html);
        preg_match('/<img[^>]*data-logo-emisor[^>]*>/', $html, $img);
        $this->assertStringContainsString('object-contain', $img[0]);
        $this->assertStringContainsString('w-auto', $img[0]);
        $this->assertStringNotContainsString('rounded', $img[0]);
        $this->assertStringNotContainsString('object-cover', $img[0]);
        $this->assertStringNotContainsString('invert', $img[0]);
        $this->assertStringContainsString('alt="Logotipo de Empresa Demostración"', $img[0]);
    }

    public function test_un_logotipo_cuyo_archivo_ya_no_existe_no_deja_una_imagen_rota(): void
    {
        Storage::fake('public');
        $this->emisor('emisor1_nombre', 'Empresa Demostración');
        $this->emisor('emisor1_logo', 'logos/emisor1-desaparecido.png');

        $this->get('/')
            ->assertOk()
            ->assertSee('Empresa Demostración')
            ->assertDontSee('emisor1-desaparecido.png')
            ->assertDontSee('data-logo-emisor', false);
    }

    public function test_un_nombre_largo_se_parte_sin_desbordar(): void
    {
        $largo = 'Corporación Internacional de Servicios Profesionales de Documentación Técnica y Consultoría Avanzada';
        $this->emisor('emisor1_nombre', $largo);

        $this->get('/')->assertSee($largo)->assertSee('[overflow-wrap:anywhere]', false);
    }

    public function test_la_vista_publica_solo_recibe_nombre_y_logotipo(): void
    {
        $this->emisor('correo_usuario', 'cuenta@ejemplo.test');
        $this->emisor('correo_servidor', 'smtp.ejemplo.test');

        $respuesta = $this->get('/')->assertOk();

        $this->assertSame(['empresa', 'logo'], array_keys(array_diff_key($respuesta->original->getData(), ['__env' => 1, 'app' => 1, 'errors' => 1])));
        $respuesta->assertDontSee('cuenta@ejemplo.test')->assertDontSee('smtp.ejemplo.test');
    }

    public function test_sin_recursos_externos(): void
    {
        $html = $this->get('/')->getContent();

        preg_match_all('/(?:src|href)="(https?:\/\/[^"]+)"/', $html, $urls);
        $base = rtrim(config('app.url'), '/');
        foreach ($urls[1] as $url) {
            $this->assertStringStartsWith($base, $url, "Recurso externo en Welcome: {$url}");
        }
        $this->assertStringNotContainsString('fonts.googleapis', $html);
        $this->assertStringNotContainsString('cdn.', $html);
    }
}
