<?php

namespace Tests\Feature;

use App\Models\Page;
use App\Models\Project;
use App\Models\Section;
use App\Models\User;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Menú lateral agrupado e identidad del portal (fase 6.6.7).
 *
 * Las dos formas del menú (abierta y plegada) salen de la misma definición:
 * lo que una muestra, la otra también, y con los mismos permisos.
 */
class MenuLateralTest extends TestCase
{
    use RefreshDatabase;

    private function usuario(string $rol): User
    {
        $this->seed(RolesSeeder::class);

        return User::factory()->create()->assignRole($rol);
    }

    public function test_la_cabecera_dice_docs_studio_sin_logotipo(): void
    {
        $html = $this->actingAs($this->usuario('admin'))->get(route('admin.dashboard'))->assertOk()->getContent();

        // 6.7.7 (R-79): símbolo + nombre en <x-marca>; plegado, solo el símbolo
        $this->assertMatchesRegularExpression('/data-identidad[^>]*>.*?ui-marca-simbolo.*?<span class="ui-marca-nombre">Doc<span class="text-ui-primary">’<\/span>s Studio<\/span>\s*<\/a>/s', $html);
        $this->assertStringContainsString('data-identidad-plegada', $html);

        // Entre el <aside> y la navegación no hay ninguna imagen (el logotipo se quitó).
        $cabecera = str($html)->after('id="top-bar-sidebar"')->before('aria-label="Navegación principal"');
        $this->assertStringNotContainsString('<img', (string) $cabecera);
    }

    public function test_el_admin_ve_las_cuatro_categorias_en_las_dos_formas(): void
    {
        $respuesta = $this->actingAs($this->usuario('admin'))->get(route('admin.users.index'))->assertOk();

        foreach (['panel', 'contenido', 'entrega', 'ayuda', 'administracion'] as $clave) {
            $respuesta->assertSee('data-plegado="'.$clave.'"', false);
        }
        $respuesta->assertSee('data-menu-flotante="administracion"', false)
            ->assertSee('Administración (contiene la página actual)');
    }

    public function test_el_creador_no_ve_la_categoria_administracion_en_ninguna_forma(): void
    {
        $respuesta = $this->actingAs($this->usuario('creador'))->get(route('admin.dashboard'))->assertOk();

        $respuesta->assertDontSee('data-plegado="administracion"', false)
            ->assertDontSee('data-menu-flotante="administracion"', false)
            ->assertDontSee(route('admin.users.index'), false)
            ->assertDontSee('menu-categoria-administracion', false);
    }

    public function test_el_editor_de_paginas_marca_proyectos_como_activo(): void
    {
        $proyecto = Project::factory()->create();
        $seccion = Section::factory()->create(['project_id' => $proyecto->id]);
        $pagina = Page::factory()->create(['section_id' => $seccion->id]);

        $html = $this->actingAs($this->usuario('admin'))->get(route('admin.pages.edit', $pagina))->assertOk()->getContent();

        $abierto = (string) str($html)->after('data-menu-abierto')->before('data-menu-plegado');
        $this->assertMatchesRegularExpression('/aria-current="page"[^>]*>\s*<i class="ri-book-2-line/', $abierto);
        $this->assertStringContainsString('Contenido (contiene la página actual)', $html);
    }
}
