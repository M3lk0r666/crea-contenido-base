<?php

namespace Tests\Soporte\ReferenciaDocumental;

use Composer\InstalledVersions;
use Illuminate\Support\Facades\DB;

/**
 * Fase 8.0.1 (P-06) · Manifiesto de «referencia-documental-v1» y su comparación.
 *
 * El manifiesto esperado vive en tests/Fixtures/ReferenciaDocumental/ y NUNCA se
 * escribe solo. La prueba calcula uno nuevo y lo compara; si se pide
 * (REFERENCIA_DOCUMENTAL_CANDIDATA), escribe el calculado en otro archivo para
 * revisarlo. Sustituir el esperado es una decisión autorizada (R-82).
 *
 * Fase 8.0.3 (T-78) · Dos modos de comparación:
 *  - entorno de referencia (mismas versiones de PHP, dompdf, commonmark, GD,
 *    zlib y libxml que el manifiesto): todo exacto, como en la 8.0.1, y sin
 *    ninguna tolerancia;
 *  - otro entorno: el mismo contenido exacto (texto, estructura, páginas,
 *    tamaños, flujos de dibujo, fuentes, posición de cada imagen, recursos
 *    originales por píxeles) y, solo para las imágenes remuestreadas de
 *    ImagenesDeReferencia::REMUESTREADAS, la tolerancia de
 *    ToleranciaDeRemuestreo. Lo que el manifiesto v1 no tiene (el PDF sin los
 *    flujos de imagen, las muestras de cada imagen) sale del complemento
 *    «referencia-documental-v1.remuestreo.json», generado en el entorno de
 *    referencia. Cada imagen aceptada con tolerancia se informa en los avisos.
 */
final class ManifiestoDeReferencia
{
    public const IDENTIFICADOR = 'referencia-documental-v1';

    public const RELOJ = '2026-12-01 10:00:00';

    public static function rutaEsperada(): string
    {
        return base_path('tests/Fixtures/ReferenciaDocumental/'.self::IDENTIFICADOR.'.json');
    }

    /** Lo que puede cambiar los bytes sin cambiar el documento. */
    public static function entorno(): array
    {
        $version = fn (string $p) => class_exists(InstalledVersions::class) && InstalledVersions::isInstalled($p)
            ? InstalledVersions::getPrettyVersion($p) : 'desconocida';

        return [
            'php' => PHP_VERSION,
            'sistema' => PHP_OS_FAMILY,
            'laravel' => app()->version(),
            'dompdf' => $version('dompdf/dompdf'),
            'commonmark' => $version('league/commonmark'),
            'gd' => (string) (gd_info()['GD Version'] ?? ''),
            'zlib' => defined('ZLIB_VERSION') ? ZLIB_VERSION : '',
            'libxml' => LIBXML_DOTTED_VERSION,
            'motor_bd' => DB::connection()->getDriverName(),
            'version_bd' => (string) DB::connection()->getPdo()->getAttribute(\PDO::ATTR_SERVER_VERSION),
            'zona_horaria' => config('app.timezone'),
            'locale' => config('app.locale'),
        ];
    }

    /**
     * @param  array<string, string>  $archivos  nombre => ruta
     * @return array<string, mixed>
     */
    public static function construir(array $archivos, ?ToleranciaDeRemuestreo $tolerancia = null): array
    {
        $entregables = [];
        $paginasPdf = 0;

        foreach ($archivos as $nombre => $ruta) {
            $extension = pathinfo($nombre, PATHINFO_EXTENSION);
            $huella = match ($extension) {
                'html' => HuellaDeHtml::de((string) file_get_contents($ruta), $tolerancia, $nombre),
                'pdf' => HuellaDePdf::de((string) file_get_contents($ruta), $tolerancia, $nombre),
                'zip' => HuellaDeZip::de($ruta, $tolerancia),
            };

            // Los bytes de un PDF cambian en cada ejecución (fecha de creación e /ID):
            // no se guardan; se guarda la huella normalizada.
            if ($extension === 'pdf') {
                unset($huella['sha256']);
            }

            if (GeneradorDeReferencia::esPrincipal($nombre)) {
                $estilo = substr($nombre, 0, strrpos($nombre, '-'));
                $emision = substr($nombre, strrpos($nombre, '-') + 1, 1);
                $huella = ['estilo' => $estilo, 'emision' => $emision, 'formato' => $extension, ...$huella];
                $paginasPdf += $extension === 'pdf' ? $huella['paginas'] : 0;
            } else {
                $huella = ['complementario' => true, 'formato' => $extension, ...$huella];
            }

            $entregables[$nombre] = $huella;
        }

        $recursos = [];
        foreach (ImagenesDeReferencia::CATALOGO as $imagen => [$ancho, $alto, $transparente, $descripcion]) {
            $png = ImagenesDeReferencia::png($imagen);
            $recursos[$imagen] = [
                'ancho' => $ancho, 'alto' => $alto, 'transparente' => $transparente, 'descripcion' => $descripcion,
                'sha256_png' => hash('sha256', $png), 'sha256_pixeles' => ImagenesDeReferencia::huellaDePixeles($png),
            ];
        }

        $principales = array_filter($entregables, fn ($e) => ! isset($e['complementario']));

        return [
            'identificador' => self::IDENTIFICADOR,
            'version_de_datos' => DatosDeReferencia::VERSION_DE_DATOS,
            'descripcion' => 'Referencia documental permanente de Doc’s Studio (fase 8.0.1, P-06). Datos ficticios.',
            'reloj_de_la_prueba' => self::RELOJ.' '.config('app.timezone'),
            'matriz' => [
                'estilos' => GeneradorDeReferencia::estilos(),
                'emisiones' => ['A' => 'emisora 1, logotipo horizontal', 'B' => 'emisora 2, logotipo vertical', 'S' => 'emisora 1 sin logotipo'],
                'formatos' => ['html' => 'autocontenido', 'pdf' => 'pdf'],
                'complementarios' => array_keys(GeneradorDeReferencia::COMPLEMENTARIOS),
            ],
            'resumen' => [
                'entregables_principales' => count($principales),
                'html' => count(array_filter($principales, fn ($e) => $e['formato'] === 'html')),
                'pdf' => count(array_filter($principales, fn ($e) => $e['formato'] === 'pdf')),
                'paginas_pdf' => $paginasPdf,
            ],
            'entorno' => self::entorno(),
            'recursos' => $recursos,
            'entregables' => $entregables,
            'tolerancia_aplicada' => $tolerancia?->aceptadas ?? [],
        ];
    }

    /** ¿Las herramientas que cambian bytes son las mismas que las de la referencia? */
    public static function mismoEntorno(array $esperado, array $actual): bool
    {
        return self::entornoDeBytes($esperado['entorno'] ?? []) === self::entornoDeBytes($actual['entorno'] ?? []);
    }

    /**
     * Fase 8.0.3 (T-78) · Complemento de remuestreo, desde los archivos generados
     * EN EL ENTORNO DE REFERENCIA cuyo manifiesto coincide exactamente con el
     * esperado (lo comprueba quien lo llama, ReferenciaDocumentalTest). Nunca se
     * genera desde resultados de otro entorno.
     *
     * @param  array<string, string>  $archivos
     * @return array<string, mixed>
     */
    public static function complemento(array $archivos, array $manifiesto, string $huellaDelEsperado): array
    {
        $remuestreadas = [];
        foreach (ImagenesDeReferencia::REMUESTREADAS as $id => $r) {
            $remuestreadas[$id] = null;
            foreach ($archivos as $nombre => $ruta) {
                if (! str_ends_with($nombre, '.html') || ! GeneradorDeReferencia::esPrincipal($nombre)) {
                    continue;
                }
                preg_match_all('#data:image/png;base64,([A-Za-z0-9+/=]+)#', (string) file_get_contents($ruta), $m);
                foreach (array_unique($m[1]) as $b64) {
                    $img = imagecreatefromstring((string) base64_decode($b64));
                    if (imagesx($img) === $r['ancho'] && imagesy($img) === $r['alto']) {
                        $pixeles = ImagenesDeReferencia::pixelesArgb($img);
                        $huella = hash('sha256', "{$r['ancho']}x{$r['alto']}".$pixeles);
                        if (! in_array($huella, $manifiesto['entregables'][$nombre]['huellas_de_imagenes'], true)) {
                            throw new \RuntimeException("{$id}: la imagen de {$nombre} no está en el manifiesto");
                        }
                        if ($remuestreadas[$id] !== null && $remuestreadas[$id]['sha256_pixeles'] !== $huella) {
                            throw new \RuntimeException("{$id}: hay dos imágenes distintas de {$r['ancho']} × {$r['alto']}");
                        }
                        $remuestreadas[$id] ??= ['origen' => $r['origen'], 'operacion' => $r['operacion'], 'uso' => $r['uso'],
                            'ancho' => $r['ancho'], 'alto' => $r['alto'], 'sha256_pixeles' => $huella,
                            'formato_pixeles' => 'enteros de GD (alfa de 7 bits, rojo, verde, azul) en «N», fila por fila; gzcompress y base64',
                            'pixeles_argb' => ToleranciaDeRemuestreo::comprimir($pixeles)];
                    }
                    imagedestroy($img);
                }
            }
            if ($remuestreadas[$id] === null) {
                throw new \RuntimeException("{$id}: no aparece en ningún HTML");
            }
        }

        $porDimensiones = [];
        foreach (ImagenesDeReferencia::REMUESTREADAS as $id => $r) {
            $porDimensiones["{$r['ancho']}x{$r['alto']}"] = $id;
        }

        $pdf = [];
        $muestras = [];
        foreach ($manifiesto['entregables'] as $nombre => $e) {
            if ($e['formato'] !== 'pdf') {
                continue;
            }
            $bytes = (string) file_get_contents($archivos[$nombre]);
            $imagenes = [];
            $remuestreadasDelPdf = [];
            foreach ($e['imagenes'] as $i) {
                $id = $porDimensiones["{$i['ancho']}x{$i['alto']}"] ?? null;
                $imagenes[] = [...$i, 'remuestreada' => $id];
                if ($id !== null) {
                    $remuestreadasDelPdf[$i['objeto']] = $id;
                    $muestras[$i['sha256_muestras']] = ['imagen' => $id, 'ancho' => $i['ancho'], 'alto' => $i['alto'],
                        'componentes' => $i['componentes'],
                        'muestras' => ToleranciaDeRemuestreo::comprimir(HuellaDePdf::muestrasDe($bytes, $i['objeto']))];
                }
            }

            $regiones = [];
            foreach ($e['ubicaciones'] as $pagina => $usos) {
                foreach ($usos as $u) {
                    if (! isset($remuestreadasDelPdf[$u['objeto']])) {
                        continue;
                    }
                    if ($u['caja'] === null) {
                        throw new \RuntimeException("{$nombre}: la imagen {$u['objeto']} de la página {$pagina} no tiene una caja simple");
                    }
                    $regiones[$pagina][] = ['imagen' => $remuestreadasDelPdf[$u['objeto']], 'objeto' => $u['objeto'],
                        'caja_pt' => $u['caja']];
                }
            }

            $pdf[$nombre] = [
                'sha256_normalizado' => $e['sha256_normalizado'],
                'sha256_sin_imagenes' => $e['sha256_sin_imagenes'],
                'imagenes' => $imagenes,
                'regiones' => $regiones,
            ];
        }

        $zip = [];
        foreach ($manifiesto['entregables'] as $nombre => $e) {
            if ($e['formato'] === 'zip' && isset($e['entradas']['index.html'])) {
                $zip[$nombre] = ['index.html' => ['sha256' => $e['entradas']['index.html']['sha256'],
                    'sha256_sin_imagenes' => $e['entradas']['index.html']['sha256_sin_imagenes']]];
            }
        }

        return [
            'identificador' => self::IDENTIFICADOR,
            'complemento' => 'remuestreo',
            'version' => 1,
            'descripcion' => 'Complemento de referencia-documental-v1 (fase 8.0.3, T-78): píxeles de las imágenes remuestreadas, '
                .'huellas del PDF sin los flujos de imagen, muestras decodificadas y regiones de esas imágenes. Datos ficticios.',
            'procedencia' => [
                'generado_en' => 'entorno de referencia, con un manifiesto idéntico al esperado (sin diferencias)',
                'sha256_manifiesto_esperado' => $huellaDelEsperado,
                'entorno' => self::entorno(),
                'reloj_de_la_prueba' => self::RELOJ.' '.config('app.timezone'),
                'comando' => 'REFERENCIA_DOCUMENTAL_COMPLEMENTO_CANDIDATO=<archivo> php vendor/bin/phpunit --group referencia-documental',
            ],
            'politica' => [
                'nivel_maximo_por_canal' => ToleranciaDeRemuestreo::NIVEL_MAXIMO,
                'proporcion_maxima_de_pixeles' => ToleranciaDeRemuestreo::PROPORCION_MAXIMA,
                'alcance' => 'solo las imágenes de «imagenes_remuestreadas», con las mismas dimensiones; posición exacta',
                'entorno_de_referencia' => 'comparación exacta, sin tolerancia',
            ],
            'imagenes_remuestreadas' => $remuestreadas,
            'muestras_remuestreadas' => $muestras,
            'pdf' => $pdf,
            'zip' => $zip,
        ];
    }

    /**
     * Compara el manifiesto calculado con el esperado.
     *
     * @return array{diferencias: array<int, string>, avisos: array<int, string>}
     */
    public static function comparar(array $esperado, array $actual, ?array $complemento = null, ?bool $multientorno = null): array
    {
        $d = [];
        $avisos = [];
        $mismoEntorno = self::mismoEntorno($esperado, $actual);
        $multientorno ??= ! $mismoEntorno;

        if ($multientorno && $complemento === null) {
            $d[] = 'entorno distinto del de la referencia y sin complemento de remuestreo: no se puede comparar el contenido de los PDF';
        }
        if ($complemento !== null && ($complemento['identificador'] ?? null) !== ($esperado['identificador'] ?? null)) {
            $d[] = 'el complemento de remuestreo no corresponde a '.($esperado['identificador'] ?? '?');
            $complemento = null;
        }
        if (! $multientorno && ($actual['tolerancia_aplicada'] ?? []) !== []) {
            $d[] = 'se aplicó tolerancia en el entorno de referencia (debe ser exacto)';
        }
        foreach ($actual['tolerancia_aplicada'] ?? [] as $t) {
            $avisos[] = "{$t['contexto']}: {$t['imagen']} ({$t['tipo']}) aceptada con tolerancia: {$t['distintos']} píxeles "
                .'('.round($t['proporcion'] * 100, 2)." %) a {$t['nivel_maximo']} nivel como máximo";
        }

        foreach (['identificador', 'version_de_datos', 'matriz', 'resumen'] as $campo) {
            if (($esperado[$campo] ?? null) !== ($actual[$campo] ?? null)) {
                $d[] = "{$campo}: esperado ".json_encode($esperado[$campo] ?? null, JSON_UNESCAPED_UNICODE)
                    .', obtenido '.json_encode($actual[$campo] ?? null, JSON_UNESCAPED_UNICODE);
            }
        }

        foreach ($esperado['recursos'] ?? [] as $nombre => $r) {
            if (($actual['recursos'][$nombre]['sha256_pixeles'] ?? null) !== $r['sha256_pixeles']) {
                $d[] = "recurso {$nombre}: los píxeles cambiaron";
            }
        }

        $e = $esperado['entregables'] ?? [];
        $a = $actual['entregables'] ?? [];

        foreach (array_diff(array_keys($e), array_keys($a)) as $falta) {
            $d[] = "{$falta}: falta (no se generó)";
        }
        foreach (array_diff(array_keys($a), array_keys($e)) as $sobra) {
            $d[] = "{$sobra}: entregable inesperado";
        }

        foreach (array_intersect(array_keys($e), array_keys($a)) as $nombre) {
            $x = $e[$nombre];
            $y = $a[$nombre];
            $antes = count($d);

            match ($x['formato']) {
                'html' => self::compararHtml($nombre, $x, $y, $d),
                'pdf' => self::compararPdf($nombre, $x, $y, $d, $complemento['pdf'][$nombre] ?? null, $multientorno),
                'zip' => self::compararZip($nombre, $x, $y, $d, $complemento['zip'][$nombre] ?? null, $multientorno),
            };

            // Sin diferencias de contenido, pero con otros bytes: se informa.
            if (count($d) === $antes && isset($x['sha256'], $y['sha256']) && $x['sha256'] !== $y['sha256']) {
                $motivo = $x['formato'] === 'pdf'
                    ? 'solo cambian los metadatos (/Info, /ID) o la compresión'
                    : 'solo cambia la codificación de las imágenes incrustadas (mismos píxeles)';
                $mensaje = "{$nombre}: no es idéntico byte a byte; {$motivo}";

                // En el mismo entorno de herramientas, el HTML debe ser idéntico byte a byte.
                if ($mismoEntorno && ! $multientorno && $x['formato'] === 'html') {
                    $d[] = $mensaje.' (en el mismo entorno se esperaba igualdad exacta)';
                } else {
                    $avisos[] = $mensaje;
                }
            }
        }

        if (! $mismoEntorno) {
            $avisos[] = 'entorno distinto del de la referencia ('.json_encode(self::entornoDeBytes($actual['entorno'] ?? []))
                .'): se compara el contenido normalizado; la igualdad byte a byte no se exige.';
        }

        return ['diferencias' => $d, 'avisos' => $avisos];
    }

    private static function entornoDeBytes(array $entorno): array
    {
        return array_intersect_key($entorno, array_flip(['php', 'dompdf', 'commonmark', 'gd', 'zlib', 'libxml']));
    }

    private static function compararHtml(string $n, array $x, array $y, array &$d): void
    {
        foreach (['titulo', 'generado', 'secciones', 'imagenes_incrustadas', 'recursos_externos', 'recursos_sin_incrustar'] as $campo) {
            if ($x[$campo] !== $y[$campo]) {
                $d[] = "{$n}: «{$campo}» distinto (esperado ".json_encode($x[$campo], JSON_UNESCAPED_UNICODE)
                    .', obtenido '.json_encode($y[$campo], JSON_UNESCAPED_UNICODE).')';
            }
        }
        foreach ($x['paginas'] as $pagina => $huella) {
            if (! isset($y['paginas'][$pagina])) {
                $d[] = "{$n}: falta la página {$pagina}";
            } elseif ($y['paginas'][$pagina] !== $huella) {
                $d[] = "{$n}: el contenido de la página {$pagina} cambió";
            }
        }
        foreach (array_diff(array_keys($y['paginas']), array_keys($x['paginas'])) as $nueva) {
            $d[] = "{$n}: página inesperada {$nueva}";
        }
        if ($x['huellas_de_imagenes'] !== $y['huellas_de_imagenes']) {
            $d[] = "{$n}: cambiaron los píxeles de alguna imagen incrustada (logotipos o capturas)";
        }
        if ($x['sha256_plantilla'] !== $y['sha256_plantilla']) {
            $d[] = "{$n}: la plantilla cambió (estilos, script, portada, cabecera o pie)";
        }
        if ($x['sha256_datos'] !== $y['sha256_datos'] && array_slice($d, -1) === []) {
            $d[] = "{$n}: los datos del documento cambiaron (índice, metadatos de páginas)";
        }
    }

    private static function compararPdf(string $n, array $x, array $y, array &$d, ?array $c = null, bool $multientorno = false): void
    {
        if ($x['paginas'] !== $y['paginas']) {
            $d[] = "{$n}: {$x['paginas']} páginas esperadas, {$y['paginas']} obtenidas";
        }
        if ($x['tamanos'] !== $y['tamanos']) {
            $d[] = "{$n}: tamaño de página distinto (".implode(', ', $x['tamanos']).' → '.implode(', ', $y['tamanos']).')';
        }
        foreach ($x['sha256_paginas'] as $i => $huella) {
            if (isset($y['sha256_paginas'][$i]) && $y['sha256_paginas'][$i] !== $huella) {
                $d[] = "{$n}: la página ".($i + 1).' cambió (flujo de dibujo distinto)';
            }
        }
        if ($x['fuentes'] !== $y['fuentes']) {
            $d[] = "{$n}: fuentes distintas";
        }
        $yaTiene = fn () => str_contains(implode("\n", $d), $n.':');

        if (! $multientorno && $x['sha256_normalizado'] !== $y['sha256_normalizado'] && ! $yaTiene()) {
            $d[] = "{$n}: el contenido cambió fuera de los flujos de página (imágenes, fuentes, enlaces o marcadores)";
        }

        // Fuera del entorno de referencia: el PDF sin los flujos de imagen, exacto, y cada imagen
        // por sus muestras (las remuestreadas, con la tolerancia ya aplicada al calcular la huella).
        // En el entorno de referencia se comprueba igual, para que el complemento no se desvíe.
        if ($c !== null) {
            if (($y['sha256_sin_imagenes'] ?? null) !== $c['sha256_sin_imagenes'] && ! $yaTiene()) {
                $d[] = "{$n}: el contenido cambió fuera de los flujos de página y de las imágenes (fuentes, enlaces, marcadores o diccionarios)";
            }
            $sinMarca = fn (array $l) => array_map(fn ($i) => array_diff_key($i, ['remuestreada' => 0]), $l);
            $esperadas = $sinMarca($c['imagenes']);
            $obtenidas = $y['imagenes'] ?? [];
            if (count($esperadas) !== count($obtenidas)) {
                $d[] = "{$n}: ".count($esperadas).' imágenes esperadas, '.count($obtenidas).' obtenidas';
            } else {
                foreach ($esperadas as $i => $e) {
                    $o = $obtenidas[$i];
                    if ([$e['objeto'], $e['ancho'], $e['alto'], $e['componentes']] !== [$o['objeto'], $o['ancho'], $o['alto'], $o['componentes']]) {
                        $d[] = "{$n}: la imagen {$e['objeto']} cambió de dimensiones o de formato ({$e['ancho']}×{$e['alto']}×{$e['componentes']} → {$o['ancho']}×{$o['alto']}×{$o['componentes']})";
                    } elseif ($e['sha256_muestras'] !== $o['sha256_muestras']) {
                        $d[] = "{$n}: cambiaron los píxeles de la imagen {$e['objeto']} ({$e['ancho']}×{$e['alto']})";
                    }
                }
            }
        }
    }

    private static function compararZip(string $n, array $x, array $y, array &$d, ?array $c = null, bool $multientorno = false): void
    {
        foreach (['rutas_invalidas', 'recursos_faltantes'] as $campo) {
            if ($y[$campo] !== []) {
                $d[] = "{$n}: {$campo}: ".implode(', ', $y[$campo]);
            }
        }
        foreach ($x['entradas'] as $entrada => $h) {
            if (! isset($y['entradas'][$entrada])) {
                $d[] = "{$n}: falta {$entrada}";
            } elseif ($multientorno && isset($c[$entrada]['sha256_sin_imagenes'])) {
                // Fuera del entorno de referencia, el HTML del ZIP se compara sin los bytes de sus imágenes.
                if (($y['entradas'][$entrada]['sha256_sin_imagenes'] ?? null) !== $c[$entrada]['sha256_sin_imagenes']) {
                    $d[] = "{$n}: {$entrada} cambió";
                }
            } elseif (($y['entradas'][$entrada]['sha256_pixeles'] ?? $y['entradas'][$entrada]['sha256'])
                !== ($h['sha256_pixeles'] ?? $h['sha256'])) {
                $d[] = "{$n}: {$entrada} cambió";
            }
        }
        foreach (array_diff(array_keys($y['entradas']), array_keys($x['entradas'])) as $extra) {
            $d[] = "{$n}: archivo inesperado {$extra}";
        }
    }
}
