<?php

namespace Tests\Feature;

use App\Enums\BuildStatus;
use App\Jobs\ConstruirPaquete;
use App\Livewire\Paquete\Constructor as ConstructorPanel;
use App\Models\Build;
use App\Models\Client;
use App\Models\Media;
use App\Models\Page;
use App\Models\Project;
use App\Models\Section;
use App\Models\User;
use App\Services\Paquete\ArmadorDePaquete;
use App\Services\Paquete\ConstructorDePaquete;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use RuntimeException;
use Tests\TestCase;

/**
 * Lo que el cliente recibe cuando tiene varios documentos: un solo archivo
 * que abre con doble clic y en el que puede moverse por todo.
 */
class PaqueteDelClienteTest extends TestCase
{
    use RefreshDatabase;

    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==';

    private function usuario(string $rol): User
    {
        $this->seed(RolesSeeder::class);

        return User::factory()->create()->assignRole($rol);
    }

    private function documento(Client $cliente, string $nombre, string $pagina, bool $conImagen = false): Project
    {
        $proyecto = Project::factory()->create(['client_id' => $cliente->id, 'name' => $nombre]);
        $seccion = Section::factory()->create(['project_id' => $proyecto->id]);

        $cuerpo = "## Pasos\n1. Hacer algo en {$nombre}.\n";

        if ($conImagen) {
            Storage::disk('public')->put("proyectos/{$proyecto->id}.png", base64_decode(self::PNG));

            Media::factory()->create([
                'project_id' => $proyecto->id,
                'path' => 'imagenes/captura.png',
                'disk_path' => "proyectos/{$proyecto->id}.png",
                'mime' => 'image/png',
            ]);

            $cuerpo = "![Captura](imagenes/captura.png)\n".$cuerpo;
        }

        Page::factory()->create([
            'section_id' => $seccion->id,
            'title' => $pagina,
            'body_md' => $cuerpo,
        ]);

        return $proyecto;
    }

    private function clienteConTres(): Client
    {
        Storage::fake('public');
        Storage::fake('builds');

        $cliente = Client::factory()->create(['name' => 'UACM']);

        $this->documento($cliente, 'Guía de Telefonía', 'Dar de alta un usuario', true);
        $this->documento($cliente, 'Uso de los teléfonos', 'Transferir una llamada');
        $this->documento($cliente, 'Manual de la PBX', 'Crear una troncal');

        return $cliente;
    }

    private function contenido(Build $build): string
    {
        return Storage::disk('builds')->get($build->disk_path);
    }

    /** @return array<string, mixed> */
    private function datosDe(string $html): array
    {
        preg_match('#<script type="application/json" id="datos-documento">(.*?)</script>#s', $html, $partes);

        $this->assertNotEmpty($partes, 'El paquete no trae sus datos.');

        return json_decode($partes[1], true, 512, JSON_THROW_ON_ERROR);
    }

    public function test_el_paquete_reune_los_documentos_elegidos(): void
    {
        $cliente = $this->clienteConTres();

        $paquete = app(ArmadorDePaquete::class)->armar(
            $cliente,
            Project::where('client_id', $cliente->id)->orderBy('name')->get()->all()
        );

        $this->assertSame(3, $paquete->totalDocumentos());
        $this->assertSame(3, $paquete->totalPaginas());
        $this->assertSame('UACM', $paquete->titulo());

        $nombres = array_column($paquete->datos()['documentos'], 'nombre');

        $this->assertSame(['Guía de Telefonía', 'Manual de la PBX', 'Uso de los teléfonos'], $nombres);
    }

    public function test_un_documento_sin_nada_publicado_queda_fuera_y_se_avisa(): void
    {
        $cliente = $this->clienteConTres();

        $vacio = Project::factory()->create(['client_id' => $cliente->id, 'name' => 'Manual a medias']);
        Section::factory()->create(['project_id' => $vacio->id]);

        $paquete = app(ArmadorDePaquete::class)->armar(
            $cliente,
            Project::where('client_id', $cliente->id)->get()->all()
        );

        $this->assertSame(3, $paquete->totalDocumentos());
        $this->assertStringContainsString('Manual a medias', implode("\n", $paquete->avisos));
    }

    public function test_el_archivo_se_abre_sin_red_y_trae_todo_dentro(): void
    {
        $cliente = $this->clienteConTres();

        $build = app(ConstructorDePaquete::class)->construir(
            $cliente,
            Project::where('client_id', $cliente->id)->get()->all()
        );

        $html = $this->contenido($build);

        $this->assertStringContainsString('<!DOCTYPE html>', $html);
        $this->assertStringNotContainsString('<link ', $html);
        $this->assertStringNotContainsString('<script src=', $html);
        $this->assertStringNotContainsString('src="/storage', $html);

        $datos = $this->datosDe($html);

        $this->assertCount(3, $datos['documentos']);
        $this->assertFalse($datos['vista_previa']);

        // La imagen del primer documento viaja incrustada. Se revisa el HTML
        // tal cual: al volver a codificarlo en JSON las barras se escapan.
        $conImagen = collect($datos['documentos'])
            ->flatMap(fn (array $d) => collect($d['secciones'])->flatMap(fn (array $s) => array_column($s['paginas'], 'html')))
            ->implode("\n");

        $this->assertStringContainsString('src="data:image/png;base64,', $conImagen);
    }

    public function test_cada_documento_conserva_sus_secciones_y_paginas(): void
    {
        $cliente = $this->clienteConTres();

        $build = app(ConstructorDePaquete::class)->construir(
            $cliente,
            Project::where('client_id', $cliente->id)->orderBy('name')->get()->all()
        );

        $datos = $this->datosDe($this->contenido($build));

        foreach ($datos['documentos'] as $documento) {
            $this->assertNotEmpty($documento['id'], 'Cada documento necesita su identificador para navegar.');
            $this->assertNotEmpty($documento['secciones']);
            $this->assertSame(1, $documento['paginas']);
        }

        $titulos = collect($datos['documentos'])
            ->flatMap(fn ($d) => collect($d['secciones'])->flatMap(fn ($s) => array_column($s['paginas'], 'titulo')))
            ->all();

        $this->assertContains('Dar de alta un usuario', $titulos);
        $this->assertContains('Crear una troncal', $titulos);
    }

    public function test_los_borradores_tampoco_salen_en_el_paquete(): void
    {
        $cliente = $this->clienteConTres();
        $proyecto = Project::where('client_id', $cliente->id)->first();

        Page::factory()->borrador()->create([
            'section_id' => $proyecto->sections()->first()->id,
            'title' => 'Página a medias',
        ]);

        $build = app(ConstructorDePaquete::class)->construir($cliente, [$proyecto]);

        $this->assertStringNotContainsString('Página a medias', $this->contenido($build));
    }

    public function test_sin_documentos_con_contenido_no_se_construye(): void
    {
        Storage::fake('builds');

        $cliente = Client::factory()->create();
        $vacio = Project::factory()->create(['client_id' => $cliente->id]);
        Section::factory()->create(['project_id' => $vacio->id]);

        $this->expectException(RuntimeException::class);

        app(ConstructorDePaquete::class)->construir($cliente, [$vacio]);
    }

    public function test_la_construccion_queda_registrada_y_dice_que_lleva(): void
    {
        $cliente = $this->clienteConTres();
        $admin = $this->usuario('admin');

        $build = app(ConstructorDePaquete::class)->construir(
            $cliente,
            Project::where('client_id', $cliente->id)->get()->all(),
            false,
            $admin
        );

        $this->assertTrue($build->estaLista());
        $this->assertSame($admin->id, $build->user_id);
        $this->assertSame(3, $build->pages_count);
        $this->assertStringContainsString('uacm', $build->filename);
        $this->assertStringContainsString('Paquete de 3 documento(s)', implode("\n", $build->avisos()));
    }

    public function test_el_admin_construye_el_paquete_desde_la_ficha_del_cliente(): void
    {
        $cliente = $this->clienteConTres();

        Livewire::actingAs($this->usuario('admin'))
            ->test(ConstructorPanel::class, ['client' => $cliente])
            ->dispatch('paquete-abrir')
            ->assertSet('abierto', true)
            ->assertCount('elegidos', 3)
            ->call('construir');

        $this->assertSame(1, Build::count());
    }

    public function test_el_paquete_se_manda_a_la_cola_con_los_documentos_elegidos(): void
    {
        Queue::fake();

        $cliente = $this->clienteConTres();
        $proyectos = Project::where('client_id', $cliente->id)->orderBy('name')->pluck('id')->all();

        Livewire::actingAs($this->usuario('admin'))
            ->test(ConstructorPanel::class, ['client' => $cliente])
            ->dispatch('paquete-abrir')
            ->call('construir');

        $construccion = Build::firstOrFail();

        $this->assertSame(BuildStatus::EnCola, $construccion->status);

        Queue::assertPushed(
            ConstruirPaquete::class,
            fn (ConstruirPaquete $trabajo) => $trabajo->construccion->is($construccion)
                && $trabajo->proyectos === $proyectos
        );
    }

    public function test_el_trabajo_del_paquete_llena_la_misma_fila(): void
    {
        $cliente = $this->clienteConTres();

        $construccion = app(ConstructorDePaquete::class)->encolar(
            $cliente,
            Project::where('client_id', $cliente->id)->orderBy('name')->get()->all(),
            quien: $this->usuario('admin'),
        );

        $this->assertSame(1, Build::count(), 'La fila de la cola y la del resultado son la misma.');
        $this->assertTrue($construccion->fresh()->estaLista());
    }

    /** Taller compartido: el paquete le ofrece al creador todos los del cliente. */
    public function test_el_creador_ve_todos_los_documentos_del_cliente_en_el_paquete(): void
    {
        $cliente = $this->clienteConTres();
        $creador = $this->usuario('creador');

        $delCliente = Project::where('client_id', $cliente->id)->pluck('id')->all();
        $suyo = Project::where('client_id', $cliente->id)->first();
        $suyo->creators()->attach($creador);

        $componente = Livewire::actingAs($creador)
            ->test(ConstructorPanel::class, ['client' => $cliente])
            ->dispatch('paquete-abrir');

        sort($delCliente);
        $elegidos = $componente->get('elegidos');
        sort($elegidos);

        $this->assertSame($delCliente, $elegidos);
        $componente->assertSee($suyo->name);
    }

    public function test_el_paquete_sale_con_el_estilo_que_se_le_pide(): void
    {
        /*
         * El estilo se elige al armar el paquete, no se hereda de nadie: los
         * documentos que entran pueden tener estilos distintos y un solo
         * archivo no puede verse de tres maneras.
         */
        $cliente = $this->clienteConTres();

        $estilo = app(\App\Services\Estilo\CatalogoDeEstilos::class)->resolver('neo-brutalism');

        $build = app(ConstructorDePaquete::class)->construir(
            $cliente,
            Project::where('client_id', $cliente->id)->get()->all(),
            estilo: 'neo-brutalism',
        );

        $this->assertStringContainsString(
            '--primario: '.$estilo->paleta()['primario'].';',
            $this->contenido($build)
        );
    }

    public function test_sin_estilo_pedido_el_paquete_sale_con_el_predeterminado(): void
    {
        $cliente = $this->clienteConTres();

        $build = app(ConstructorDePaquete::class)->construir(
            $cliente,
            Project::where('client_id', $cliente->id)->get()->all()
        );

        $predeterminado = app(\App\Services\Estilo\CatalogoDeEstilos::class)->resolver(null);

        $this->assertStringContainsString(
            '--primario: '.$predeterminado->paleta()['primario'].';',
            $this->contenido($build)
        );
    }
}
