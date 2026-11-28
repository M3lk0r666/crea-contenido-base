<?php

namespace Tests\Feature;

use App\Services\Markdown\MarkdownRenderer;
use App\Services\Markdown\TiposDeNota;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * El vocabulario de notas.
 *
 * El tipo de nota se guarda dentro del Markdown de cada página, así que esta
 * lista es un compromiso de largo plazo: lo que hoy es «advertencia» tiene
 * que seguir siéndolo mañana, con cualquier estilo. Por eso las pruebas van
 * sobre el identificador, no sobre cómo se ve.
 */
class TiposDeNotaTest extends TestCase
{
    private function render(string $markdown): string
    {
        return app(MarkdownRenderer::class)->render($markdown)->html;
    }

    public static function citas(): array
    {
        return [
            'consejo' => ['> **Consejo:** usa plantillas.', 'consejo'],
            'recuerda' => ['> **Recuerda:** la extensión es de cuatro dígitos.', 'recuerda'],
            'advertencia' => ['> **Advertencia:** se borra sin preguntar.', 'advertencia'],
            'detalle técnico' => ['> **Detalle técnico:** usa TLS 1.2.', 'tecnico'],
            'pendiente' => ['> **Pendiente:** falta la captura.', 'pendiente'],
            'comprobación' => ['> **Comprobación:** el teléfono sale en Sin asignar.', 'comprobacion'],
            'para profundizar' => ['> **Para profundizar:** ver el RFC 3261.', 'profundizar'],
            'paso importante' => ['> **Paso importante:** guarda antes de salir.', 'paso-importante'],
            'cualquier otra' => ['> Una cita normal, sin etiqueta.', 'info'],
        ];
    }

    #[DataProvider('citas')]
    public function test_cada_palabra_produce_su_tipo(string $markdown, string $esperado): void
    {
        $html = $this->render($markdown);

        $this->assertStringContainsString('data-tipo="'.$esperado.'"', $html);
        $this->assertStringContainsString('class="nota nota-'.$esperado.'"', $html);
    }

    public function test_lo_ya_escrito_sigue_valiendo(): void
    {
        // «Importante:» y «Atención:» se escribieron durante meses. Si dejaran
        // de clasificar, habría que repasar todas las páginas a mano.
        foreach (['Importante', 'Atención', 'Cuidado'] as $palabra) {
            $html = $this->render("> **{$palabra}:** ojo con esto.");

            $this->assertStringContainsString(
                'data-tipo="advertencia"',
                $html,
                "«{$palabra}:» debería seguir siendo una advertencia."
            );
        }
    }

    public function test_los_acentos_y_las_mayusculas_dan_igual(): void
    {
        foreach (['ATENCION', 'atención', 'Atencion'] as $palabra) {
            $this->assertStringContainsString(
                'data-tipo="advertencia"',
                $this->render("> **{$palabra}:** ojo."),
                "«{$palabra}» debería clasificar igual."
            );
        }
    }

    public function test_la_nota_lleva_su_etiqueta_y_un_hueco_para_el_icono(): void
    {
        // Con esto un estilo puede sacar la etiqueta del párrafo y ponerla
        // como encabezado, y meter su propio dibujo, sin tocar el contenido.
        $html = $this->render('> **Consejo:** algo útil.');

        $this->assertStringContainsString('data-etiqueta="Consejo"', $html);
        $this->assertStringContainsString('<span class="nota-icono" aria-hidden="true">', $html);
    }

    public function test_una_cita_sin_etiqueta_no_inventa_una(): void
    {
        $html = $this->render('> Una cita normal.');

        $this->assertStringNotContainsString('data-etiqueta', $html);
    }

    public function test_la_prosa_que_empieza_parecido_no_clasifica(): void
    {
        /*
         * Los alias se comparan contra el principio del texto completo de la
         * cita, no contra las negritas, así que un alias común se tragaría
         * prosa normal. Estas son las frases que estuvieron a punto de costar
         * un alias de más.
         */
        $sueltas = [
            '> Verificar que el teléfono quedó registrado.',
            '> Para empezar, abre el portal de administración.',
            '> Pasos previos a la migración de la sede.',
            '> Un comentario cualquiera del autor.',
        ];

        foreach ($sueltas as $markdown) {
            $this->assertStringContainsString(
                'data-tipo="info"',
                $this->render($markdown),
                "«{$markdown}» no debería clasificar como un tipo con etiqueta."
            );
        }
    }

    public function test_el_editor_ofrece_los_mismos_tipos_que_entiende_el_renderizador(): void
    {
        // Si se agrega un tipo y se olvida el otro lado, esto falla.
        $delEditor = array_column(TiposDeNota::paraElEditor(), 'id');

        $this->assertSame(array_keys(TiposDeNota::TIPOS), $delEditor);

        foreach (TiposDeNota::paraElEditor() as $tipo) {
            // ltrim, no trim: el espacio final es parte de lo que se inserta.
            // Sin él, «**Consejo:**texto» no cierra las negritas y CommonMark
            // lo deja literal, así que la nota no clasifica.
            $html = $this->render(ltrim($tipo['markdown']).'texto');

            $this->assertStringContainsString(
                'data-tipo="'.$tipo['id'].'"',
                $html,
                "Lo que inserta el editor para «{$tipo['etiqueta']}» no clasifica como ese tipo."
            );
        }
    }
}
