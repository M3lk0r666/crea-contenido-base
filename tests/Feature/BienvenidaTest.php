<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use App\Services\Ajustes\AjustesDelSistema;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** La portada pública: lo único del sistema que se ve sin entrar. */
class BienvenidaTest extends TestCase
{
    use RefreshDatabase;

    public function test_la_raiz_muestra_la_bienvenida_sin_pedir_contrasena(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Crea documentación profesional')
            ->assertSee('Entrar al portal')
            ->assertSee('Los clientes no entran al sistema');
    }

    public function test_quien_ya_entro_ve_el_camino_al_panel(): void
    {
        $this->seed(RolesSeeder::class);

        $this->actingAs(User::factory()->create()->assignRole('admin'))
            ->get('/')
            ->assertOk()
            ->assertSee('Ir al panel')
            ->assertDontSee('Entrar al portal');
    }

    public function test_toma_el_nombre_de_la_empresa_de_los_ajustes(): void
    {
        Setting::updateOrCreate(['key' => 'empresa_nombre'], ['value' => 'Netjer Networks']);
        app(AjustesDelSistema::class)->olvidar();

        $this->get('/')->assertSee('Sistema interno de Netjer Networks');
    }
}
