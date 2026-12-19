<?php

namespace Tests\Soporte\ReferenciaDocumental;

use RuntimeException;
use ZipArchive;

/**
 * Fase 8.0.1 (P-06) · Huellas de los ZIP complementarios (HTML con carpeta y
 * Markdown). Se compara el inventario y el contenido de cada entrada; las fechas
 * internas del ZIP son las del reloj del sistema y no se comparan.
 */
final class HuellaDeZip
{
    /** @return array<string, mixed> */
    public static function de(string $ruta, ?ToleranciaDeRemuestreo $tolerancia = null): array
    {
        $zip = new ZipArchive;
        if ($zip->open($ruta) !== true) {
            throw new RuntimeException("No se abre el ZIP {$ruta}");
        }

        $entradas = [];
        $rutasInvalidas = [];
        $index = null;

        for ($i = 0; $i < $zip->numFiles; $i++) {
            $nombre = (string) $zip->getNameIndex($i);
            $contenido = (string) $zip->getFromIndex($i);

            if ($nombre === '' || str_starts_with($nombre, '/') || str_contains($nombre, '\\')
                || preg_match('#(^|/)\.\.(/|$)#', $nombre) || preg_match('#^[A-Za-z]:#', $nombre)) {
                $rutasInvalidas[] = $nombre;
            }

            $entradas[$nombre] = ['bytes' => strlen($contenido), 'sha256' => hash('sha256', $contenido)];
            // Las imágenes se comparan por píxeles: la codificación PNG depende de libpng/zlib.
            if (preg_match('/\.(png|jpe?g|gif|webp)$/i', $nombre) && @imagecreatefromstring($contenido)) {
                $entradas[$nombre]['sha256_pixeles'] = $tolerancia?->huellaDeImagen($contenido, basename($ruta).": {$nombre}")
                    ?? ImagenesDeReferencia::huellaDePixeles($contenido);
            }
            if ($nombre === 'index.html') {
                $index = $contenido;
                // Fase 8.0.3: el index.html del ZIP también se resume sin los bytes de sus
                // imágenes incrustadas (fuera del entorno de referencia, la codificación PNG
                // cambia y el texto no). En el entorno de referencia se sigue usando el sha256.
                $entradas[$nombre]['sha256_sin_imagenes'] = hash('sha256', (string) preg_replace_callback(
                    '#data:image/(png|jpeg|gif|webp);base64,([A-Za-z0-9+/=]+)#',
                    function (array $i) use ($tolerancia, $ruta) {
                        $b = (string) base64_decode($i[2], true);

                        return 'data:image/'.$i[1].';pixeles='.(@imagecreatefromstring($b)
                            ? ($tolerancia?->huellaDeImagen($b, basename($ruta).': index.html') ?? ImagenesDeReferencia::huellaDePixeles($b))
                            : 'no-decodifica');
                    }, $contenido));
            }
        }
        $zip->close();
        ksort($entradas);

        // En el HTML con carpeta, cada recurso local que nombra index.html debe estar en el ZIP.
        $faltantes = [];
        if ($index !== null) {
            preg_match_all('~(?:src|href)\s*=\s*\\\\?["\']((?:imagenes|documentos)/[^"\'\\\\?#]+)~', $index, $refs);
            foreach (array_unique($refs[1]) as $ref) {
                if (! isset($entradas[$ref])) {
                    $faltantes[] = $ref;
                }
            }
        }

        return [
            'bytes' => (int) filesize($ruta),
            'entradas' => $entradas,
            'rutas_invalidas' => $rutasInvalidas,
            'recursos_faltantes' => $faltantes,
        ];
    }
}
