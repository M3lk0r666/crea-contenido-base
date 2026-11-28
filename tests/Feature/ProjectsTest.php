<?php

namespace Tests\Feature;

use App\Enums\OutputMode;
use App\Livewire\Projects\Form;
use App\Livewire\Projects\Table;
use App\Models\Client;
use App\Models\Project;
use App\Models\User;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;
use Spatie\Permission\Models\Role;

class ProjectsTest extends TestCase
{
    use RefreshDatabase;

    private function usuario(string $rol): User
    {
        $this->seed(RolesSeeder::class);

        return User::factory()->create()->assignRole($rol);
    }

    public function test_el_administrador_crea_un_proyecto_con_su_archivo_de_salida(): void
    {
        $cliente = Client::factory()->create();

        Livewire::actingAs($this->usuario('admin'))
            ->test(Form::class)
            ->call('crear')
            ->set('client_id', $cliente->id)
            ->set('name', 'Guía de Telefonía')
            ->set('type', 'guia')
            ->set('output_mode', OutputMode::Folder->value)
            ->call('guardar')
            ->assertHasNoErrors();

        $proyecto = Project::firstWhere('name', 'Guía de Telefonía');

        $this->assertSame('guia-de-telefonia', $proyecto->slug);
        $this->assertSame('guia-de-telefonia.html', $proyecto->nombreArchivo());
        $this->assertSame(OutputMode::Folder, $proyecto->output_mode);
    }

    public function test_al_guardar_salta_a_la_pestana_donde_esta_el_error(): void
    {
        $cliente = Client::factory()->create();

        // El identificador vive en «Entrega»: si falla, de nada sirve
        // dejar al usuario mirando «Documento».
        Livewire::actingAs($this->usuario('admin'))
            ->test(Form::class)
            ->call('crear')
            ->set('client_id', $cliente->id)
            ->set('name', 'Guía de Telefonía')
            ->set('slug', 'con espacios y acentós')
            ->call('guardar')
            ->assertHasErrors('slug')
            ->assertDispatched('ir-a-pestana', pestana: 'entrega');
    }

    public function test_un_error_del_documento_deja_la_primera_pestana(): void
    {
        Livewire::actingAs($this->usuario('admin'))
            ->test(Form::class)
            ->call('crear')
            ->call('guardar')
            ->assertHasErrors(['client_id', 'name'])
            ->assertDispatched('ir-a-pestana', pestana: 'documento');
    }

    public function test_abrir_el_formulario_regresa_a_la_primera_pestana(): void
    {
        $proyecto = Project::factory()->create();

        Livewire::actingAs($this->usuario('admin'))
            ->test(Form::class)
            ->call('editar', $proyecto->id)
            ->assertDispatched('ir-a-pestana', pestana: 'documento');
    }

    public function test_cada_campo_del_formulario_pertenece_a_una_pestana(): void
    {
        $enPestanas = array_merge(...array_values(Form::PESTANAS));

        $reglas = array_keys((new \ReflectionMethod(Form::class, 'rules'))
            ->invoke(new Form));

        foreach ($reglas as $campo) {
            $this->assertContains(
                $campo,
                $enPestanas,
                "El campo «{$campo}» no está en ninguna pestaña: su error no se vería."
            );
        }
    }

    public function test_dos_clientes_pueden_tener_un_proyecto_con_el_mismo_nombre(): void
    {
        $uno = Client::factory()->create();
        $dos = Client::factory()->create();

        Project::factory()->create(['client_id' => $uno->id, 'name' => 'Manual', 'slug' => 'manual']);

        Livewire::actingAs($this->usuario('admin'))
            ->test(Form::class)
            ->call('crear')
            ->set('client_id', $dos->id)
            ->set('name', 'Manual')
            ->call('guardar')
            ->assertHasNoErrors();

        $this->assertDatabaseCount('projects', 2);
        $this->assertSame(2, Project::where('slug', 'manual')->count());
    }

    /**
     * Esto es un taller compartido: la asignación dice quién está a cargo,
     * no quién puede entrar. Ver «User::veTodoElContenido()».
     */
    public function test_el_creador_ve_todos_los_proyectos_este_o_no_asignado(): void
    {
        $creador = $this->usuario('creador');
        $mio = Project::factory()->create(['name' => 'Proyecto asignado']);
        Project::factory()->create(['name' => 'Proyecto de otra persona']);

        $creador->projects()->attach($mio);

        Livewire::actingAs($creador)
            ->test(Table::class)
            ->assertSee('Proyecto asignado')
            ->assertSee('Proyecto de otra persona');
    }

    public function test_el_creador_entra_a_un_proyecto_que_no_tiene_asignado(): void
    {
        $creador = $this->usuario('creador');
        $ajeno = Project::factory()->create();

        $this->actingAs($creador)
            ->get(route('admin.projects.show', $ajeno))
            ->assertOk();
    }

    public function test_el_creador_entra_a_su_proyecto(): void
    {
        $creador = $this->usuario('creador');
        $mio = Project::factory()->create();
        $creador->projects()->attach($mio);

        $this->actingAs($creador)
            ->get(route('admin.projects.show', $mio))
            ->assertOk()
            ->assertSee($mio->name);
    }

    public function test_el_administrador_entra_a_cualquier_proyecto(): void
    {
        $proyecto = Project::factory()->create();

        $this->actingAs($this->usuario('admin'))
            ->get(route('admin.projects.show', $proyecto))
            ->assertOk();
    }

    public function test_el_listado_de_proyectos_se_dibuja_con_filas(): void
    {
        $proyecto = Project::factory()->create(['name' => 'Proyecto en tabla']);

        $this->actingAs($this->usuario('admin'))
            ->get(route('admin.projects.index'))
            ->assertOk()
            ->assertSee('Proyecto en tabla')
            // La fila debe conservar su clave para poder enlazar a su ficha.
            ->assertSee(route('admin.projects.show', $proyecto->id));
    }

    public function test_la_tabla_enlaza_a_la_ficha_de_cada_proyecto(): void
    {
        // El paquete de tablas solo selecciona las columnas declaradas; si la clave
        // no se pide aparte, la fila no puede generar su enlace.
        $proyecto = Project::factory()->create(['name' => 'Con clave']);

        Livewire::actingAs($this->usuario('admin'))
            ->test(Table::class)
            ->assertSee('Con clave')
            ->assertSee(route('admin.projects.show', $proyecto->id));
    }

    public function test_se_puede_buscar_un_proyecto_por_el_nombre_de_su_cliente(): void
    {
        $cliente = Client::factory()->create(['name' => 'Cliente Buscado']);
        Project::factory()->create(['client_id' => $cliente->id, 'name' => 'Proyecto del cliente']);
        Project::factory()->create(['name' => 'Proyecto de otro']);

        Livewire::actingAs($this->usuario('admin'))
            ->test(Table::class)
            ->set('search', 'Cliente Buscado')
            ->assertSee('Proyecto del cliente')
            ->assertDontSee('Proyecto de otro');
    }

    /** Desde el 27/11/2026 el creador sí crea proyectos: es parte de su trabajo. */
    public function test_el_creador_crea_proyectos(): void
    {
        $cliente = Client::factory()->create();

        Livewire::actingAs($this->usuario('creador'))
            ->test(Form::class)
            ->call('crear')
            ->set('client_id', $cliente->id)
            ->set('name', 'Manual del creador')
            ->call('guardar')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('projects', ['name' => 'Manual del creador']);
    }

    /** Lo que decide sigue siendo el permiso, no el rol. */
    public function test_un_rol_sin_el_permiso_no_crea_proyectos(): void
    {
        $usuario = $this->usuario('creador');
        Role::findByName('creador', 'web')->syncPermissions(['proyectos.ver']);

        Livewire::actingAs($usuario->fresh())
            ->test(Form::class)
            ->call('crear')
            ->assertForbidden();
    }

    public function test_la_tabla_filtra_por_tipo_y_por_estado(): void
    {
        $admin = $this->usuario('admin');
        Project::factory()->create(['name' => 'Manual en edicion', 'type' => 'manual', 'status' => 'en_edicion']);
        Project::factory()->create(['name' => 'Guia entregada', 'type' => 'guia', 'status' => 'entregado']);

        Livewire::actingAs($admin)->test(Table::class)
            ->set('filterComponents.estado', 'entregado')
            ->assertSee('Guia entregada')
            ->assertDontSee('Manual en edicion');

        Livewire::actingAs($admin)->test(Table::class)
            ->set('filterComponents.tipo', 'manual')
            ->assertSee('Manual en edicion')
            ->assertDontSee('Guia entregada');
    }

    public function test_la_ficha_del_cliente_le_cuenta_al_creador_todos_los_proyectos(): void
    {
        $creador = $this->usuario('creador');
        $cliente = Client::factory()->create(['name' => 'Cliente Compartido']);

        $suyo = Project::factory()->create(['client_id' => $cliente->id, 'name' => 'Proyecto Propio']);
        $suyo->creators()->attach($creador);
        Project::factory()->create(['client_id' => $cliente->id, 'name' => 'Proyecto De Otra Persona']);

        $this->actingAs($creador)->get(route('admin.clients.show', $cliente->slug))
            ->assertOk()
            ->assertSee('Proyectos de este cliente')
            ->assertSeeInOrder(['Proyectos de este cliente', '2'])
            ->assertSee('Proyecto De Otra Persona');
    }

    public function test_las_pestanas_cuentan_por_estado_y_filtran(): void
    {
        $admin = $this->usuario('admin');
        Project::factory()->count(2)->create(['status' => 'en_edicion']);
        Project::factory()->create(['name' => 'Ya Entregado', 'status' => 'entregado']);

        $tabla = Livewire::actingAs($admin)->test(Table::class);

        $this->assertSame(['' => 3, 'en_edicion' => 2, 'listo' => 0, 'entregado' => 1], $tabla->instance()->conteoPorEstado());

        $tabla->call('verEstado', 'entregado')
            ->assertSee('Ya Entregado')
            ->assertSet('filterComponents.estado', 'entregado')
            ->call('verEstado', '')
            ->assertSet('filterComponents.estado', null);
    }

    public function test_el_filtro_por_cliente_le_ofrece_al_creador_todos_los_clientes(): void
    {
        $creador = $this->usuario('creador');
        $suyo = Client::factory()->create(['name' => 'Cliente Suyo']);
        $otro = Client::factory()->create(['name' => 'Cliente De Otra Persona']);
        Project::factory()->create(['client_id' => $suyo->id])->creators()->attach($creador);
        Project::factory()->create(['client_id' => $otro->id]);

        $opciones = collect(Livewire::actingAs($creador)->test(Table::class)->instance()->filters())
            ->first(fn ($f) => $f->getKey() === 'cliente')->getOptions();

        $this->assertContains('Cliente Suyo', $opciones);
        $this->assertContains('Cliente De Otra Persona', $opciones);
    }

    /** Taller compartido: las cifras son de todo, no de lo asignado. */
    public function test_las_cifras_de_proyectos_cuentan_todo(): void
    {
        $creador = $this->usuario('creador');
        Project::factory()->create(['status' => 'entregado'])->creators()->attach($creador);
        Project::factory()->count(3)->create(['status' => 'en_edicion']);

        Livewire::actingAs($creador)->test(\App\Livewire\Projects\Resumen::class)
            ->assertViewHas('total', 4)
            ->assertViewHas('entregados', 1)
            ->assertViewHas('enEdicion', 3);
    }
}
