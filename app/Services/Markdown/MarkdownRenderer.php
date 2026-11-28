<?php

namespace App\Services\Markdown;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMXPath;
use Illuminate\Support\Str;
use League\CommonMark\Environment\Environment;
use League\CommonMark\Extension\Autolink\AutolinkExtension;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\Extension\Table\TableExtension;
use League\CommonMark\MarkdownConverter;

/**
 * Convierte el Markdown de una página en el HTML del documento.
 *
 * Es el único motor: la vista previa del panel y el archivo que recibe el
 * cliente salen de aquí, así que lo que se ve editando es lo que se entrega.
 *
 * Reglas propias, heredadas del prototipo:
 *  - Una imagen sola en su línea, más el texto que le sigue, forman una
 *    "pantalla": la captura con sus pasos numerados al lado.
 *  - Las citas que empiezan con Importante / Nota / Pendiente se pintan de color.
 *  - Los enlaces #seccion/pagina navegan dentro del documento.
 *  - Las tablas se envuelven para que se puedan deslizar en pantallas chicas.
 */
class MarkdownRenderer
{
    private MarkdownConverter $conversor;

    /** @var callable(string): string */
    private $resolverImagen;

    /** @var callable(string): string */
    private $resolverAdjunto;

    public function __construct()
    {
        $entorno = new Environment([
            'html_input' => 'escape',
            'allow_unsafe_links' => false,
            'renderer' => ['soft_break' => "\n"],
        ]);

        $entorno->addExtension(new CommonMarkCoreExtension);
        $entorno->addExtension(new TableExtension);
        $entorno->addExtension(new AutolinkExtension);

        $this->conversor = new MarkdownConverter($entorno);
        $this->resolverImagen = fn (string $ruta) => $ruta;
        $this->resolverAdjunto = fn (string $ruta) => $ruta;
    }

    /**
     * Cómo se convierte la ruta del Markdown en la dirección final de la imagen.
     * En la vista previa es una URL; al construir el entregable, el archivo incrustado.
     *
     * @param  callable(string): string  $resolver
     */
    public function conImagenes(callable $resolver): self
    {
        $copia = clone $this;
        $copia->resolverImagen = $resolver;

        return $copia;
    }

    /**
     * Lo mismo para los archivos que se enlazan: un PDF adjunto tiene que
     * viajar con el documento, o el enlace no llevará a ninguna parte en la
     * computadora del cliente.
     *
     * @param  callable(string): string  $resolver
     */
    public function conAdjuntos(callable $resolver): self
    {
        $copia = clone $this;
        $copia->resolverAdjunto = $resolver;

        return $copia;
    }

    public function render(?string $markdown): ResultadoRender
    {
        $markdown = trim((string) $markdown);

        if ($markdown === '') {
            return new ResultadoRender('');
        }

        // Cada imagen en su propia línea queda separada del texto de alrededor,
        // para que no se pegue a una lista anterior.
        $markdown = preg_replace('/^[ \t]*(!\[[^\]]*\]\([^)]*\))[ \t]*$/m', "\n$1\n", $markdown);

        $html = (string) $this->conversor->convert($markdown);

        return $this->postProcesar($html);
    }

    private function postProcesar(string $html): ResultadoRender
    {
        $doc = new DOMDocument('1.0', 'UTF-8');
        $anterior = libxml_use_internal_errors(true);
        $doc->loadHTML(
            '<?xml encoding="UTF-8"><div id="raiz">'.$html.'</div>',
            LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD
        );
        libxml_clear_errors();
        libxml_use_internal_errors($anterior);

        $xpath = new DOMXPath($doc);
        $raiz = $doc->getElementById('raiz') ?? $doc->documentElement;

        $imagenes = $this->resolverImagenes($xpath, $raiz);
        $enlaces = $this->resolverEnlaces($xpath, $raiz);
        $adjuntos = $this->resolverAdjuntos($xpath, $raiz);
        $this->marcarCitas($doc, $xpath, $raiz);
        $this->envolverTablas($doc, $xpath, $raiz);
        $this->numerarListas($xpath, $raiz);
        $this->agruparPantallas($doc, $raiz);

        return new ResultadoRender(
            html: $this->contenidoInterno($raiz),
            imagenes: $imagenes['rutas'],
            enlaces: $enlaces,
            avisos: array_merge($imagenes['avisos'], $adjuntos['avisos']),
            adjuntos: $adjuntos['rutas'],
        );
    }

    /** @return array{rutas: array<int, string>, avisos: array<int, string>} */
    private function resolverImagenes(DOMXPath $xpath, DOMNode $raiz): array
    {
        $rutas = [];
        $avisos = [];

        foreach ($xpath->query('.//img', $raiz) as $img) {
            /** @var DOMElement $img */
            $original = $img->getAttribute('src');

            if ($original === '') {
                continue;
            }

            $rutas[] = $original;
            $destino = ($this->resolverImagen)($original);

            if ($destino === '') {
                $avisos[] = "No se encontró la imagen «{$original}».";
                $img->setAttribute('data-faltante', $original);
                $img->setAttribute('alt', $img->getAttribute('alt') ?: $original);

                continue;
            }

            $img->setAttribute('src', $destino);
            $img->setAttribute('loading', 'lazy');
        }

        return ['rutas' => array_values(array_unique($rutas)), 'avisos' => $avisos];
    }

    /** @return array<int, string> Referencias internas encontradas (seccion/pagina). */
    private function resolverEnlaces(DOMXPath $xpath, DOMNode $raiz): array
    {
        $referencias = [];

        foreach ($xpath->query('.//a[@href]', $raiz) as $enlace) {
            /** @var DOMElement $enlace */
            $href = $enlace->getAttribute('href');

            if (str_starts_with($href, '#')) {
                $referencia = ltrim($href, '#');
                $referencias[] = $referencia;
                $enlace->setAttribute('href', '#/'.$referencia);
                $enlace->setAttribute('data-interno', $referencia);

                continue;
            }

            if (preg_match('#^https?://#i', $href)) {
                $enlace->setAttribute('target', '_blank');
                $enlace->setAttribute('rel', 'noopener');
            }
        }

        return array_values(array_unique($referencias));
    }

    /**
     * Enlaces a archivos del proyecto (PDF, hojas de datos). No son enlaces
     * internos ni externos: apuntan a algo que debe viajar con el documento.
     *
     * @return array{rutas: array<int, string>, avisos: array<int, string>}
     */
    private function resolverAdjuntos(DOMXPath $xpath, DOMNode $raiz): array
    {
        $rutas = [];
        $avisos = [];

        foreach ($xpath->query('.//a[@href]', $raiz) as $enlace) {
            /** @var DOMElement $enlace */
            $href = $enlace->getAttribute('href');

            // Los internos y los externos ya se trataron.
            if ($href === '' || str_starts_with($href, '#') || preg_match('#^[a-z][a-z0-9+.-]*:#i', $href)) {
                continue;
            }

            $rutas[] = $href;
            $destino = ($this->resolverAdjunto)($href);

            if ($destino === '') {
                $avisos[] = "No se encontró el archivo «{$href}».";
                $enlace->setAttribute('data-faltante', $href);

                continue;
            }

            $enlace->setAttribute('href', $destino);
            $enlace->setAttribute('class', trim($enlace->getAttribute('class').' adjunto'));

            // Un data: URI no se abre en otra pestaña; se descarga con su nombre.
            $enlace->setAttribute('download', basename($href));
        }

        return ['rutas' => array_values(array_unique($rutas)), 'avisos' => $avisos];
    }

    /** Importante / Nota / Pendiente pintan la cita de un color distinto. */
    /**
     * Clasifica cada cita y la deja lista para que cualquier estilo la dibuje.
     *
     * El tipo viaja en «data-tipo» además de en la clase: así un estilo puede
     * ponerle el icono a la izquierda y otro arriba, con la etiqueta como
     * encabezado, sin que el contenido cambie ni una letra. El hueco del
     * icono va vacío a propósito —cada estilo mete el suyo desde su CSS— y
     * la etiqueta se repite en «data-etiqueta» para quien quiera sacarla del
     * párrafo y ponerla aparte.
     */
    private function marcarCitas(DOMDocument $doc, DOMXPath $xpath, DOMNode $raiz): void
    {
        foreach ($xpath->query('.//blockquote', $raiz) as $cita) {
            /** @var DOMElement $cita */
            $tipo = TiposDeNota::desdeElTexto($cita->textContent);

            $cita->setAttribute('class', "nota nota-{$tipo}");
            $cita->setAttribute('data-tipo', $tipo);

            if ($tipo !== TiposDeNota::INFORMATIVA) {
                $cita->setAttribute('data-etiqueta', TiposDeNota::etiqueta($tipo));
            }

            $hueco = $doc->createElement('span');
            $hueco->setAttribute('class', 'nota-icono');
            $hueco->setAttribute('aria-hidden', 'true');
            $cita->insertBefore($hueco, $cita->firstChild);
        }
    }

    /** Las tablas se deslizan en pantallas chicas en vez de desbordarse. */
    private function envolverTablas(DOMDocument $doc, DOMXPath $xpath, DOMNode $raiz): void
    {
        foreach (iterator_to_array($xpath->query('.//table', $raiz)) as $tabla) {
            /** @var DOMElement $tabla */
            $envoltura = $doc->createElement('div');
            $envoltura->setAttribute('class', 'tabla');
            $tabla->parentNode?->replaceChild($envoltura, $tabla);
            $envoltura->appendChild($tabla);
        }
    }

    /** Una lista que empieza en otro número conserva su numeración. */
    private function numerarListas(DOMXPath $xpath, DOMNode $raiz): void
    {
        foreach ($xpath->query('.//ol[@start]', $raiz) as $lista) {
            /** @var DOMElement $lista */
            $inicio = max(1, (int) $lista->getAttribute('start'));
            $lista->setAttribute('style', '--inicio: '.($inicio - 1));
        }
    }

    /**
     * Elementos que acompañan a una captura dentro de su tarjeta: los pasos
     * y el texto que los explica. Cualquier otra cosa (una nota, una tabla,
     * un título) cierra la tarjeta y se muestra por separado.
     */
    private const ACOMPANAN_A_LA_CAPTURA = ['ol', 'ul', 'p'];

    /**
     * Agrupa cada captura con los pasos que vienen después.
     */
    private function agruparPantallas(DOMDocument $doc, DOMNode $raiz): void
    {
        $hijos = iterator_to_array($raiz->childNodes);
        $pantalla = null;
        $textoActual = null;

        foreach ($hijos as $nodo) {
            if ($this->esParrafoDeImagen($nodo)) {
                /** @var DOMElement $nodo */
                $pantalla = $doc->createElement('figure');
                $pantalla->setAttribute('class', 'pantalla');

                foreach (iterator_to_array($nodo->getElementsByTagName('img')) as $img) {
                    $marco = $doc->createElement('div');
                    $marco->setAttribute('class', 'pantalla-imagen');
                    $marco->appendChild($img);
                    $pantalla->appendChild($marco);
                }

                $textoActual = $doc->createElement('div');
                $textoActual->setAttribute('class', 'pantalla-pasos');
                $pantalla->appendChild($textoActual);

                $raiz->replaceChild($pantalla, $nodo);

                continue;
            }

            if (! $nodo instanceof DOMElement) {
                continue;
            }

            if (! in_array(strtolower($nodo->nodeName), self::ACOMPANAN_A_LA_CAPTURA, true)) {
                $pantalla = null;
                $textoActual = null;

                continue;
            }

            $textoActual?->appendChild($nodo);
        }

        // Una captura sin pasos no necesita el contenedor vacío.
        foreach (iterator_to_array($raiz->getElementsByTagName('div')) as $div) {
            if ($div->getAttribute('class') === 'pantalla-pasos' && trim($div->textContent) === '') {
                $div->parentNode?->removeChild($div);
            }
        }
    }

    private function esParrafoDeImagen(DOMNode $nodo): bool
    {
        if (! $nodo instanceof DOMElement || $nodo->nodeName !== 'p') {
            return false;
        }

        return $nodo->getElementsByTagName('img')->length > 0
            && trim($nodo->textContent) === '';
    }

    private function contenidoInterno(DOMNode $nodo): string
    {
        $html = '';

        foreach ($nodo->childNodes as $hijo) {
            $html .= $nodo->ownerDocument?->saveHTML($hijo) ?? '';
        }

        return trim($html);
    }
}
