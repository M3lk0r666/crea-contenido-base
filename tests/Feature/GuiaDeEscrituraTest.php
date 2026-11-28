<?php

namespace Tests\Feature;

use App\Livewire\Ayuda\Panel as PanelDeAyuda;
use App\Models\User;
use App\Services\Ayuda\GuiaDeEscritura;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class GuiaDeEscrituraTest extends TestCase
{
    use RefreshDatabase;

    private function usuario(string $rol): User
    {
        $this->seed(RolesSeeder::class);

        return User::factory()->create()->assignRole($rol);
    }

    public function test_el_creador_puede_consultar_la_guia(): void
    {
        $this->actingAs($this->usuario('creador'))
            ->get(route('admin.ayuda.escribir'))
            ->assertOk()
            ->assertSee('Cómo escribir contenido')
            ->assertSee('Capturas y pasos');
    }

    public function test_el_administrador_tambien_la_ve(): void
    {
        $this->actingAs($this->usuario('admin'))
            ->get(route('admin.ayuda.escribir'))
            ->assertOk();
    }

    public function test_quien_no_entro_no_la_ve(): void
    {
        $this->get(route('admin.ayuda.escribir'))->assertRedirect(route('login'));
    }

    public function test_la_guia_se_muestra_con_el_motor_del_documento(): void
    {
        $contenido = app(GuiaDeEscritura::class)->contenido();

        // Los ejemplos en vivo deben verse como en el documento final.
        $this->assertStringContainsString('nota nota-advertencia', $contenido['html']);
        $this->assertStringContainsString('<div class="tabla">', $contenido['html']);
    }

    public function test_el_indice_recoge_todos_los_apartados(): void
    {
        $contenido = app(GuiaDeEscritura::class)->contenido();
        $titulos = array_column($contenido['indice'], 'titulo');

        $this->assertContains('Crear una página', $titulos);
        $this->assertContains('Capturas y pasos', $titulos);
        $this->assertContains('Enlaces entre páginas', $titulos);
    }

    public function test_cada_apartado_tiene_su_ancla(): void
    {
        $contenido = app(GuiaDeEscritura::class)->contenido();

        foreach ($contenido['indice'] as $punto) {
            $this->assertNotSame('', $punto['id']);
            $this->assertStringContainsString('id="'.$punto['id'].'"', $contenido['html']);
        }
    }

    public function test_el_menu_lateral_ofrece_la_guia_sin_salir_de_la_pantalla(): void
    {
        // Abre el panel lateral en vez de navegar: quien escribe no pierde el hilo.
        $this->actingAs($this->usuario('creador'))
            ->get(route('admin.dashboard'))
            ->assertSee('ayuda-abrir', false);
    }

    public function test_el_panel_solo_arma_la_guia_cuando_se_abre(): void
    {
        $componente = Livewire::actingAs($this->usuario('creador'))
            ->test(PanelDeAyuda::class);

        $componente->assertDontSee('Cómo escribir contenido');

        $componente->dispatch('ayuda-abrir')
            ->assertSet('abierto', true)
            ->assertSee('Cómo escribir contenido');
    }

    public function test_el_panel_se_cierra(): void
    {
        Livewire::actingAs($this->usuario('creador'))
            ->test(PanelDeAyuda::class)
            ->dispatch('ayuda-abrir')
            ->call('cerrar')
            ->assertSet('abierto', false);
    }

    public function test_el_panel_puede_abrirse_en_un_apartado(): void
    {
        Livewire::actingAs($this->usuario('creador'))
            ->test(PanelDeAyuda::class)
            ->dispatch('ayuda-abrir', ancla: 'capturas-y-pasos')
            ->assertSet('ancla', 'capturas-y-pasos');
    }

    public function test_el_panel_muestra_un_apartado_por_pestana_y_la_sintaxis_rapida(): void
    {
        $indice = app(GuiaDeEscritura::class)->contenido()['indice'];

        $componente = Livewire::actingAs($this->usuario('creador'))
            ->test(PanelDeAyuda::class)
            ->dispatch('ayuda-abrir')
            ->assertSee('Sintaxis rápida')
            ->assertSee('Alt + H');

        foreach ($indice as $punto) {
            $componente->assertSee($punto['titulo']);
        }
    }
}
