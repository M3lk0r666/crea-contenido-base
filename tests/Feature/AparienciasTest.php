<?php

namespace Tests\Feature;

use App\Models\Page;
use App\Models\Project;
use App\Models\Section;
use App\Services\Documento\ArmadorDeDocumento;
use App\Services\Documento\OpcionesDeArmado;
use App\Services\Documento\PlantillaDelDocumento;
use App\Services\Estilo\CatalogoDeEstilos;
use App\Services\Estilo\Estilo;
use App\Services\Estilo\VariablesDelEstilo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * La apariencia del documento.
 *
 * Ya no hay temas: cada estilo trae su paleta y lo único elegible es la
 * tipografía. Lo que se cuida aquí es que las variables que se emiten salgan
 * de esa paleta, que los tonos suaves se calculen solos y que el manifiesto
 * y el CSS del estilo no se separen.
 */
class AparienciasTest extends TestCase
{
    use RefreshDatabase;

    private function catalogo(): CatalogoDeEstilos
    {
        return app(CatalogoDeEstilos::class);
    }

    /**
     * El manifiesto y el CSS dicen lo mismo.
     *
     * La paleta está en dos sitios a propósito: en el `:root` del CSS, para
     * que el estilo se vea bien sin ningún tema, y en el manifiesto, para
     * poder sembrar su apariencia sin leer CSS. Esta prueba es lo que impide
     * que se separen.
     */
    public function test_la_paleta_declarada_es_la_que_trae_el_css(): void
    {
        foreach ($this->catalogo()->todos() as $estilo) {
            $css = $this->cssDe($estilo);

            foreach ($estilo->paleta() as $ranura => $color) {
                if (! preg_match('/--'.$ranura.'\s*:\s*(#[0-9A-Fa-f]{6})/', $css, $coincide)) {
                    continue;
                }

                $this->assertSame(
                    mb_strtoupper($color),
                    mb_strtoupper($coincide[1]),
                    "El estilo «{$estilo->id}» declara {$color} para «{$ranura}» y su CSS dice {$coincide[1]}."
                );
            }
        }
    }

    public function test_el_estilo_que_trae_sus_fuentes_no_ofrece_tipografia(): void
    {
        $catalogo = $this->catalogo();

        $this->assertTrue($catalogo->resolver('netjer-corporativo')->usaLaTipografiaDelTema());
        $this->assertFalse(
            $catalogo->resolver('handbook')->usaLaTipografiaDelTema(),
            'El Handbook trae sus fuentes incrustadas: el selector no cambiaría nada.'
        );
    }

    /*
     * Las variables del documento.
     *
     * Antes salían del tema del cliente; ahora de la paleta del estilo. Lo
     * que se cuida es lo mismo de siempre: que nadie tenga que elegir ocho
     * colores que combinen, y que lo que se emite gane sobre la hoja base.
     */

    public function test_el_documento_lleva_las_variables_del_estilo(): void
    {
        $estilo = $this->catalogo()->resolver('netjer-corporativo');
        $proyecto = $this->proyectoConPagina(['design' => 'netjer-corporativo']);

        $documento = app(ArmadorDeDocumento::class)->armar($proyecto, OpcionesDeArmado::paraVistaPrevia());
        $html = app(PlantillaDelDocumento::class)->html($documento);

        $this->assertStringContainsString('--primario: '.$estilo->paleta()['primario'].';', $html);
        $this->assertStringContainsString('--acento: '.$estilo->paleta()['acento'].';', $html);
    }

    public function test_la_tipografia_elegida_llega_al_documento(): void
    {
        $proyecto = $this->proyectoConPagina([
            'design' => 'netjer-corporativo',
            'font_stack' => 'serif',
        ]);

        $html = app(PlantillaDelDocumento::class)->html(
            app(ArmadorDeDocumento::class)->armar($proyecto, OpcionesDeArmado::paraVistaPrevia())
        );

        $this->assertStringContainsString('ui-serif', $html);
    }

    public function test_el_estilo_con_fuentes_propias_ignora_la_tipografia_elegida(): void
    {
        $variables = app(VariablesDelEstilo::class)
            ->variables($this->catalogo()->resolver('handbook'), 'serif');

        $this->assertArrayNotHasKey(
            '--tipografia',
            $variables,
            'El Handbook pinta con un token propio: emitir --tipografia no cambiaría nada y confundiría.'
        );
    }

    public function test_los_tonos_suaves_se_calculan_a_partir_de_la_paleta(): void
    {
        $variables = app(VariablesDelEstilo::class)
            ->variables($this->catalogo()->resolver('netjer-corporativo'));

        // Mezclado con blanco al 92%: nadie elige esto a mano.
        $this->assertSame(
            VariablesDelEstilo::aclarar($variables['--primario'], 0.92),
            $variables['--primario-suave']
        );
        $this->assertArrayHasKey('--fondo', $variables);
    }

    public function test_los_colores_propios_del_estilo_se_vuelven_variables(): void
    {
        $variables = app(VariablesDelEstilo::class)
            ->variables($this->catalogo()->resolver('handbook'));

        $this->assertSame('#FFD600', $variables['--senal']);
        $this->assertArrayHasKey('--senal-suave', $variables);
    }

    public function test_un_color_inservible_no_rompe_el_documento(): void
    {
        $this->assertSame([255, 127, 0], VariablesDelEstilo::componentes('no-es-un-color'));
    }

    /** @param  array<string, mixed>  $atributos */
    private function proyectoConPagina(array $atributos = []): Project
    {
        $proyecto = Project::factory()->create($atributos);
        $seccion = Section::factory()->create(['project_id' => $proyecto->id]);
        Page::factory()->create(['section_id' => $seccion->id]);

        return $proyecto;
    }

    private function cssDe(Estilo $estilo): string
    {
        $texto = '';

        foreach (glob($estilo->carpeta.'/*.css') ?: [] as $hoja) {
            $texto .= (string) file_get_contents($hoja);
        }

        return $texto;
    }
}
