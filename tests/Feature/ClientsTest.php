<?php

namespace Tests\Feature;

use App\Livewire\Clients\Form;
use App\Models\Client;
use App\Models\User;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;
use Spatie\Permission\Models\Role;

class ClientsTest extends TestCase
{
    use RefreshDatabase;

    private function usuario(string $rol): User
    {
        $this->seed(RolesSeeder::class);

        return User::factory()->create()->assignRole($rol);
    }

    public function test_el_administrador_ve_el_listado_de_clientes(): void
    {
        // Con filas: así se ejecutan los callbacks de las columnas.
        Client::factory()->create(['name' => 'Cliente Visible']);

        $this->actingAs($this->usuario('admin'))
            ->get(route('admin.clients.index'))
            ->assertOk()
            ->assertSee('Clientes')
            ->assertSee('Cliente Visible');
    }

    /** Quien no puede crear no ve el botón ni el formulario. */
    public function test_un_rol_de_solo_lectura_ve_el_listado_pero_no_el_boton(): void
    {
        Client::factory()->create(['name' => 'Cliente Visible']);
        $usuario = $this->usuario('creador');
        Role::findByName('creador', 'web')->syncPermissions(['clientes.ver']);

        $this->actingAs($usuario->fresh())
            ->get(route('admin.clients.index'))
            ->assertOk()
            ->assertSee('Cliente Visible')
            ->assertDontSee('cliente-crear')
            ->assertDontSee('cliente-editar');
    }

    public function test_la_tabla_enlaza_a_la_ficha_de_cada_cliente(): void
    {
        $cliente = Client::factory()->create(['name' => 'Cliente Con Enlace']);

        Livewire::actingAs($this->usuario('admin'))
            ->test(\App\Livewire\Clients\Table::class)
            ->assertSee('Cliente Con Enlace')
            ->assertSee(route('admin.clients.show', $cliente->slug));
    }

    public function test_el_administrador_crea_un_cliente(): void
    {
        Livewire::actingAs($this->usuario('admin'))
            ->test(Form::class)
            ->call('crear')
            ->set('name', 'Universidad de Prueba')
            ->set('contact_email', 'contacto@prueba.test')
            ->call('guardar')
            ->assertHasNoErrors()
            ->assertSet('abierto', false);

        $this->assertDatabaseHas('clients', [
            'name' => 'Universidad de Prueba',
            'slug' => 'universidad-de-prueba',
        ]);
    }

    public function test_el_nombre_es_obligatorio_y_el_correo_debe_ser_valido(): void
    {
        Livewire::actingAs($this->usuario('admin'))
            ->test(Form::class)
            ->call('crear')
            ->set('name', '')
            ->set('contact_email', 'esto-no-es-un-correo')
            ->call('guardar')
            ->assertHasErrors(['name' => 'required', 'contact_email' => 'email']);
    }

    public function test_el_slug_no_se_repite(): void
    {
        Client::factory()->create(['name' => 'Cliente Uno', 'slug' => 'cliente-uno']);

        Livewire::actingAs($this->usuario('admin'))
            ->test(Form::class)
            ->call('crear')
            ->set('name', 'Cliente Uno')
            ->call('guardar')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('clients', ['slug' => 'cliente-uno-2']);
    }

    /** Desde el 27/11/2026 el creador sí da de alta clientes. */
    public function test_el_creador_crea_clientes(): void
    {
        Livewire::actingAs($this->usuario('creador'))
            ->test(Form::class)
            ->call('crear')
            ->set('name', 'Cliente del creador')
            ->call('guardar')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('clients', ['name' => 'Cliente del creador']);
    }

    /** Lo que decide sigue siendo el permiso, no el rol. */
    public function test_un_rol_sin_el_permiso_no_crea_clientes(): void
    {
        $usuario = $this->usuario('creador');
        Role::findByName('creador', 'web')->syncPermissions(['clientes.ver']);

        Livewire::actingAs($usuario->fresh())
            ->test(Form::class)
            ->call('crear')
            ->assertForbidden();
    }

    public function test_el_administrador_edita_un_cliente(): void
    {
        $cliente = Client::factory()->create(['name' => 'Nombre viejo']);

        Livewire::actingAs($this->usuario('admin'))
            ->test(Form::class)
            ->call('editar', $cliente->id)
            ->assertSet('name', 'Nombre viejo')
            ->set('name', 'Nombre nuevo')
            ->call('guardar')
            ->assertHasNoErrors();

        $this->assertSame('Nombre nuevo', $cliente->fresh()->name);
    }

    public function test_la_lista_muestra_las_cifras_y_filtra_por_estado(): void
    {
        $admin = $this->usuario('admin');
        Client::factory()->create(['name' => 'Cliente Activo', 'is_active' => true]);
        Client::factory()->create(['name' => 'Cliente Dormido', 'is_active' => false]);

        \Livewire\Livewire::actingAs($admin)->test(\App\Livewire\Clients\Resumen::class)
            ->assertViewHas('total', 2)
            ->assertViewHas('activos', 1)
            ->assertViewHas('porcentaje', 50);

        \Livewire\Livewire::actingAs($admin)->test(\App\Livewire\Clients\Table::class)
            ->set('filterComponents.estado', 'inactivos')
            ->assertSee('Cliente Dormido')
            ->assertDontSee('Cliente Activo');
    }

    public function test_la_busqueda_encuentra_por_correo_de_contacto(): void
    {
        $admin = $this->usuario('admin');
        Client::factory()->create(['name' => 'Uno', 'contact_email' => 'redes@uacm.edu.mx']);
        Client::factory()->create(['name' => 'Otro', 'contact_email' => 'sistemas@demo.test']);

        \Livewire\Livewire::actingAs($admin)->test(\App\Livewire\Clients\Table::class)
            ->set('search', 'uacm.edu')
            ->assertSee('redes@uacm.edu.mx')
            ->assertDontSee('sistemas@demo.test');
    }

    public function test_se_exporta_la_lista_en_csv(): void
    {
        $admin = $this->usuario('admin');
        Client::factory()->create(['name' => 'Cliente Exportado', 'slug' => 'exportado']);

        $respuesta = $this->actingAs($admin)->get(route('admin.clients.export'));

        $respuesta->assertOk()->assertDownload('clientes-'.now()->format('Y-m-d').'.csv');
        $this->assertStringContainsString('"Cliente Exportado";exportado', $respuesta->streamedContent());
    }
}
