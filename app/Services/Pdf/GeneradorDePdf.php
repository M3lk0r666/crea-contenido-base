<?php

namespace App\Services\Pdf;

use App\Services\Documento\DocumentoArmado;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Support\Facades\View as Vista;
use RuntimeException;

/**
 * El documento en PDF, para papel o expediente.
 *
 * Es una versión aparte, no una copia del HTML: en papel no hay menú, ni
 * buscador, ni enlaces que descarguen nada. Lo que se conserva es el orden y
 * el contenido, para que las dos versiones se puedan seguir a la par.
 */
class GeneradorDePdf
{
    /** Las capturas se reducen a esta medida: a 150 ppp llena el ancho útil. */
    public const ANCHO_IMAGEN = 1200;

    /** Enlaces a archivos adjuntos dentro del contenido ya renderizado. */
    private const ADJUNTO = '~<a\b([^>]*class="[^"]*\badjunto\b[^"]*"[^>]*)>~i';

    /** Dónde cae el pie, contado desde el borde inferior de la hoja (en puntos). */
    private const ALTO_DEL_PIE = 33;

    public function bytes(DocumentoArmado $documento): string
    {
        if (! class_exists(Dompdf::class)) {
            throw new RuntimeException('Falta la librería del PDF. Instálala con: composer require dompdf/dompdf');
        }

        $this->darleAire();

        $dompdf = new Dompdf($this->opciones());

        $dompdf->loadHtml($this->html($documento), 'UTF-8');
        $dompdf->setPaper('letter');
        $dompdf->render();

        $this->numerar($dompdf, now()->format('d/m/Y'));

        $salida = $dompdf->output();

        if ($salida === null) {
            throw new RuntimeException('El PDF se generó vacío.');
        }

        return $salida;
    }

    public function html(DocumentoArmado $documento): string
    {
        return Vista::make('deliverable.pdf', [
            'documento' => $documento,
            'secciones' => $this->sinDescargas($documento->secciones),
            'estilos' => Vista::make('deliverable.impresion', [
                'paleta' => $documento->estilo?->paleta(),
            ])->render(),
            'logoIzquierdo' => $documento->logoIzquierdo,
            'logoDerecho' => $documento->logoDerecho,
        ])->render();
    }

    /** ¿Hay adjuntos que se van a quedar sin enlace? */
    public function tieneAdjuntos(DocumentoArmado $documento): bool
    {
        foreach ($documento->secciones as $seccion) {
            foreach ($seccion['paginas'] as $pagina) {
                if (preg_match(self::ADJUNTO, $pagina['html']) === 1) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Maquetar cien capturas en papel tarda y consume: con los valores de
     * PHP por omisión (30 s, 128 MB) un documento mediano se corta a media
     * construcción. Solo se sube, nunca se baja lo que ya esté configurado.
     */
    private function darleAire(): void
    {
        if (function_exists('set_time_limit')) {
            @set_time_limit(600);
        }

        $actual = ini_get('memory_limit');

        if ($actual !== false && $actual !== '-1' && $this->enBytes($actual) < 512 * 1024 * 1024) {
            @ini_set('memory_limit', '512M');
        }
    }

    private function enBytes(string $valor): int
    {
        $numero = (int) $valor;

        return match (strtolower(substr(trim($valor), -1))) {
            'g' => $numero * 1024 ** 3,
            'm' => $numero * 1024 ** 2,
            'k' => $numero * 1024,
            default => $numero,
        };
    }

    private function opciones(): Options
    {
        $opciones = new Options;

        // Nada de red: el PDF se arma con lo que ya viaja incrustado.
        $opciones->setIsRemoteEnabled(false);
        $opciones->setIsPhpEnabled(false);
        $opciones->setChroot([storage_path(), resource_path()]);
        $opciones->setDefaultFont('DejaVu Sans');
        $opciones->setDpi(96);

        return $opciones;
    }

    /**
     * «Generado el … · Página 3 de 12» abajo a la derecha.
     *
     * No puede ir en el HTML porque la hoja todavía no sabe en qué página
     * cae; Dompdf lo dibuja al final, cuando ya las contó. La portada se
     * salta: ahí el número estorba.
     */
    private function numerar(Dompdf $dompdf, string $fecha): void
    {
        $lienzo = $dompdf->getCanvas();
        $metricas = $dompdf->getFontMetrics();
        $fuente = $metricas->getFont('DejaVu Sans', 'normal');
        $margen = 54; // 1.9 cm, el mismo de @page

        $lienzo->page_script(function ($pagina, $total, $pdf) use ($fecha, $fuente, $margen, $metricas) {
            if ($pagina === 1) {
                return;
            }

            $texto = "Generado el {$fecha} · Página {$pagina} de {$total}";
            $ancho = $metricas->getTextWidth($texto, $fuente, 8);

            $pdf->text(
                $pdf->get_width() - $margen - $ancho,
                $pdf->get_height() - self::ALTO_DEL_PIE,
                $texto,
                $fuente,
                8,
                [0.48, 0.49, 0.51]
            );
        });
    }

    /**
     * Un adjunto incrustado es un data: URI de varios megas. Metido en el
     * href de un PDF no sirve para nada y lo infla, así que el enlace se
     * quita y queda solo el nombre del archivo.
     *
     * @param  array<int, array<string, mixed>>  $secciones
     * @return array<int, array<string, mixed>>
     */
    private function sinDescargas(array $secciones): array
    {
        foreach ($secciones as $i => $seccion) {
            foreach ($seccion['paginas'] as $j => $pagina) {
                $secciones[$i]['paginas'][$j]['html'] = preg_replace_callback(
                    self::ADJUNTO,
                    fn (array $m) => '<a'.preg_replace('~\s+(href|download)="[^"]*"~i', '', $m[1]).'>',
                    $pagina['html']
                ) ?? $pagina['html'];
            }
        }

        return $secciones;
    }
}
