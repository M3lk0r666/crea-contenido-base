<?php

namespace Tests\Feature;

use App\Enums\OutputMode;
use App\Models\Client;
use App\Models\Page;
use App\Models\Project;
use App\Models\Section;
use App\Models\User;
use App\Services\Build\ConstructorDeDocumento;
use App\Services\Build\OpcionesDeConstruccion;
use App\Services\Estilo\CatalogoDeEstilos;
use App\Services\Documento\ArmadorDeDocumento;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * El estilo del entregable.
 *
 * Lo que se cuida aquí es la promesa que hace todo esto posible: cambiar de
 * estilo cambia la presentación y nada más. Los datos del documento —las
 * secciones, las páginas, su HTML— son idénticos salgan por donde salgan.
 */
class EstilosTest extends TestCase
{
    use RefreshDatabase;

    private function usuario(string $rol): User
    {
        $this->seed(RolesSeeder::class);

        return User::factory()->create()->assignRole($rol);
    }

    private function proyecto(array $atributos = []): Project
    {
        $proyecto = Project::factory()->create($atributos);
        $seccion = Section::factory()->create(['project_id' => $proyecto->id, 'slug' => 'zoom']);

        Page::factory()->create([
            'section_id' => $seccion->id,
            'title' => 'Dar de alta un usuario',
            'slug' => 'alta-usuario',
            'body_md' => "## Pasos\n1. Abrir el portal.\n",
        ]);

        return $proyecto->fresh();
    }

    /** Un catálogo apuntando a estilos de mentira, para probar el mecanismo. */
    private function catalogoDePrueba(array $estilos): CatalogoDeEstilos
    {
        $raiz = sys_get_temp_dir().'/estilos-'.uniqid();

        foreach ($estilos as $id => $manifiesto) {
            mkdir($raiz.'/'.$id, 0775, true);
            file_put_contents(
                $raiz.'/'.$id.'/estilo.php',
                '<?php return '.var_export($manifiesto, true).';'
            );
        }

        return new CatalogoDeEstilos($raiz);
    }

    public function test_el_catalogo_lee_los_estilos_instalados(): void
    {
        $catalogo = app(CatalogoDeEstilos::class);

        $this->assertTrue(
            $catalogo->existe(CatalogoDeEstilos::PREDETERMINADO),
            'Debe estar instalado el estilo con el que nació el sistema.'
        );

        $predeterminado = $catalogo->resolver(CatalogoDeEstilos::PREDETERMINADO);

        $this->assertSame('Netjer corporativo', $predeterminado->nombre);
        $this->assertTrue($predeterminado->paquete);
        $this->assertStringEndsWith('.documento', $predeterminado->plantilla());
    }

    public function test_los_dos_estilos_instalados_se_leen(): void
    {
        $catalogo = app(CatalogoDeEstilos::class);

        $this->assertTrue($catalogo->existe('neo-brutalism'));
        $this->assertSame('Neo-brutalism', $catalogo->resolver('neo-brutalism')->nombre);
    }

    public function test_un_estilo_sin_armazon_propio_usa_el_compartido(): void
    {
        // Es lo que hace barato agregar un estilo que solo cambia la
        // apariencia: no copia la plantilla ni el JavaScript.
        $catalogo = app(CatalogoDeEstilos::class);

        foreach (['netjer-corporativo', 'neo-brutalism'] as $id) {
            $estilo = $catalogo->resolver($id);

            $this->assertTrue($estilo->usaElArmazonCompartido(), "«{$id}» debería usar el armazón de base.");
            $this->assertSame('estilos::base.documento', $estilo->plantilla());
            $this->assertStringEndsWith('base'.DIRECTORY_SEPARATOR.'documento.js', $estilo->rutaDelScript());
        }
    }

    public function test_cada_estilo_trae_sus_propias_hojas(): void
    {
        $catalogo = app(CatalogoDeEstilos::class);

        foreach ($catalogo->todos() as $id => $estilo) {
            $this->assertNotEmpty($estilo->estilos, "«{$id}» no declara ninguna hoja.");

            foreach ($estilo->estilos as $hoja) {
                $this->assertFileExists(
                    $estilo->rutaDe($hoja),
                    "«{$id}» declara «{$hoja}» pero el archivo no está."
                );
            }
        }
    }

    public function test_el_entregable_sale_con_las_hojas_del_estilo_elegido(): void
    {
        $proyecto = $this->proyecto(['design' => 'neo-brutalism']);

        $documento = app(ArmadorDeDocumento::class)->armar($proyecto);
        $css = app(\App\Services\Documento\PlantillaDelDocumento::class)->estilos($documento);

        // El filete negro es la firma del estilo; el moderno no lo tiene.
        $this->assertStringContainsString('--filete', $css);
        $this->assertStringContainsString('Neo-brutalism', $css);

        // Y la base compartida sigue ahí, debajo.
        $this->assertStringContainsString('.pantalla', $css);
    }

    public function test_el_predeterminado_va_primero_en_la_lista(): void
    {
        $ids = app(CatalogoDeEstilos::class)->todos()->keys()->all();

        $this->assertSame(CatalogoDeEstilos::PREDETERMINADO, $ids[0]);
    }

    public function test_una_carpeta_sin_manifiesto_no_es_un_estilo(): void
    {
        $catalogo = $this->catalogoDePrueba([
            'bueno' => ['nombre' => 'Bueno'],
        ]);

        mkdir($catalogo->carpeta().'/suelto', 0775, true);
        $catalogo->olvidar();

        $this->assertSame(['bueno'], $catalogo->todos()->keys()->all());
    }

    public function test_el_estilo_es_de_cada_documento(): void
    {
        $catalogo = $this->catalogoDePrueba([
            'netjer-corporativo' => ['nombre' => 'Netjer corporativo'],
            'gitmanual' => ['nombre' => 'GitManual'],
        ]);

        // Dos documentos del mismo cliente, cada uno con lo suyo: una guía
        // rápida y un manual no tienen por qué verse igual.
        $cliente = Client::factory()->create();
        $guia = Project::factory()->create(['client_id' => $cliente->id, 'design' => 'gitmanual']);
        $manual = Project::factory()->create(['client_id' => $cliente->id, 'design' => 'netjer-corporativo']);

        $this->assertSame('gitmanual', $guia->estiloEfectivo());
        $this->assertSame('GitManual', $catalogo->resolver($guia->estiloEfectivo())->nombre);
        $this->assertSame('netjer-corporativo', $manual->estiloEfectivo());
    }

    public function test_sin_estilo_propio_el_documento_usa_el_predeterminado(): void
    {
        $cliente = Client::factory()->create();
        $proyecto = Project::factory()->create(['client_id' => $cliente->id, 'design' => null]);

        $this->assertNull($proyecto->estiloEfectivo());

        $documento = app(ArmadorDeDocumento::class)->armar($proyecto);

        $this->assertSame(CatalogoDeEstilos::PREDETERMINADO, $documento->estilo->id);
    }

    public function test_un_estilo_que_ya_no_existe_no_rompe_la_construccion(): void
    {
        // Se renombró la carpeta o se quitó: el documento sale igual, con el
        // predeterminado, y el aviso lo dice.
        $proyecto = $this->proyecto(['design' => 'el-que-ya-no-esta']);

        $documento = app(ArmadorDeDocumento::class)->armar($proyecto);

        $this->assertSame(CatalogoDeEstilos::PREDETERMINADO, $documento->estilo->id);
        $this->assertStringContainsString(
            'ya no está instalado',
            implode("\n", $documento->avisos)
        );
    }

    public function test_cambiar_de_estilo_no_cambia_los_datos_del_documento(): void
    {
        // La promesa del sistema: el estilo es presentación. Si esto deja de
        // cumplirse, cambiar de estilo obligaría a revisar el contenido.
        $proyecto = $this->proyecto();

        $conUno = app(ArmadorDeDocumento::class)->armar($proyecto, null, CatalogoDeEstilos::PREDETERMINADO);
        $conOtro = app(ArmadorDeDocumento::class)->armar($proyecto, null, 'inventado-que-no-existe');

        $this->assertEquals($conUno->secciones, $conOtro->secciones);
        $this->assertSame($conUno->totalPaginas, $conOtro->totalPaginas);
        $this->assertSame($conUno->datos()['secciones'], $conOtro->datos()['secciones']);
    }

    public function test_la_vista_previa_deja_comparar_sin_guardar_nada(): void
    {
        $proyecto = $this->proyecto();
        $admin = $this->usuario('admin');

        $this->actingAs($admin)
            ->get(route('admin.projects.preview', $proyecto->id).'?estilo=netjer-corporativo')
            ->assertOk();

        // Mirar no cambia lo guardado.
        $this->assertNull($proyecto->fresh()->design);
    }

    public function test_la_construccion_deja_registrado_con_que_estilo_salio(): void
    {
        Storage::fake('public');
        Storage::fake('builds');

        $proyecto = $this->proyecto();
        $admin = $this->usuario('admin');

        $build = app(ConstructorDeDocumento::class)->construir(
            $proyecto,
            new OpcionesDeConstruccion(modo: OutputMode::SelfContained),
            $admin
        );

        $this->assertSame(CatalogoDeEstilos::PREDETERMINADO, $build->design);
    }

    public function test_el_markdown_no_lleva_estilo_porque_es_el_fuente(): void
    {
        Storage::fake('public');
        Storage::fake('builds');

        $proyecto = $this->proyecto();

        $build = app(ConstructorDeDocumento::class)->construir(
            $proyecto,
            new OpcionesDeConstruccion(modo: OutputMode::Markdown),
            $this->usuario('admin')
        );

        $this->assertNull($build->design);
    }

    public function test_el_paquete_exige_un_estilo_que_sepa_mostrar_varios_documentos(): void
    {
        $catalogo = $this->catalogoDePrueba([
            'solo-uno' => ['nombre' => 'Solo uno', 'paquete' => false],
            'netjer-corporativo' => ['nombre' => 'Moderno', 'paquete' => true],
        ]);

        $this->assertSame(
            ['netjer-corporativo'],
            $catalogo->conPaquete()->keys()->all()
        );
    }

    public function test_cada_estilo_declara_que_hace_con_las_tres_ranuras(): void
    {
        // Si un estilo no lo declara, el formulario de temas rotularía con
        // la redacción de otro y volvería a mentir.
        foreach (app(CatalogoDeEstilos::class)->todos() as $estilo) {
            $ranuras = $estilo->ranuras();

            $this->assertSame(['primario', 'secundario', 'acento'], array_keys($ranuras), $estilo->id);

            foreach ($ranuras as $id => $ranura) {
                $this->assertNotSame(
                    'Este estilo no declara qué hace con este color.',
                    $ranura['ayuda'],
                    "«{$estilo->id}» no declara qué hace con el color {$id}."
                );
                $this->assertContains($ranura['texto'], ['claro', 'oscuro'], $estilo->id);
            }
        }
    }

    public function test_los_colores_propios_del_estilo_traen_valor_de_fabrica(): void
    {
        foreach (app(CatalogoDeEstilos::class)->todos() as $estilo) {
            foreach ($estilo->coloresExtra() as $id => $datos) {
                $this->assertMatchesRegularExpression(
                    '/^#[0-9A-Fa-f]{6}$/',
                    $datos['omision'],
                    "El color «{$id}» de «{$estilo->id}» no trae un #RRGGBB de fábrica."
                );
            }
        }
    }
}
