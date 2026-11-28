<?php

namespace App\Services\Ayuda;

use App\Services\Markdown\MarkdownRenderer;
use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * La guía de escritura que ven los creadores dentro del portal.
 *
 * Se escribe en Markdown y se muestra con el mismo motor que el documento del
 * cliente: así los ejemplos de la guía se ven exactamente como quedarán.
 */
class GuiaDeEscritura
{
    /** Icono (Remix) de cada apartado, por su id. Lo usan la página y el panel. */
    public const ICONOS = [
        'como-funciona' => 'ri-compass-3-line',
        'crear-una-pagina' => 'ri-file-add-line',
        'capturas-y-pasos' => 'ri-camera-line',
        'que-puedes-escribir' => 'ri-markdown-line',
        'enlaces-entre-paginas' => 'ri-links-line',
        'varias-sedes-en-un-mismo-documento' => 'ri-building-line',
        'ordenar-mover-y-eliminar' => 'ri-drag-move-line',
        'secciones-categorias-y-tareas-frecuentes' => 'ri-folders-line',
        'si-algo-no-se-ve-como-esperabas' => 'ri-tools-line',
        'antes-de-entregar' => 'ri-checkbox-circle-line',
    ];

    public static function icono(string $id): string
    {
        return self::ICONOS[$id] ?? 'ri-book-2-line';
    }

    private const ARCHIVO = 'ayuda/escribir-contenido.md';

    public function __construct(private readonly MarkdownRenderer $motor) {}

    /**
     * @return array{html: string, indice: array<int, array{id: string, titulo: string}>}
     */
    public function contenido(): array
    {
        $archivo = resource_path(self::ARCHIVO);

        if (! is_file($archivo)) {
            return ['html' => '', 'indice' => []];
        }

        // Se guarda en caché con la fecha del archivo: al editarlo se regenera sola.
        return Cache::remember(
            'ayuda.escritura.'.filemtime($archivo),
            now()->addDay(),
            fn () => $this->generar((string) file_get_contents($archivo))
        );
    }

    /**
     * @return array{html: string, indice: array<int, array{id: string, titulo: string}>}
     */
    private function generar(string $markdown): array
    {
        $html = $this->motor->render($markdown)->html;

        if ($html === '') {
            return ['html' => '', 'indice' => []];
        }

        $doc = new DOMDocument('1.0', 'UTF-8');
        $anterior = libxml_use_internal_errors(true);
        $doc->loadHTML(
            '<?xml encoding="UTF-8"><div id="raiz">'.$html.'</div>',
            LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD
        );
        libxml_clear_errors();
        libxml_use_internal_errors($anterior);

        $indice = [];
        $xpath = new DOMXPath($doc);
        $usados = [];

        foreach ($xpath->query('//h2') as $titulo) {
            /** @var DOMElement $titulo */
            $texto = trim($titulo->textContent);
            $id = Str::slug($texto) ?: 'seccion';

            // Dos títulos iguales no pueden compartir el mismo ancla.
            if (isset($usados[$id])) {
                $id .= '-'.(++$usados[$id]);
            } else {
                $usados[$id] = 1;
            }

            $titulo->setAttribute('id', $id);
            $indice[] = ['id' => $id, 'titulo' => $texto];
        }

        $raiz = $doc->getElementById('raiz');
        $salida = '';

        foreach ($raiz?->childNodes ?? [] as $hijo) {
            $salida .= $doc->saveHTML($hijo);
        }

        return ['html' => trim($salida), 'indice' => $indice];
    }
}
