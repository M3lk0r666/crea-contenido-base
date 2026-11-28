<?php

namespace Tests\Feature;

use App\Livewire\Content\Capturas;
use App\Models\Media;
use App\Models\Page;
use App\Models\Project;
use App\Models\Section;
use App\Models\User;
use App\Services\Media\BibliotecaDeMedios;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;
use Spatie\Permission\Models\Role;

/**
 * El cajón de capturas, al lado del editor.
 *
 * Lo que se cuida aquí: que no consulte nada mientras está cerrado, que
 * mande la sintaxis al editor en lugar de escribir por su cuenta, y que
 * nadie alcance las capturas de otro proyecto.
 */
class CapturasTest extends TestCase
{
    use RefreshDatabase;

    private function usuario(string $rol): User
    {
        $this->seed(RolesSeeder::class);

        return User::factory()->create()->assignRole($rol);
    }

    private function pagina(): Page
    {
        $proyecto = Project::factory()->create();
        $seccion = Section::factory()->create(['project_id' => $proyecto->id, 'slug' => 'zoom']);

        return Page::factory()->create(['section_id' => $seccion->id, 'body_md' => '']);
    }

    private function captura(Page $pagina, string $nombre = 'ejemplo.png'): Media
    {
        return Media::factory()->create([
            'project_id' => $pagina->section->project_id,
            'path' => 'imagenes/zoom/'.$nombre,
            'original_name' => $nombre,
        ]);
    }

    public function test_cerrado_no_dibuja_ni_consulta_las_capturas(): void
    {
        $pagina = $this->pagina();
        $this->captura($pagina, 'alta-usuario.png');

        Livewire::actingAs($this->usuario('admin'))
            ->test(Capturas::class, ['page' => $pagina])
            ->assertSet('abierto', false)
            ->assertDontSee('alta-usuario.png');
    }

    public function test_se_abre_con_el_evento_del_editor(): void
    {
        $pagina = $this->pagina();
        $this->captura($pagina, 'alta-usuario.png');

        Livewire::actingAs($this->usuario('admin'))
            ->test(Capturas::class, ['page' => $pagina])
            ->dispatch('capturas-abrir')
            ->assertSet('abierto', true)
            ->assertSee('alta-usuario.png')
            ->assertSee('Capturas del proyecto');
    }

    public function test_insertar_manda_la_sintaxis_al_editor_sin_cerrar_el_cajon(): void
    {
        $pagina = $this->pagina();
        $medio = $this->captura($pagina);

        // Se quedan insertando varias seguidas: cerrar en cada clic estorbaría.
        Livewire::actingAs($this->usuario('admin'))
            ->test(Capturas::class, ['page' => $pagina])
            ->dispatch('capturas-abrir')
            ->call('insertar', $medio->id)
            ->assertDispatched('insertar-en-editor')
            ->assertSet('abierto', true);
    }

    public function test_no_muestra_ni_toca_las_capturas_de_otro_proyecto(): void
    {
        $pagina = $this->pagina();
        $propia = $this->captura($pagina, 'propia.png');

        $ajena = Media::factory()->create([
            'project_id' => Project::factory()->create()->id,
            'path' => 'imagenes/otro/ajena.png',
        ]);

        $cajon = Livewire::actingAs($this->usuario('admin'))
            ->test(Capturas::class, ['page' => $pagina])
            ->dispatch('capturas-abrir')
            ->assertSee('propia.png')
            ->assertDontSee('ajena.png');

        try {
            $cajon->call('eliminarMedio', $ajena->id);
            $this->fail('Se dejó borrar una captura de otro proyecto.');
        } catch (\Throwable $error) {
            // Da igual cómo se queje: lo que importa es que siga ahí.
        }

        $this->assertDatabaseHas('media', ['id' => $ajena->id]);
        $this->assertDatabaseHas('media', ['id' => $propia->id]);
    }

    public function test_busca_por_nombre(): void
    {
        $pagina = $this->pagina();
        $this->captura($pagina, 'alta-usuario.png');
        $this->captura($pagina, 'transferir-llamada.png');

        Livewire::actingAs($this->usuario('admin'))
            ->test(Capturas::class, ['page' => $pagina])
            ->dispatch('capturas-abrir')
            ->set('buscar', 'transferir')
            ->assertSee('transferir-llamada.png')
            ->assertDontSee('alta-usuario.png');
    }

    public function test_subir_una_captura_la_deja_lista_para_insertar(): void
    {
        Storage::fake('public');

        $pagina = $this->pagina();

        Livewire::actingAs($this->usuario('admin'))
            ->test(Capturas::class, ['page' => $pagina])
            ->dispatch('capturas-abrir')
            ->set('archivos', [UploadedFile::fake()->image('paso-3.png', 800, 600)])
            ->assertHasNoErrors()
            ->assertSee('paso-3.png');

        $this->assertDatabaseHas('media', [
            'project_id' => $pagina->section->project_id,
            'path' => 'imagenes/zoom/paso-3.png',
        ]);
    }

    /** Taller compartido: sube capturas aunque el proyecto no sea suyo. */
    public function test_el_creador_sube_capturas_de_cualquier_proyecto(): void
    {
        Storage::fake('public');

        $pagina = $this->pagina();

        Livewire::actingAs($this->usuario('creador'))
            ->test(Capturas::class, ['page' => $pagina])
            ->dispatch('capturas-abrir')
            ->set('archivos', [UploadedFile::fake()->image('paso.png')])
            ->assertHasNoErrors();
    }

    /** Lo que decide es el permiso. */
    public function test_un_rol_sin_el_permiso_de_editar_no_sube_capturas(): void
    {
        Storage::fake('public');

        $pagina = $this->pagina();
        $usuario = $this->usuario('creador');
        Role::findByName('creador', 'web')->syncPermissions(['proyectos.ver', 'contenido.ver']);

        Livewire::actingAs($usuario->fresh())
            ->test(Capturas::class, ['page' => $pagina])
            ->dispatch('capturas-abrir')
            ->set('archivos', [UploadedFile::fake()->image('paso.png')])
            ->assertForbidden();
    }

    public function test_el_creador_asignado_si_las_borra(): void
    {
        Storage::fake('public');

        $pagina = $this->pagina();
        $creador = $this->usuario('creador');
        $creador->projects()->attach($pagina->section->project);

        $medio = app(BibliotecaDeMedios::class)->guardar(
            $pagina->section->project,
            UploadedFile::fake()->image('vieja.png'),
            'zoom'
        );

        Livewire::actingAs($creador)
            ->test(Capturas::class, ['page' => $pagina])
            ->dispatch('capturas-abrir')
            ->call('eliminarMedio', $medio->id);

        $this->assertDatabaseMissing('media', ['id' => $medio->id]);
    }
}
