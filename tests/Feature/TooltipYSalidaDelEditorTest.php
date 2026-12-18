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
 * Fase 6.6.8.1: diálogo propio de cambios sin guardar y tooltip Editorial Sand.
 *
 * El comportamiento se valida en el navegador (ui6681.py); aquí se cuida que
 * el marcado no vuelva atrás: ni confirm() nativo para salir del editor ni
 * title nativos en la barra del editor y en el shell.
 */
class TooltipYSalidaDelEditorTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $this->seed(RolesSeeder::class);

        return User::factory()->create()->assignRole('admin');
    }

    private function editor(): string
    {
        $proyecto = Project::factory()->create();
        $seccion = Section::factory()->create(['project_id' => $proyecto->id]);
        Page::factory()->count(2)->create(['section_id' => $seccion->id]);
        $pagina = Page::where('section_id', $seccion->id)->first();

        return $this->actingAs($this->admin())->get(route('admin.pages.edit', $pagina))->assertOk()->getContent();
    }

    public function test_salir_del_editor_usa_el_dialogo_propio(): void
    {
        $html = $this->editor();

        // La función salir() vive en el @script del componente, que Livewire no
        // pinta dentro del HTML: se revisa en la vista.
        $script = (string) str(file_get_contents(resource_path('views/livewire/content/page-editor.blade.php')))->after('@script')->before('@endscript');
        $this->assertStringContainsString('window.$wireui.confirmDialog', $script);
        $this->assertStringContainsString("title: 'Cambios sin guardar'", $script);
        $this->assertStringContainsString('Si sales de esta página, perderás los cambios que todavía no has guardado.', $script);
        $this->assertStringContainsString("label: 'Descartar y salir'", $script);
        $this->assertStringContainsString("color: 'negative'", $script);
        $this->assertStringContainsString("reject: { label: 'Seguir editando' }", $script);
        $this->assertStringNotContainsString('¿Salir de todos modos?', $script);

        // Desde la 6.6.8.2 (T-29) ningún enlace lleva su propio aviso: lo hace el guardián
        // único de la pantalla (ver ProteccionDeCambiosTest).
        $this->assertStringNotContainsString('x-on:click="salir($event)"', $html);
    }

    public function test_la_barra_del_editor_usa_el_tooltip_y_no_el_nativo(): void
    {
        $html = $this->editor();

        foreach (['Historial de cambios', 'Capturas del proyecto (se abren al lado)', 'Notas de revisión (no salen en el documento)', 'Cómo escribir contenido (se abre al lado)', 'Sobre esta vista previa'] as $texto) {
            $this->assertStringContainsString('data-tip="'.$texto.'"', $html);
            $this->assertStringNotContainsString('title="'.$texto.'"', $html);
        }
        $this->assertStringNotContainsString('x-bind:title=', $html);
    }

    public function test_el_shell_no_tiene_title_nativos(): void
    {
        $html = $this->actingAs($this->admin())->get(route('admin.dashboard'))->assertOk()->getContent();

        $aside = (string) str($html)->after('<aside id="top-bar-sidebar"')->before('</aside>');
        $this->assertDoesNotMatchRegularExpression('/\s:?title=/', $aside);
        $this->assertStringContainsString('data-tip="Cerrar sesión"', $aside);
        $this->assertStringContainsString('data-tip-plegado', $aside);

        $this->assertStringContainsString('data-tip="Notificaciones"', $html);
        $this->assertStringContainsString("x-bind:data-tip=\"oscuro ? 'Cambiar a modo claro' : 'Cambiar a modo oscuro'\"", $html);
        $this->assertStringNotContainsString('title="Notificaciones"', $html);
    }
}
