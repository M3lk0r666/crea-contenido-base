<?php

namespace Tests\Feature;

use App\Livewire\Import\DesdeWord;
use App\Models\Client;
use App\Models\Project;
use App\Models\User;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Testing\File as ArchivoSubido;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\ArmaDocumentosDeWord;
use Tests\TestCase;
use Spatie\Permission\Models\Role;

/**
 * Importar una guía de Word desde el portal.
 *
 * Es el mismo circuito de los comandos, así que aquí no se vuelve a probar
 * lo que ya cubren ValidarWordTest y ConvertirWordTest: lo que importa es
 * que la pantalla enseñe el árbol antes de tocar nada, que se niegue si el
 * documento tiene errores y que al final exista el proyecto.
 */
class ImportarWordPortalTest extends TestCase
{
    use ArmaDocumentosDeWord;
    use RefreshDatabase;

    /** Lo que ya había en storage/app/importar antes de la prueba. @var array<int, string> */
    private array $carpetasPrevias = [];

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        // El disco de los archivos temporales de Livewire: sin falsearlo, cada
        // corrida dejaría las subidas en storage/app.
        Storage::fake('local');
        $this->seed(RolesSeeder::class);
        $this->prepararCarpetaDeWord();
        $this->carpetasPrevias = $this->carpetasDeImportacion();
    }

    protected function tearDown(): void
    {
        /*
         * La carpeta intermedia se escribe con storage_path(), no con un disco,
         * así que Storage::fake no la alcanza: hay que borrar a mano lo que la
         * prueba haya dejado ahí.
         */
        foreach (array_diff($this->carpetasDeImportacion(), $this->carpetasPrevias) as $sobrante) {
            File::deleteDirectory($sobrante);
        }

        $this->limpiarCarpetaDeWord();
        parent::tearDown();
    }

    /** @return array<int, string> */
    private function carpetasDeImportacion(): array
    {
        return glob(storage_path('app/importar/*'), GLOB_ONLYDIR) ?: [];
    }

    private function admin(): User
    {
        return User::factory()->create()->assignRole('admin');
    }

    /**
     * Un .docx de verdad, envuelto como lo que Livewire espera en las pruebas.
     *
     * Tiene que ser Illuminate\Http\Testing\File y no UploadedFile: el ayudante
     * de subida de Livewire lee $archivo->name, y esa propiedad solo existe en
     * el primero.
     */
    private function subida(array $parrafos, string $nombre = 'guia'): ArchivoSubido
    {
        return new ArchivoSubido($nombre.'.docx', fopen($this->docx($parrafos, $nombre), 'r'));
    }

    private function buena(): array
    {
        return [
            ['Ttulo', 'Guía de telefonía'],
            ['Ttulo1', 'Zoom Phone'],
            ['Ttulo2', 'Dar de alta un usuario'],
            ['Normal', 'Invitar a un usuario por correo.'],
            ['ListaNumerada', 'Abrir el portal.'],
        ];
    }

    public function test_muestra_el_arbol_en_cuanto_se_sube_el_documento(): void
    {
        Livewire::actingAs($this->admin())
            ->test(DesdeWord::class)
            ->set('archivo', $this->subida($this->buena()))
            ->assertSet('revision.sirve', true)
            ->assertSet('revision.titulo', 'Guía de telefonía')
            ->assertSee('Zoom Phone')
            ->assertSee('Dar de alta un usuario');
    }

    public function test_un_archivo_que_no_es_docx_se_rechaza_con_un_mensaje_claro(): void
    {
        $falso = UploadedFile::fake()->create('guia.pdf', 10);

        Livewire::actingAs($this->admin())
            ->test(DesdeWord::class)
            ->set('archivo', $falso)
            ->assertSet('revision', null)
            ->assertSee('.docx');
    }

    public function test_no_importa_si_el_documento_tiene_errores(): void
    {
        $cliente = Client::factory()->create();

        Livewire::actingAs($this->admin())
            ->test(DesdeWord::class)
            ->set('clientId', $cliente->id)
            ->set('archivo', $this->subida([['Ttulo1', 'Sección'], ['Ttulo1', '']], 'mala'))
            ->assertSet('revision.sirve', false)
            ->call('importar')
            ->assertSet('resultado', null);

        $this->assertSame(0, Project::count());
    }

    public function test_pide_el_cliente_antes_de_importar(): void
    {
        Livewire::actingAs($this->admin())
            ->test(DesdeWord::class)
            ->set('archivo', $this->subida($this->buena()))
            ->call('importar')
            ->assertHasErrors(['clientId' => 'required']);

        $this->assertSame(0, Project::count());
    }

    public function test_importa_y_deja_el_proyecto_con_sus_paginas(): void
    {
        $cliente = Client::factory()->create();
        $creador = User::factory()->create()->assignRole('creador');

        Livewire::actingAs($this->admin())
            ->test(DesdeWord::class)
            ->set('clientId', $cliente->id)
            ->set('creadores', [$creador->id])
            ->set('archivo', $this->subida($this->buena()))
            ->call('importar')
            ->assertSet('resultado.paginas', 1)
            ->assertSet('resultado.nombre', 'Guía de telefonía');

        $proyecto = Project::firstWhere('client_id', $cliente->id);

        $this->assertNotNull($proyecto);
        $this->assertSame('Guía de telefonía', $proyecto->name);
        $this->assertSame(1, $proyecto->sections()->count());
        $this->assertTrue($proyecto->creators->contains($creador));
    }

    /**
     * T-41 (6.6.6.1): sin estilo «Título», el proyecto se llamaba como el
     * temporal de Livewire («aB3…-meta…-») y ese nombre pasaba a la sección,
     * a su identificador y a la referencia interna de cada página.
     */
    public function test_sin_titulo_el_proyecto_toma_el_nombre_original_del_documento(): void
    {
        $cliente = Client::factory()->create();
        $sinTitulo = [
            ['Ttulo1', 'Subir el archivo'],
            ['Normal', 'Paso uno.'],
            ['Ttulo1', 'Revisar el resultado'],
            ['Normal', 'Paso dos.'],
        ];

        Livewire::actingAs($this->admin())
            ->test(DesdeWord::class)
            ->set('clientId', $cliente->id)
            ->set('archivo', $this->subida($sinTitulo, 'Subir certificados ñandú'))
            ->assertSet('revision.titulo', 'Subir certificados ñandú')
            ->assertSet('revision.tituloPropio', false)
            ->call('importar')
            ->assertSet('resultado.nombre', 'Subir certificados ñandú');

        $proyecto = Project::firstWhere('client_id', $cliente->id);
        $this->assertSame('subir-certificados-nandu', $proyecto->slug);

        $seccion = $proyecto->sections()->first();
        $this->assertSame('Subir certificados ñandú', $seccion->name);
        $this->assertSame('subir-certificados-nandu', $seccion->slug);

        foreach ($proyecto->sections()->with('pages')->get()->flatMap->pages as $pagina) {
            $this->assertStringNotContainsString('meta', $pagina->referencia());
            $this->assertStringStartsWith('subir-certificados-nandu/', $pagina->referencia());
        }
    }

    /**
     * La pantalla dice «entra como un proyecto nuevo»: importar dos veces el
     * mismo documento crea otro proyecto con identificador libre, no pisa el
     * primero (antes lo actualizaba sin avisar; T-41).
     */
    public function test_importar_dos_veces_el_mismo_documento_crea_otro_proyecto(): void
    {
        $cliente = Client::factory()->create();

        foreach ([1, 2] as $vez) {
            Livewire::actingAs($this->admin())
                ->test(DesdeWord::class)
                ->set('clientId', $cliente->id)
                ->set('archivo', $this->subida($this->buena()))
                ->call('importar')
                ->assertSet('resultado.nombre', 'Guía de telefonía');
        }

        $this->assertSame(
            ['guia-de-telefonia', 'guia-de-telefonia-2'],
            Project::where('client_id', $cliente->id)->orderBy('id')->pluck('slug')->all()
        );
    }

    /**
      * Desde el 27/11/2026 el creador sí importa: el permiso lo trae su rol.
      * Lo que se prueba aquí es que el candado sigue siendo el permiso.
      */
    public function test_quien_no_puede_crear_proyectos_no_abre_la_pantalla(): void
    {
        $usuario = User::factory()->create()->assignRole('creador');
        Role::findByName('creador', 'web')->syncPermissions(['proyectos.ver']);

        Livewire::actingAs($usuario->fresh())
            ->test(DesdeWord::class)
            ->call('abrir')
            ->assertForbidden();
    }

    public function test_el_creador_si_abre_la_pantalla_de_importar(): void
    {
        $creador = User::factory()->create()->assignRole('creador');

        Livewire::actingAs($creador)
            ->test(DesdeWord::class)
            ->call('abrir')
            ->assertHasNoErrors();
    }
}
