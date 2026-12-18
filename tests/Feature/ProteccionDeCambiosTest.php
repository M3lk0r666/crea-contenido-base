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
 * T-29 (fase 6.6.8.2): protección global de los cambios sin guardar.
 *
 * El comportamiento se valida en el navegador (t29_6682.py: internas,
 * navegador y especiales). Aquí se cuida que las piezas no desaparezcan:
 * un solo guardián en el editor, beforeunload solo con cambios, la detección
 * inmediata y la salida marcada de las notificaciones.
 */
class ProteccionDeCambiosTest extends TestCase
{
    use RefreshDatabase;

    private function script(): string
    {
        return (string) str(file_get_contents(resource_path('views/livewire/content/page-editor.blade.php')))
            ->after('@script')->before('@endscript');
    }

    public function test_un_solo_guardian_con_el_dialogo_propio(): void
    {
        $script = $this->script();

        // Escucha clics y envíos en captura, una sola vez para toda la pantalla.
        $this->assertSame(1, substr_count($script, "document.addEventListener('click', this.alPulsar, true)"));
        $this->assertSame(1, substr_count($script, "document.addEventListener('submit', this.alEnviar, true)"));
        // Un único diálogo de confirmación.
        $this->assertSame(1, substr_count($script, 'window.$wireui.confirmDialog('));
        $this->assertStringContainsString("title: 'Cambios sin guardar'", $script);
        // Confirmar repite la acción original una sola vez.
        $this->assertStringContainsString('if (hecho) return;', $script);
        $this->assertStringContainsString('salida.submit()', $script);
    }

    public function test_beforeunload_solo_mientras_hay_cambios(): void
    {
        $script = $this->script();

        $this->assertStringContainsString("window.addEventListener('beforeunload', this.alCerrar)", $script);
        $this->assertStringContainsString("window.removeEventListener('beforeunload', this.alCerrar)", $script);
        $this->assertStringContainsString('Alpine.effect(', $script);
        // La advertencia es la nativa: sin texto propio.
        $this->assertStringContainsString("e.returnValue = '';", $script);
    }

    public function test_la_deteccion_no_espera_a_livewire(): void
    {
        $this->seed(RolesSeeder::class);
        $proyecto = Project::factory()->create();
        $seccion = Section::factory()->create(['project_id' => $proyecto->id]);
        $pagina = Page::factory()->create(['section_id' => $seccion->id]);
        $admin = User::factory()->create()->assignRole('admin');

        $html = $this->actingAs($admin)->get(route('admin.pages.edit', $pagina))->assertOk()->getContent();

        // El área guarda lo escrito al instante (antes del debounce de Livewire)
        // y no deja que el navegador restaure un texto viejo al volver con Atrás.
        $this->assertMatchesRegularExpression('/<textarea x-ref="texto" autocomplete="off" x-on:input="local = \$event.target.value"/', $html);
        $this->assertStringContainsString('this.local !== null && this.local !== wire', $this->script());
    }

    public function test_las_notificaciones_avisan_que_salen(): void
    {
        $vista = file_get_contents(resource_path('views/livewire/notificaciones.blade.php'));

        $this->assertStringContainsString('data-salida wire:click="abrir(', $vista);
    }
    public function test_textos_autorizados_del_dialogo_de_salida(): void
    {
        $script = $this->script();

        $this->assertStringContainsString("description: 'Si sales de esta página, perderás los cambios que todavía no has guardado.'", $script);
        $this->assertStringContainsString("label: 'Descartar y salir'", $script);
        $this->assertStringContainsString("reject: { label: 'Seguir editando' }", $script);
        // El confirm() nativo solo queda como respaldo si WireUI faltara.
        $this->assertSame(1, substr_count($script, "if (confirm('"));
    }

    public function test_lo_que_no_sale_de_la_pantalla_no_avisa(): void
    {
        $script = $this->script();

        // Otra pestaña, teclas modificadoras, descargas, anclas y formularios de Livewire.
        $this->assertStringContainsString('if (e.button !== 0 || e.ctrlKey || e.metaKey || e.shiftKey || e.altKey) return null;', $script);
        $this->assertStringContainsString("enlace.hasAttribute('download')", $script);
        $this->assertStringContainsString("(enlace.getAttribute('target') || '_self') !== '_self'", $script);
        $this->assertStringContainsString("a.name.startsWith('wire:submit')", $script);
        $this->assertStringContainsString("enlace.getAttribute('href').includes('#')", $script);
        // Sin manipular el historial del navegador.
        $this->assertStringNotContainsString('history.pushState', $script);
        $this->assertStringNotContainsString('history.replaceState', $script);
    }
}
