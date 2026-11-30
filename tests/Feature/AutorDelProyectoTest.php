<?php

namespace Tests\Feature;

use App\Livewire\Projects\Form;
use App\Livewire\Projects\Table;
use App\Models\Client;
use App\Models\Project;
use App\Models\User;
use App\Services\Duplicar\Duplicador;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Quién creó cada proyecto.
 *
 * Con el taller compartido —todos ven todo— la primera pregunta al mirar la
 * lista es quién hizo qué. Hasta ahora no se guardaba en ningún lado.
 *
 * Son dos datos distintos y conviene no confundirlos: el **autor** no
 * cambia nunca, y los **asignados** son quienes pueden trabajarlo ahora. El
 * autor no tiene por qué estar entre ellos.
 */
class AutorDelProyectoTest extends TestCase
{
    use RefreshDatabase;

    private function usuario(string $rol = 'admin', ?string $nombre = null): User
    {
        $this->seed(RolesSeeder::class);

        return User::factory()->create($nombre ? ['name' => $nombre] : [])->assignRole($rol);
    }

    public function test_el_proyecto_nuevo_guarda_quien_lo_creo(): void
    {
        $autor = $this->usuario('admin', 'Alberto Ramírez');
        $cliente = Client::factory()->create();

        Livewire::actingAs($autor)
            ->test(Form::class)
            ->call('crear')
            ->set('client_id', $cliente->id)
            ->set('name', 'Guía nueva')
            ->set('conEjemplo', false)
            ->call('guardar')
            ->assertHasNoErrors();

        $proyecto = Project::firstWhere('name', 'Guía nueva');

        $this->assertTrue($autor->is($proyecto->autor));
    }

    /** Editar lo de otro no te vuelve su autor. */
    public function test_editar_un_proyecto_ajeno_no_cambia_el_autor(): void
    {
        $autor = $this->usuario('admin', 'Quien lo hizo');
        $otro = User::factory()->create(['name' => 'Quien lo edita'])->assignRole('admin');

        $proyecto = Project::factory()->create(['created_by' => $autor->id]);

        Livewire::actingAs($otro)
            ->test(Form::class)
            ->call('editar', $proyecto->id)
            ->set('name', 'Renombrado')
            ->call('guardar')
            ->assertHasNoErrors();

        $this->assertTrue($autor->is($proyecto->fresh()->autor));
    }

    /** La copia la hizo quien duplicó, no quien escribió el original. */
    public function test_al_duplicar_el_autor_es_quien_duplica(): void
    {
        $original = $this->usuario('admin', 'El original');
        $copiona = User::factory()->create(['name' => 'El que duplica']);

        $proyecto = Project::factory()->create(['created_by' => $original->id]);

        $copia = app(Duplicador::class)->proyecto($proyecto, ['name' => 'Copia'], $copiona->id);

        $this->assertTrue($copiona->is($copia->autor));
        $this->assertTrue($original->is($proyecto->fresh()->autor), 'El original no se toca.');
    }

    /** Dar de baja a alguien no se lleva por delante sus proyectos. */
    public function test_si_el_usuario_se_da_de_baja_el_proyecto_queda_sin_autor(): void
    {
        $autor = $this->usuario('admin', 'Se va');
        $proyecto = Project::factory()->create(['created_by' => $autor->id]);

        $autor->delete();

        $proyecto = $proyecto->fresh();

        $this->assertNotNull($proyecto, 'El proyecto no se borra con su autor.');
        $this->assertNull($proyecto->autor);
    }

    public function test_la_tabla_muestra_el_autor_y_los_asignados(): void
    {
        $autor = $this->usuario('admin', 'Alberto Ramírez');
        $asignado = User::factory()->create(['name' => 'Fernanda Soto']);

        $proyecto = Project::factory()->create([
            'name' => 'Guía de telefonía',
            'created_by' => $autor->id,
        ]);
        $proyecto->creators()->sync([$asignado->id]);

        Livewire::actingAs($autor)
            ->test(Table::class)
            // Dos columnas, no una: el creador y quienes colaboran.
            ->assertSee('Creador')
            ->assertSee('Colaboradores')
            ->assertSee('Alberto Ramírez')
            // Las iniciales del asignado, con su nombre completo en el title.
            ->assertSee('Fernanda Soto');
    }

    /**
     * Los proyectos anteriores a este cambio no tienen autor, y eso se dice
     * en vez de adivinarlo: una suposición presentada como un hecho sería
     * peor que el hueco.
     */
    /**
     * Si el autor además está asignado, no sale dos veces: arriba ya está.
     * Repetirlo haría pensar que son dos personas distintas.
     */
    public function test_el_autor_no_se_repite_entre_los_colaboradores(): void
    {
        $autor = $this->usuario('admin', 'Alberto Ramírez');
        $otro = User::factory()->create(['name' => 'Fernanda Soto']);

        $proyecto = Project::factory()->create(['created_by' => $autor->id]);
        $proyecto->creators()->sync([$autor->id, $otro->id]);

        $html = Livewire::actingAs($autor)->test(Table::class)->html();

        // Cada insignia lleva su rótulo en el «title»: eso es lo que
        // distingue sin ambigüedad en qué grupo salió cada quien.
        $this->assertStringContainsString('Creó este proyecto: Alberto Ramírez', $html);
        $this->assertStringNotContainsString('Colabora: Alberto Ramírez', $html);
        $this->assertStringContainsString('Colabora: Fernanda Soto', $html);
    }

    public function test_un_proyecto_sin_autor_se_muestra_como_sin_registrar(): void
    {
        Project::factory()->create(['name' => 'De antes', 'created_by' => null]);

        Livewire::actingAs($this->usuario('admin'))
            ->test(Table::class)
            ->assertSee('Sin registrar')
            ->assertSee('Sin colaboradores');
    }
}
