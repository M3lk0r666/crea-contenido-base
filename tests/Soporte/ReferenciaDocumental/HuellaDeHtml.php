<?php

namespace Tests\Soporte\ReferenciaDocumental;

use RuntimeException;

/**
 * Fase 8.0.1 (P-06) · Huellas del HTML autocontenido.
 *
 * El documento es una plantilla con sus estilos y su JavaScript, más un bloque
 * JSON «datos-documento» con las secciones y el HTML de cada página. Se guardan:
 *  - sha256 del archivo completo (comparación byte a byte);
 *  - sha256 de la plantilla, con cada imagen incrustada sustituida por la huella
 *    de sus píxeles, y del bloque de datos con la misma sustitución;
 *  - una huella por página (id → sha256 de su HTML con la misma sustitución);
 *  - las imágenes incrustadas (huella de píxeles y tamaño);
 *  - comprobaciones de integridad: referencias externas de recursos y rutas
 *    locales («imagenes/…», «documentos/…») que quedaron sin incrustar.
 *
 * La sustitución de imágenes es la ÚNICA normalización y es específica: la
 * codificación PNG depende de la versión de libpng/zlib; los píxeles no.
 * El byte a byte se sigue informando aparte.
 *
 * Fase 8.0.3 (T-78): fuera del entorno de referencia, la huella de cada imagen
 * pasa por ToleranciaDeRemuestreo, que solo cambia la de una imagen remuestreada
 * de la lista que difiere dentro de la tolerancia. Todo lo demás (plantilla,
 * datos, páginas, posición de cada imagen) se sigue comparando exacto.
 */
final class HuellaDeHtml
{
    private const IMAGEN = '#data:image/(png|jpeg|gif|webp);base64,([A-Za-z0-9+/=]+)#';

    /** @return array<string, mixed> */
    public static function de(string $html, ?ToleranciaDeRemuestreo $tolerancia = null, string $contexto = ''): array
    {
        if (! preg_match('#<script type="application/json" id="datos-documento">(.*?)</script>#s', $html, $m)) {
            throw new RuntimeException('El HTML no tiene el bloque datos-documento');
        }

        $imagenes = [];
        $cache = [];
        $sustituir = function (string $texto) use (&$imagenes, &$cache, $tolerancia, $contexto): string {
            return (string) preg_replace_callback(self::IMAGEN, function (array $i) use (&$imagenes, &$cache, $tolerancia, $contexto) {
                $bytes = base64_decode($i[2], true);
                $clave = hash('sha256', $i[2]);
                $huella = $cache[$clave] ??= $bytes !== false && @imagecreatefromstring($bytes)
                    ? ($tolerancia?->huellaDeImagen($bytes, $contexto) ?? ImagenesDeReferencia::huellaDePixeles($bytes))
                    : 'no-decodifica:'.$clave;
                $imagenes[$huella] = ($imagenes[$huella] ?? 0) + 1;

                return 'data:image/'.$i[1].';pixeles='.$huella;
            }, $texto);
        };

        $datos = json_decode($m[1], true, flags: JSON_THROW_ON_ERROR);
        $plantilla = str_replace($m[1], '«datos»', $html);

        $paginas = [];
        foreach ($datos['secciones'] as $seccion) {
            foreach ($seccion['paginas'] as $pagina) {
                $paginas[$seccion['id'].'/'.$pagina['id']] = hash('sha256', $sustituir((string) ($pagina['html'] ?? '')));
            }
        }

        // Recursos: ninguna imagen, hoja de estilos o script debe venir de fuera,
        // y ninguna ruta del proyecto debe quedar sin incrustar.
        preg_match_all('#\b(?:src|href)\s*=\s*["\'](https?:)?//[^"\']+#i', $html, $externosEtiqueta);
        preg_match_all('#<(?:img|script|link|iframe|source)\b[^>]*\b(?:src|href)\s*=\s*["\']https?://[^"\']+#i', $html, $externos);
        preg_match_all('#\b(?:src)\s*=\s*\\\\?["\'](imagenes|documentos)/[^"\'\\\\]+#', $html, $sinIncrustar);

        return [
            'bytes' => strlen($html),
            'sha256' => hash('sha256', $html),
            'sha256_plantilla' => hash('sha256', $sustituir($plantilla)),
            'sha256_datos' => hash('sha256', $sustituir($m[1])),
            'titulo' => $datos['titulo'] ?? '',
            'generado' => $datos['generado'] ?? '',
            'secciones' => array_column($datos['secciones'], 'id'),
            'paginas' => $paginas,
            'imagenes_incrustadas' => array_sum($imagenes),
            'huellas_de_imagenes' => array_keys($imagenes),
            'recursos_externos' => array_values(array_unique($externos[0])),
            'recursos_sin_incrustar' => array_values(array_unique($sinIncrustar[0])),
        ];
    }
}
