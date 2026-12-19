<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\Identidad;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Vite;
use Tests\Soporte\Identidad\ValidadorDeSvg;
use Tests\TestCase;

/**
 * Fase 6.7.7: identidad visual global (R-79). La marca pública es Doc’s Studio,
 * independiente de APP_NAME, de la empresa emisora y de los documentos.
 */
class IdentidadVisualTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $this->seed(RolesSeeder::class);

        return User::factory()->create(['name' => 'Ana Admin'])->assignRole('admin');
    }

    public function test_convencion_de_titulos(): void
    {
        $this->assertSame('Doc’s Studio', Identidad::titulo());
        $this->assertSame('Doc’s Studio', Identidad::titulo('  '));
        $this->assertSame('Usuarios | Doc’s Studio', Identidad::titulo('Usuarios'));
        $largo = Identidad::titulo(str_repeat('Manual de operación ', 10));
        $this->assertStringEndsWith('… | Doc’s Studio', $largo);
        $this->assertLessThanOrEqual(Identidad::LARGO_SECCION + strlen(' | Doc’s Studio') + 3, mb_strlen($largo));
    }

    public function test_el_shell_usa_la_marca_y_no_app_name(): void
    {
        config(['app.name' => 'Nombre Técnico De Prueba']);
        $html = $this->actingAs($this->admin())->get(route('admin.users.index'))->assertOk()->getContent();

        $this->assertStringContainsString('<title>Usuarios | Doc’s Studio</title>', $html);
        $this->assertStringNotContainsString('Nombre Técnico De Prueba', $html, 'APP_NAME no es la marca visible');
        $this->assertStringContainsString('ui-marca-simbolo', $html);
        $this->assertSame(1, substr_count($html, 'rel="icon" href="'.asset('favicon.svg').'"'));
        $this->assertSame(1, substr_count($html, 'rel="apple-touch-icon"'));
        // La primera miga es la marca
        $this->assertMatchesRegularExpression('/aria-label="Ruta de navegación".*?>Doc’s Studio<\/a>/s', $html);
    }

    public function test_acceso_y_welcome_con_favicon_y_titulos(): void
    {
        $this->assertStringContainsString('<title>Iniciar sesión | Doc’s Studio</title>', $this->get('/login')->getContent());
        $this->assertStringContainsString('<title>Recuperar contraseña | Doc’s Studio</title>', $this->get('/forgot-password')->getContent());
        $welcome = $this->get('/')->getContent();
        $this->assertStringContainsString('<title>Doc’s Studio · Documentación con propósito</title>', $welcome);
        $this->assertStringContainsString('favicon.svg', $welcome);
    }

    public function test_los_recursos_del_icono_existen_y_son_locales(): void
    {
        foreach (['favicon.ico', 'favicon.svg', 'apple-touch-icon.png'] as $archivo) {
            $this->assertFileExists(public_path($archivo));
            $this->assertGreaterThan(100, filesize(public_path($archivo)), $archivo);
        }
        // Fase 8.0.1 (T-67): validación estructural en lugar de buscar «http://» en el
        // texto. Admite los metadatos de procedencia C2PA del archivo y rechaza
        // contenido activo aunque no lleve URL. Casos en FaviconSeguroTest.
        $svg = (string) file_get_contents(public_path('favicon.svg'));
        $this->assertSame([], ValidadorDeSvg::problemasDeSeguridad($svg));
        $this->assertSame([], ValidadorDeSvg::problemasDeIdentidad($svg));
    }

    public function test_404_con_la_identidad_y_json_intacto(): void
    {
        $html = $this->get('/esta-pagina-no-existe')->assertNotFound()->getContent();
        $this->assertStringContainsString('<title>Página no encontrada | Doc’s Studio</title>', $html);
        $this->assertStringContainsString('data-error="404"', $html);
        $this->assertStringContainsString('Ir al inicio', $html);

        $this->getJson('/esta-pagina-no-existe')->assertNotFound()->assertJsonStructure(['message']);
    }

    public function test_500_sin_detalles_internos_ni_consultas(): void
    {
        config(['app.debug' => false]);
        Route::get('/__prueba-error-677', fn () => throw new \RuntimeException('detalle-interno-secreto-677'));

        $html = $this->get('/__prueba-error-677')->assertStatus(500)->getContent();
        $this->assertStringContainsString('data-error="500"', $html);
        $this->assertStringContainsString('Algo salió mal', $html);
        $this->assertStringNotContainsString('detalle-interno-secreto-677', $html);
        $this->assertStringNotContainsString('RuntimeException', $html);
    }

    public function test_las_paginas_de_error_no_tocan_la_base_y_sobreviven_sin_vite(): void
    {
        $consultas = 0;
        DB::listen(function () use (&$consultas) {
            $consultas++;
        });
        Vite::shouldReceive('__invoke')->andThrow(new \RuntimeException('manifiesto dañado'));

        foreach (['403', '404', '419', '429', '500', '503'] as $codigo) {
            $html = view("errors.{$codigo}")->render();
            $this->assertStringContainsString('data-error="'.$codigo.'"', $html, $codigo);
            $this->assertStringContainsString('Doc<span class="text-ui-primary">’</span>s Studio', $html, $codigo);
            $this->assertStringNotContainsString('manifiesto dañado', $html, $codigo);
        }
        $this->assertSame(0, $consultas, 'Las páginas de error no consultan la base');
    }

    public function test_los_entregables_no_llevan_la_marca_del_portal(): void
    {
        foreach (glob(resource_path('views/deliverable').'/*.blade.php') ?: [] as $vista) {
            $codigo = file_get_contents($vista);
            $this->assertStringNotContainsString('Doc’s Studio', $codigo, basename($vista));
            $this->assertStringNotContainsString('ui-marca', $codigo, basename($vista));
            $this->assertStringNotContainsString('favicon', $codigo, basename($vista));
        }
        $this->assertTrue(true);
    }
}
