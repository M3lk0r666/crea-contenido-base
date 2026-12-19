<?php

namespace Tests\Soporte\ReferenciaDocumental;

use RuntimeException;

/**
 * Fase 8.0.1 (P-06) · Huellas de un PDF de dompdf, sin herramientas externas.
 *
 * Lee la tabla xref y cada objeto. Distingue tres cosas:
 *  - metadatos: el diccionario /Info (fecha de creación y de modificación) y el
 *    /ID del trailer. Cambian en cada ejecución y no se comparan.
 *  - contenido: todos los demás objetos, con sus flujos descomprimidos y sin la
 *    clave /Length (depende del compresor zlib, no del documento). Es la huella
 *    «normalizada»: igual = mismo documento, aunque cambie la versión de zlib.
 *  - páginas: tamaño (/MediaBox) y huella del flujo de dibujo de cada página,
 *    para decir QUÉ página cambió.
 *
 * Fase 8.0.3 (T-78): además, cada imagen (XObject /Image) se decodifica a sus
 * muestras (Flate y predictor PNG) y se resume por separado, y se guarda una
 * huella normalizada SIN los flujos de las imágenes. Así se puede comparar el
 * resto del PDF exacto aunque otra compilación de GD codifique distinto las
 * mismas imágenes, y aplicar la tolerancia de ToleranciaDeRemuestreo solo a
 * las imágenes remuestreadas. Se anota también dónde dibuja cada página cada
 * imagen (para limitar la comparación raster a esas regiones).
 *
 * Esto no rasteriza. La comparación visual píxel a píxel es aparte
 * (tests/ReferenciaDocumental/comparar_raster.py, necesita pdftoppm).
 */
final class HuellaDePdf
{
    /** @return array<string, mixed> */
    public static function de(string $bytes, ?ToleranciaDeRemuestreo $tolerancia = null, string $contexto = ''): array
    {
        $objetos = self::objetos($bytes);
        $trailer = self::trailer($bytes);
        $info = self::referencia($trailer, 'Info');
        $raiz = self::referencia($trailer, 'Root');
        $paginas = self::paginas($objetos, $raiz);

        $normalizada = hash_init('sha256');
        $sinImagenes = hash_init('sha256');
        $imagenes = [];
        ksort($objetos);
        foreach ($objetos as $n => $objeto) {
            if ($n === $info) {
                continue;
            }
            hash_update($normalizada, $n.':'.self::sinLongitud($objeto['dict'])."\n".($objeto['flujo'] ?? '')."\n");

            $esImagen = $objeto['flujo'] !== null && preg_match('#/Subtype\s*/Image\b#', $objeto['dict']);
            hash_update($sinImagenes, $n.':'.self::sinLongitud($objeto['dict'])."\n".($esImagen ? '«imagen»' : ($objeto['flujo'] ?? ''))."\n");
            if ($esImagen) {
                $imagenes[] = self::imagen($n, $objeto, $tolerancia, $contexto);
            }
        }

        preg_match_all('#/BaseFont\s*/([A-Za-z0-9+_-]+)#', $bytes, $fuentes);

        return [
            'bytes' => strlen($bytes),
            'sha256' => hash('sha256', $bytes),
            'sha256_normalizado' => hash_final($normalizada),
            'paginas' => count($paginas),
            'tamanos' => array_values(array_unique(array_column($paginas, 'tamano'))),
            'sha256_paginas' => array_column($paginas, 'sha256'),
            'fuentes' => array_values(array_unique($fuentes[1])),
            'sha256_sin_imagenes' => hash_final($sinImagenes),
            'imagenes' => $imagenes,
            'ubicaciones' => self::ubicaciones($objetos, $raiz, $paginas),
            'productor' => self::productor($objetos[$info]['dict'] ?? ''),
            'metadatos_variables' => ['/Info (CreationDate, ModDate)', '/ID del trailer'],
        ];
    }

    /** Huella de las muestras decodificadas de una imagen del PDF. */
    public static function huellaDeMuestras(int $ancho, int $alto, int $componentes, string $muestras): string
    {
        return hash('sha256', "{$ancho}x{$alto}x{$componentes}".$muestras);
    }

    /** @return array{objeto: int, ancho: int, alto: int, componentes: int, sha256_muestras: string} */
    private static function imagen(int $n, array $objeto, ?ToleranciaDeRemuestreo $tolerancia, string $contexto): array
    {
        $d = $objeto['dict'];
        $ancho = preg_match('#/Width\s+(\d+)#', $d, $m) ? (int) $m[1] : 0;
        $alto = preg_match('#/Height\s+(\d+)#', $d, $m) ? (int) $m[1] : 0;
        $componentes = str_contains($d, '/DeviceRGB') ? 3 : (str_contains($d, '/DeviceGray') ? 1 : 0);
        $muestras = (string) $objeto['flujo'];

        if (preg_match('#/Predictor\s+(\d+)#', $d, $p) && (int) $p[1] >= 10) {
            $colores = preg_match('#/Colors\s+(\d+)#', $d, $c) ? (int) $c[1] : 1;
            $columnas = preg_match('#/Columns\s+(\d+)#', $d, $c) ? (int) $c[1] : $ancho;
            $muestras = self::sinPredictor($muestras, $colores, $columnas);
        }
        // Sin predictor (o en otro formato, como JPEG) se resume el flujo tal cual.

        $huella = $tolerancia !== null && $componentes > 0
            ? $tolerancia->huellaDeMuestras($ancho, $alto, $componentes, $muestras, $contexto." objeto {$n}")
            : self::huellaDeMuestras($ancho, $alto, $componentes, $muestras);

        return ['objeto' => $n, 'ancho' => $ancho, 'alto' => $alto, 'componentes' => $componentes, 'sha256_muestras' => $huella];
    }

    /** Muestras decodificadas de una imagen: el resultado de sinPredictor, para el complemento. */
    public static function muestrasDe(string $bytes, int $objeto): string
    {
        $o = self::objetos($bytes)[$objeto] ?? throw new RuntimeException("No hay objeto {$objeto}");
        $d = $o['dict'];
        if (preg_match('#/Predictor\s+(\d+)#', $d, $p) && (int) $p[1] >= 10) {
            $colores = preg_match('#/Colors\s+(\d+)#', $d, $c) ? (int) $c[1] : 1;
            $columnas = (int) (preg_match('#/Columns\s+(\d+)#', $d, $c) ? $c[1] : 0);

            return self::sinPredictor((string) $o['flujo'], $colores, $columnas);
        }

        return (string) $o['flujo'];
    }

    /** Deshace los predictores PNG (filtros 0 a 4 por fila), 8 bits por componente. */
    private static function sinPredictor(string $datos, int $colores, int $columnas): string
    {
        $porFila = $colores * $columnas;
        $filas = intdiv(strlen($datos), $porFila + 1);
        $anterior = array_fill(0, $porFila, 0);
        $salida = '';

        for ($f = 0; $f < $filas; $f++) {
            $inicio = $f * ($porFila + 1);
            $filtro = ord($datos[$inicio]);
            $fila = array_values(unpack('C*', substr($datos, $inicio + 1, $porFila)));
            $actual = [];
            for ($x = 0; $x < $porFila; $x++) {
                $izq = $x >= $colores ? $actual[$x - $colores] : 0;
                $arriba = $anterior[$x];
                $diag = $x >= $colores ? $anterior[$x - $colores] : 0;
                $prediccion = match ($filtro) {
                    0 => 0,
                    1 => $izq,
                    2 => $arriba,
                    3 => intdiv($izq + $arriba, 2),
                    4 => self::paeth($izq, $arriba, $diag),
                    default => throw new RuntimeException("Filtro PNG {$filtro} desconocido"),
                };
                $actual[$x] = ($fila[$x] + $prediccion) & 0xFF;
            }
            $salida .= pack('C*', ...$actual);
            $anterior = $actual;
        }

        return $salida;
    }

    private static function paeth(int $a, int $b, int $c): int
    {
        $p = $a + $b - $c;
        $pa = abs($p - $a);
        $pb = abs($p - $b);
        $pc = abs($p - $c);

        return $pa <= $pb && $pa <= $pc ? $a : ($pb <= $pc ? $b : $c);
    }

    /**
     * Dónde dibuja cada página cada imagen: «ancho 0 0 alto x y cm /Nombre Do»,
     * en puntos (origen abajo a la izquierda). Una imagen con otra transformación
     * se anota sin caja («compleja») para que nadie le aplique una región.
     *
     * @return array<int, list<array{objeto: int, caja: ?array<int, float>}>>  página (desde 1) => imágenes
     */
    private static function ubicaciones(array $objetos, ?int $raiz, array $paginas): array
    {
        $catalogo = $objetos[$raiz]['dict'] ?? '';
        $arbol = self::referencia($catalogo, 'Pages');
        $nombres = [];
        foreach ($objetos as $o) {
            if (preg_match('#/XObject\s*<<(.*?)>>#s', $o['dict'], $x)) {
                preg_match_all('#/(\w+)\s+(\d+)\s+0\s+R#', $x[1], $pares, PREG_SET_ORDER);
                foreach ($pares as [, $nombre, $n]) {
                    $nombres[$nombre] = (int) $n;
                }
            }
        }

        $resultado = [];
        foreach ($paginas as $i => $p) {
            $lista = [];
            preg_match_all('#(?:(-?[\d.]+)\s+(-?[\d.]+)\s+(-?[\d.]+)\s+(-?[\d.]+)\s+(-?[\d.]+)\s+(-?[\d.]+)\s+cm\s*)?/(\w+)\s+Do\b#',
                $p['contenido'], $usos, PREG_SET_ORDER);
            foreach ($usos as $u) {
                $objeto = $nombres[$u[7]] ?? null;
                if ($objeto === null) {
                    continue;
                }
                $simple = $u[1] !== '' && (float) $u[2] === 0.0 && (float) $u[3] === 0.0;
                $lista[] = ['objeto' => $objeto, 'caja' => $simple
                    ? [(float) $u[5], (float) $u[6], (float) $u[5] + (float) $u[1], (float) $u[6] + (float) $u[4]] : null];
            }
            if ($lista !== []) {
                $resultado[$i + 1] = $lista;
            }
        }

        return $resultado;
    }

    /** @return array<int, array{dict: string, flujo: ?string}> */
    private static function objetos(string $b): array
    {
        if (! preg_match('/startxref\s+(\d+)\s+%%EOF\s*$/', $b, $m)) {
            throw new RuntimeException('PDF sin startxref');
        }
        $xref = (int) $m[1];
        if (! preg_match('/\Gxref\s+(\d+)\s+(\d+)\s+/', $b, $c, 0, $xref)) {
            throw new RuntimeException('PDF sin tabla xref clásica');
        }

        $inicio = (int) $c[1];
        $cuantos = (int) $c[2];
        $pos = $xref + strlen($c[0]);
        $objetos = [];

        for ($i = 0; $i < $cuantos; $i++) {
            $linea = substr($b, $pos + $i * 20, 20);
            [$offset, , $tipo] = [(int) substr($linea, 0, 10), (int) substr($linea, 11, 5), $linea[17]];
            $n = $inicio + $i;
            if ($tipo !== 'n') {
                continue;
            }
            if (! preg_match('/\G'.$n.'\s+0\s+obj/', $b, $o, 0, $offset)) {
                throw new RuntimeException("El objeto {$n} no está donde dice la xref");
            }
            $objetos[$n] = self::leer($b, $offset + strlen($o[0]));
        }

        return $objetos;
    }

    /** @return array{dict: string, flujo: ?string} */
    private static function leer(string $b, int $desde): array
    {
        $finObj = strpos($b, 'endobj', $desde);
        $posStream = strpos($b, 'stream', $desde);

        if ($posStream === false || $posStream > $finObj) {
            return ['dict' => trim(substr($b, $desde, $finObj - $desde)), 'flujo' => null];
        }

        $dict = trim(substr($b, $desde, $posStream - $desde));
        if (! preg_match('#/Length\s+(\d+)#', $dict, $l)) {
            throw new RuntimeException('Flujo sin /Length directo');
        }
        $datos = $posStream + strlen('stream');
        $datos += $b[$datos] === "\r" ? 2 : 1;
        $flujo = substr($b, $datos, (int) $l[1]);

        if (str_contains($dict, '/FlateDecode')) {
            $descomprimido = @gzuncompress($flujo);
            if ($descomprimido === false) {
                throw new RuntimeException('Flujo FlateDecode que no se descomprime');
            }
            $flujo = $descomprimido;
        }

        return ['dict' => $dict, 'flujo' => $flujo];
    }

    private static function trailer(string $b): string
    {
        $p = strrpos($b, 'trailer');

        return $p === false ? '' : substr($b, $p);
    }

    private static function referencia(string $dict, string $clave): ?int
    {
        return preg_match('#/'.$clave.'\s+(\d+)\s+0\s+R#', $dict, $m) ? (int) $m[1] : null;
    }

    private static function sinLongitud(string $dict): string
    {
        return (string) preg_replace('#/Length\s+\d+#', '/Length _', $dict);
    }

    private static function productor(string $dict): string
    {
        if (! preg_match('#/Producer\s*\((.*?)\)\s*/#s', $dict, $m)) {
            return '';
        }
        $t = $m[1];

        return str_starts_with($t, "\xFE\xFF") ? mb_convert_encoding(substr($t, 2), 'UTF-8', 'UTF-16BE') : $t;
    }

    /** @return array<int, array{tamano: string, sha256: string}> */
    private static function paginas(array $objetos, ?int $raiz): array
    {
        $catalogo = $objetos[$raiz]['dict'] ?? '';
        $arbol = self::referencia($catalogo, 'Pages');
        $resultado = [];
        self::recorrer($objetos, $arbol, $resultado);

        return $resultado;
    }

    private static function recorrer(array $objetos, ?int $nodo, array &$resultado): void
    {
        $dict = $objetos[$nodo]['dict'] ?? '';

        if (preg_match('#/Type\s*/Pages\b#', $dict)) {
            preg_match('#/Kids\s*\[(.*?)\]#s', $dict, $k);
            preg_match_all('#(\d+)\s+0\s+R#', $k[1] ?? '', $hijos);
            foreach ($hijos[1] as $hijo) {
                self::recorrer($objetos, (int) $hijo, $resultado);
            }

            return;
        }

        preg_match('#/MediaBox\s*\[\s*([\d.\s-]+)\]#', $dict, $mb);
        $v = array_map('floatval', preg_split('/\s+/', trim($mb[1] ?? '0 0 0 0')));
        $contenido = '';
        if (preg_match('#/Contents\s*\[(.*?)\]#s', $dict, $lista)) {
            preg_match_all('#(\d+)\s+0\s+R#', $lista[1], $refs);
        } else {
            preg_match_all('#/Contents\s+(\d+)\s+0\s+R#', $dict, $refs);
        }
        foreach ($refs[1] as $ref) {
            $contenido .= $objetos[(int) $ref]['flujo'] ?? '';
        }

        $resultado[] = [
            'tamano' => round($v[2] - $v[0], 1).'x'.round($v[3] - $v[1], 1),
            'sha256' => hash('sha256', $contenido),
            'contenido' => $contenido,
        ];
    }
}
