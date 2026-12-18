<?php

namespace Tests\Feature;

use App\Livewire\Content\ComentariosPagina;
use App\Livewire\Content\HistorialPagina;
use App\Livewire\Content\PageEditor;
use App\Models\Page;
use App\Models\PageComment;
use App\Models\PageVersion;
use App\Models\Project;
use App\Models\Section;
use App\Models\User;
use App\Services\Historial\Diferencias;
use App\Services\Historial\HistorialDePaginas;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;
use Spatie\Permission\Models\Role;

/**
 * Fase 6B: poder ver qué cambió, volver atrás y dejar dicho lo que falta.
 */
class HistorialYComentariosTest extends TestCase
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
        $seccion = Section::factory()->create(['project_id' => $proyecto->id]);

        return Page::factory()->create([
            'section_id' => $seccion->id,
            'body_md' => "## Pasos\n1. Abrir el portal.\n2. Guardar.\n",
        ]);
    }

    public function test_al_cambiar_el_contenido_se_guarda_como_estaba(): void
    {
        $pagina = $this->pagina();
        $original = $pagina->body_md;
        $usuario = $this->usuario('admin');

        Livewire::actingAs($usuario)
            ->test(PageEditor::class, ['page' => $pagina])
            ->set('body_md', "## Pasos\n1. Abrir el portal de administración.\n2. Guardar.\n")
            ->call('guardar');

        $version = PageVersion::where('page_id', $pagina->id)->first();

        $this->assertNotNull($version);
        $this->assertSame($original, $version->body_md, 'Se archiva lo anterior, no lo nuevo.');
        $this->assertSame($usuario->id, $version->user_id);
    }

    public function test_guardar_sin_cambiar_nada_no_llena_el_historial(): void
    {
        $pagina = $this->pagina();

        $componente = Livewire::actingAs($this->usuario('admin'))
            ->test(PageEditor::class, ['page' => $pagina]);

        $componente->call('guardar');
        $componente->call('guardar');

        $this->assertSame(0, PageVersion::where('page_id', $pagina->id)->count());
    }

    public function test_solo_se_conservan_las_ultimas_versiones(): void
    {
        $pagina = $this->pagina();
        $historial = app(HistorialDePaginas::class);

        for ($i = 1; $i <= HistorialDePaginas::MAXIMO + 5; $i++) {
            $historial->registrar($pagina, ['body_md' => "contenido {$i}"]);
            $pagina->update(['body_md' => "contenido {$i}"]);
        }

        $this->assertSame(
            HistorialDePaginas::MAXIMO,
            PageVersion::where('page_id', $pagina->id)->count()
        );
    }

    public function test_restaurar_devuelve_el_contenido_y_archiva_lo_que_habia(): void
    {
        $pagina = $this->pagina();
        $original = $pagina->body_md;
        $historial = app(HistorialDePaginas::class);

        $historial->registrar($pagina, ['body_md' => 'otra cosa']);
        $pagina->update(['body_md' => 'otra cosa']);

        $version = PageVersion::where('page_id', $pagina->id)->first();

        $historial->restaurar($pagina, $version, $this->usuario('admin')->id);

        $this->assertSame($original, $pagina->fresh()->body_md);

        // Lo que había antes de restaurar también quedó guardado.
        $this->assertSame(
            'otra cosa',
            PageVersion::where('page_id', $pagina->id)->latest('id')->first()->body_md
        );
    }

    public function test_la_comparacion_marca_lo_agregado_y_lo_quitado(): void
    {
        $lineas = app(Diferencias::class)->entre(
            "uno\ndos\ntres",
            "uno\ndos cambiado\ntres"
        );

        $tipos = array_column($lineas, 'tipo');

        $this->assertSame(['igual', 'quitada', 'agregada', 'igual'], $tipos);
        $this->assertSame(
            ['agregadas' => 1, 'quitadas' => 1],
            app(Diferencias::class)->resumen("uno\ndos\ntres", "uno\ndos cambiado\ntres")
        );
    }

    public function test_la_comparacion_resumida_deja_fuera_lo_que_no_cambio(): void
    {
        $antes = implode("\n", array_map(fn ($i) => "linea {$i}", range(1, 40)));
        $ahora = str_replace('linea 20', 'linea veinte', $antes);

        $resumidas = app(Diferencias::class)->resumidas($antes, $ahora);

        $this->assertLessThan(12, count($resumidas), 'No debe devolver el texto completo.');
        $this->assertContains('linea veinte', array_column($resumidas, 'texto'));

        // Sin cambios no hay nada que mostrar.
        $this->assertSame([], app(Diferencias::class)->resumidas($antes, $antes));
    }

    public function test_el_historial_se_abre_y_permite_restaurar(): void
    {
        $pagina = $this->pagina();
        $original = $pagina->body_md;

        app(HistorialDePaginas::class)->registrar($pagina, ['body_md' => 'cambiado']);
        $pagina->update(['body_md' => 'cambiado']);

        Livewire::actingAs($this->usuario('admin'))
            ->test(HistorialPagina::class, ['page' => $pagina])
            ->dispatch('historial-abrir')
            ->assertSet('abierto', true)
            ->call('restaurar')
            ->assertDispatched('pagina-restaurada');

        $this->assertSame($original, $pagina->fresh()->body_md);
    }

    public function test_se_deja_una_nota_de_revision(): void
    {
        $pagina = $this->pagina();

        Livewire::actingAs($this->usuario('admin'))
            ->test(ComentariosPagina::class, ['page' => $pagina])
            ->dispatch('comentarios-abrir')
            ->set('nuevo', 'Falta la captura del paso 3.')
            ->call('comentar')
            ->assertHasNoErrors()
            ->assertSet('nuevo', '');

        $this->assertDatabaseHas('page_comments', [
            'page_id' => $pagina->id,
            'body' => 'Falta la captura del paso 3.',
        ]);
    }

    public function test_una_nota_vacia_no_se_guarda(): void
    {
        Livewire::actingAs($this->usuario('admin'))
            ->test(ComentariosPagina::class, ['page' => $this->pagina()])
            ->set('nuevo', '   ')
            ->call('comentar')
            ->assertHasErrors('nuevo');
    }

    public function test_las_notas_se_resuelven_y_se_pueden_reabrir(): void
    {
        $pagina = $this->pagina();
        $admin = $this->usuario('admin');

        $nota = PageComment::create([
            'page_id' => $pagina->id,
            'user_id' => $admin->id,
            'body' => 'Confirmar el rango de extensiones.',
        ]);

        $componente = Livewire::actingAs($admin)
            ->test(ComentariosPagina::class, ['page' => $pagina]);

        $componente->call('resolver', $nota->id);
        $this->assertNotNull($nota->fresh()->resolved_at);

        $componente->call('reabrir', $nota->id);
        $this->assertNull($nota->fresh()->resolved_at);
    }

    public function test_las_notas_resueltas_se_esconden_salvo_que_se_pidan(): void
    {
        $pagina = $this->pagina();
        $admin = $this->usuario('admin');

        PageComment::create(['page_id' => $pagina->id, 'user_id' => $admin->id, 'body' => 'Pendiente de revisar']);
        PageComment::create([
            'page_id' => $pagina->id, 'user_id' => $admin->id,
            'body' => 'Ya quedó resuelta', 'resolved_at' => now(), 'resolved_by' => $admin->id,
        ]);

        Livewire::actingAs($admin)
            ->test(ComentariosPagina::class, ['page' => $pagina])
            ->assertSee('Pendiente de revisar')
            ->assertDontSee('Ya quedó resuelta')
            ->set('verResueltos', true)
            ->assertSee('Ya quedó resuelta');
    }

    public function test_nadie_borra_la_nota_de_otro(): void
    {
        $pagina = $this->pagina();
        $autor = $this->usuario('admin');
        $otro = User::factory()->create()->assignRole('creador');

        $nota = PageComment::create([
            'page_id' => $pagina->id,
            'user_id' => $autor->id,
            'body' => 'Nota del administrador',
        ]);

        Livewire::actingAs($otro)
            ->test(ComentariosPagina::class, ['page' => $pagina])
            ->call('eliminar', $nota->id)
            ->assertForbidden();

        $this->assertDatabaseHas('page_comments', ['id' => $nota->id]);
    }

    /**
     * T-37 (fase 6.6.7): el botón ya no restaura de golpe; primero pregunta.
     * Pedir la confirmación no cambia nada; solo aceptar llama a restaurar().
     */
    public function test_restaurar_pide_confirmacion_y_no_toca_nada_hasta_aceptar(): void
    {
        $pagina = $this->pagina();
        app(HistorialDePaginas::class)->registrar($pagina, ['body_md' => 'cambiado']);
        $pagina->update(['body_md' => 'cambiado']);

        $componente = Livewire::actingAs($this->usuario('admin'))
            ->test(HistorialPagina::class, ['page' => $pagina])
            ->dispatch('historial-abrir')
            ->assertSeeHtml('confirmarRestaurar(')
            ->assertDontSeeHtml('wire:click="restaurar"')
            ->call('confirmarRestaurar', false)
            ->assertNotDispatched('pagina-restaurada')
            ->assertSet('abierto', true)
            ->assertDispatched('wireui:confirm-dialog', function (string $evento, array $datos) {
                $opciones = $datos[0]['options'] ?? $datos['options'] ?? [];

                return ($opciones['accept']['method'] ?? null) === 'restaurar'
                    && str_contains($opciones['description'], 'se reemplazará')
                    && str_contains($opciones['description'], 'historial')
                    && ! str_contains($opciones['description'], 'sin guardar');
            });

        // Cancelar es no llamar a restaurar(): la página sigue igual y sin versiones nuevas.
        $this->assertSame('cambiado', $pagina->fresh()->body_md);
        $this->assertSame(1, PageVersion::where('page_id', $pagina->id)->count());

        // Aceptar usa el mecanismo de siempre y archiva lo que había.
        $componente->call('restaurar')->assertDispatched('pagina-restaurada');
        $this->assertStringContainsString('Abrir el portal', $pagina->fresh()->body_md);
        $this->assertSame(2, PageVersion::where('page_id', $pagina->id)->count());
    }

    public function test_con_cambios_sin_guardar_la_confirmacion_lo_advierte(): void
    {
        $pagina = $this->pagina();
        app(HistorialDePaginas::class)->registrar($pagina, ['body_md' => 'cambiado']);
        $pagina->update(['body_md' => 'cambiado']);

        Livewire::actingAs($this->usuario('admin'))
            ->test(HistorialPagina::class, ['page' => $pagina])
            ->dispatch('historial-abrir')
            ->call('confirmarRestaurar', true)
            ->assertDispatched('wireui:confirm-dialog', function (string $evento, array $datos) {
                $opciones = $datos[0]['options'] ?? $datos['options'] ?? [];

                return str_contains($opciones['description'], 'cambios sin guardar')
                    && str_contains($opciones['description'], 'se perderán')
                    && ($opciones['accept']['color'] ?? null) === 'negative'
                    && ($opciones['accept']['method'] ?? null) === 'restaurar';
            });

        $this->assertSame('cambiado', $pagina->fresh()->body_md);
    }

    public function test_sin_permiso_de_edicion_no_se_pide_restaurar(): void
    {
        $pagina = $this->pagina();
        $version = app(HistorialDePaginas::class)->registrar($pagina, ['body_md' => 'cambiado']);
        $usuario = $this->usuario('creador');
        Role::findByName('creador', 'web')->syncPermissions(['proyectos.ver']);

        Livewire::actingAs($usuario->fresh())
            ->test(HistorialPagina::class, ['page' => $pagina])
            ->set('versionId', $version->id)
            ->call('confirmarRestaurar', false)
            ->assertForbidden();
    }

    /** Lo que decide es el permiso, no tener el proyecto asignado. */
    public function test_un_rol_sin_el_permiso_de_contenido_no_ve_el_historial(): void
    {
        $pagina = $this->pagina();
        $usuario = $this->usuario('creador');
        Role::findByName('creador', 'web')->syncPermissions(['proyectos.ver']);

        Livewire::actingAs($usuario->fresh())
            ->test(HistorialPagina::class, ['page' => $pagina])
            ->dispatch('historial-abrir')
            ->assertForbidden();
    }

    public function test_al_borrar_la_pagina_se_va_su_historial_y_sus_notas(): void
    {
        $pagina = $this->pagina();
        $admin = $this->usuario('admin');

        app(HistorialDePaginas::class)->registrar($pagina, ['body_md' => 'otra cosa']);
        PageComment::create(['page_id' => $pagina->id, 'user_id' => $admin->id, 'body' => 'Nota']);

        $pagina->delete();

        $this->assertSame(0, PageVersion::count());
        $this->assertSame(0, PageComment::count());
    }
}
