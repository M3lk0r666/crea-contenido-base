<?php

namespace Tests\Feature;

use App\Livewire\Content\PageEditor;
use App\Models\Page;
use App\Models\Project;
use App\Models\Section;
use App\Models\User;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * T-46 (fase 6.6.8.3): Guardar y Ctrl+S guardan lo que hay en el área de
 * escritura en ese momento, sin esperar los 400 ms con los que el textarea
 * actualiza la vista previa.
 *
 * El comportamiento en el navegador se valida con t46_6683.py (guardar al
 * instante, durante otro guardado, doble clic, error, respuesta tardía,
 * restaurar). Aquí se cuida el mecanismo: el texto viaja con la llamada, en
 * la misma petición, y el servidor no crea versiones de más.
 */
class GuardadoCompletoTest extends TestCase
{
    use RefreshDatabase;

    private function vista(): string
    {
        return file_get_contents(resource_path('views/livewire/content/page-editor.blade.php'));
    }

    private function pagina(): array
    {
        $this->seed(RolesSeeder::class);
        $proyecto = Project::factory()->create();
        $seccion = Section::factory()->create(['project_id' => $proyecto->id]);
        $pagina = Page::factory()->create(['section_id' => $seccion->id, 'body_md' => 'Texto inicial']);
        $admin = User::factory()->create()->assignRole('admin');

        return [$pagina, $admin];
    }

    public function test_el_boton_y_ctrl_s_toman_el_texto_del_area(): void
    {
        $vista = $this->vista();

        // Botón y atajos pasan por la misma función del navegador.
        $this->assertStringContainsString('x-on:click="guardar()" wire:loading.attr="disabled" wire:target="guardar"', $vista);
        $this->assertStringContainsString('x-on:keydown.ctrl.s.prevent.window="guardar()"', $vista);
        $this->assertStringContainsString('x-on:keydown.meta.s.prevent.window="guardar()"', $vista);
        $this->assertStringNotContainsString('$wire.guardar()"', $vista);
        $this->assertStringNotContainsString('wire:click="guardar"', $vista);

        // El texto del textarea viaja en la misma petición que la llamada.
        $this->assertStringContainsString("const texto = area ? area.value : this.\$wire.body_md;", $vista);
        $this->assertStringContainsString("this.\$wire.\$set('body_md', texto, false);", $vista);
    }

    public function test_doble_clic_no_repite_y_se_libera_al_terminar(): void
    {
        $vista = $this->vista();

        $this->assertStringContainsString('if (this.enCurso === texto) return;', $vista);
        $this->assertStringContainsString("Livewire.hook('commit'", $vista);
        $this->assertStringContainsString('succeed(listo);', $vista);
        $this->assertStringContainsString('fail(listo);', $vista);
        // Sin guardado automático: guardar() solo se llama desde el botón y los atajos.
        $this->assertSame(3, substr_count($vista, 'guardar()"'));
    }

    public function test_el_servidor_guarda_el_texto_recibido_con_la_llamada(): void
    {
        [$pagina, $admin] = $this->pagina();

        Livewire::actingAs($admin)
            ->test(PageEditor::class, ['page' => $pagina])
            ->set('body_md', 'Texto inicial y lo último que se tecleó')
            ->call('guardar')
            ->assertSet('guardado', 'Texto inicial y lo último que se tecleó');

        $this->assertSame('Texto inicial y lo último que se tecleó', $pagina->fresh()->body_md);
        $this->assertSame(1, \App\Models\PageVersion::where("page_id", $pagina->id)->count());
    }

    public function test_guardar_dos_veces_el_mismo_texto_no_duplica_versiones(): void
    {
        [$pagina, $admin] = $this->pagina();

        Livewire::actingAs($admin)
            ->test(PageEditor::class, ['page' => $pagina])
            ->set('body_md', 'Cambio único')
            ->call('guardar')
            ->call('guardar')
            ->set('body_md', 'Cambio único')
            ->call('guardar');

        $this->assertSame('Cambio único', $pagina->fresh()->body_md);
        $this->assertSame(1, \App\Models\PageVersion::where("page_id", $pagina->id)->count());
    }
}
