<?php

namespace App\Services\Import\Word;

use App\Services\Markdown\TiposDeNota;
use Illuminate\Support\Str;
use RuntimeException;
use ZipArchive;

/**
 * Convierte un .docx en la carpeta que ya sabe importar ImportadorDeCarpeta.
 *
 * No toca la base de datos. Produce guia.txt, contenido/<seccion>/*.md e
 * imagenes/, y ahí se detiene: la carpeta es el punto de revisión, porque
 * repartir un documento en páginas es trabajo de criterio y conviene poder
 * corregirlo antes de que nada entre al sistema.
 *
 * La estructura la decide EstructuraDeWord, la misma que usa el validador,
 * para que lo que el comando de validar enseña sea literalmente lo que esto
 * escribe.
 */
class ConvertidorDeWord
{
    /** A partir de cuántas repeticiones una imagen se considera plantilla. */
    private const REPETIDA_ES_MEMBRETE = 3;

    public function __construct(
        private readonly LectorDeWord $lector,
        private readonly EstructuraDeWord $estructura,
        private readonly ValidadorDeWord $validador,
    ) {}

    /**
     * @return array{carpeta: string, titulo: string, secciones: int, paginas: int, imagenes: int, descartadas: int, avisos: array<int, string>}
     */
    public function convertir(string $docx, string $destino, ?string $nombreDelArchivo = null): array
    {
        // El nombre del documento solo se usa como título de respaldo (T-41).
        $revision = $this->validador->revisar($docx, $nombreDelArchivo);
        $bloques = $this->lector->leer($docx);
        $arbol = $this->estructura->armar($bloques, $revision->titulo);

        if ($arbol === []) {
            throw new RuntimeException('El documento no produjo ninguna sección. Córrelo primero por contenido:validar-word.');
        }

        $destino = rtrim(str_replace('\\', '/', $destino), '/');
        $this->prepararCarpeta($destino);

        $medios = $this->extraerImagenes($docx, $destino);
        $avisos = [];
        $usadas = [];
        $paginas = 0;
        $carpetas = [];

        foreach ($arbol as $seccion) {
            $carpetaSeccion = Str::slug($seccion['nombre']) ?: 'seccion-'.(count($carpetas) + 1);
            $carpetas[] = $carpetaSeccion;

            $ruta = $destino.'/contenido/'.$carpetaSeccion;
            @mkdir($ruta, 0777, true);

            $categorias = [];
            $posicion = 0;

            foreach ($seccion['paginas'] as $pagina) {
                $posicion += 10;
                $slug = Str::slug($pagina['titulo']) ?: 'pagina-'.$posicion;

                $armada = $this->armarPagina($pagina, $carpetaSeccion, $slug, $medios, $usadas);

                if ($armada['categoria'] !== null && ! in_array($armada['categoria'], $categorias, true)) {
                    $categorias[] = $armada['categoria'];
                }

                file_put_contents(
                    sprintf('%s/%02d-%s.md', $ruta, $posicion, $slug),
                    $armada['texto'],
                );
                $paginas++;
            }

            file_put_contents($ruta.'/_plataforma.txt', $this->claves([
                'nombre' => $seccion['nombre'],
                'categorias' => implode('|', $categorias),
            ]));
        }

        file_put_contents($destino.'/guia.txt', $this->claves([
            'titulo' => $revision->titulo,
            'plataformas' => implode(',', $carpetas),
        ]));

        // Las que se extrajeron pero ninguna página acabó usando.
        $sobrantes = array_diff(array_keys($medios), $usadas);

        foreach ($sobrantes as $origen) {
            @unlink($destino.'/'.$medios[$origen]);
        }

        if (! $revision->sirve()) {
            $avisos[] = 'El documento tenía errores sin corregir; la carpeta puede salir incompleta.';
        }

        if ($sobrantes) {
            $avisos[] = count($sobrantes).' imágenes quedaron fuera de toda página y no se copiaron.';
        }

        return [
            'carpeta' => $destino,
            'titulo' => $revision->titulo,
            'secciones' => count($arbol),
            'paginas' => $paginas,
            'imagenes' => count($usadas),
            'descartadas' => $this->descartadas,
            'avisos' => $avisos,
        ];
    }

    private int $descartadas = 0;

    /**
     * Arma el .md de una página.
     *
     * @param  array{titulo: string, bloques: array<int, BloqueDeWord>}  $pagina
     * @param  array<string, string>  $medios  ruta en el .docx → ruta relativa en la carpeta
     * @param  array<int, string>  $usadas
     * @return array{texto: string, categoria: ?string}
     */
    private function armarPagina(array $pagina, string $seccion, string $slug, array $medios, array &$usadas): array
    {
        $bloques = $pagina['bloques'];
        $categoria = null;
        $resumen = null;

        // «Categoría: Usuarios» justo bajo el título: va al encabezado, no al cuerpo.
        foreach ($bloques as $i => $bloque) {
            if ($bloque->tipo === 'parrafo' && preg_match('/^categor[ií]a\s*:\s*(.+)$/iu', $bloque->texto, $m)) {
                $categoria = trim($m[1]);
                unset($bloques[$i]);

                break;
            }
        }

        $bloques = array_values($bloques);

        /*
         * El primer párrafo corto es el resumen, que el documento muestra
         * bajo el título. Se saca del cuerpo para no verlo dos veces.
         */
        if (($bloques[0] ?? null)?->tipo === 'parrafo' && mb_strlen($bloques[0]->texto) <= 200) {
            $resumen = $bloques[0]->texto;
            array_shift($bloques);
        }

        $cuerpo = $this->cuerpo($bloques, $seccion, $slug, $medios, $usadas);

        $encabezado = array_filter([
            'titulo' => $pagina['titulo'],
            'resumen' => $resumen,
            'categoria' => $categoria,
        ], fn ($v) => $v !== null && $v !== '');

        return [
            'texto' => "---\n".$this->claves($encabezado)."---\n\n".$cuerpo."\n",
            'categoria' => $categoria,
        ];
    }

    /**
     * @param  array<int, BloqueDeWord>  $bloques
     * @param  array<string, string>  $medios
     * @param  array<int, string>  $usadas
     */
    private function cuerpo(array $bloques, string $seccion, string $slug, array $medios, array &$usadas): string
    {
        $lineas = [];
        $numero = 0;
        $captura = 0;
        $anterior = '';

        foreach ($bloques as $bloque) {
            if ($bloque->tipo !== 'paso') {
                $numero = 0;
            }

            switch ($bloque->tipo) {
                case 'titulo':
                    $lineas[] = str_repeat('#', min(4, max(2, ($bloque->nivel ?? 3) - 1))).' '.$bloque->texto;
                    break;

                case 'parrafo':
                    $lineas[] = $bloque->textoMarcado ?: $bloque->texto;
                    $anterior = $bloque->texto;
                    break;

                case 'paso':
                    $lineas[] = (++$numero).'. '.($bloque->textoMarcado ?: $bloque->texto);
                    break;

                case 'vineta':
                    $lineas[] = '- '.($bloque->textoMarcado ?: $bloque->texto);
                    break;

                case 'nota':
                    $lineas[] = $this->nota($bloque);
                    break;

                case 'tabla':
                    $lineas[] = $this->tabla($bloque->filas);
                    break;

                case 'imagen':
                    foreach ($bloque->imagenes as $origen) {
                        if (! isset($medios[$origen])) {
                            continue;
                        }

                        $usadas[] = $origen;
                        $captura++;
                        $lineas[] = '!['.$this->alt($anterior, $captura).']('.$medios[$origen].')';
                    }
                    break;
            }
        }

        return implode("\n\n", array_filter($lineas, fn (string $l) => trim($l) !== ''));
    }

    /** El texto que presenta la captura sirve de descripción. */
    private function alt(string $anterior, int $numero): string
    {
        $limpio = trim(preg_replace('/\s+/u', ' ', $anterior) ?? '');

        if ($limpio === '') {
            return 'Captura '.$numero;
        }

        return mb_strlen($limpio) > 70 ? mb_substr($limpio, 0, 70).'…' : $limpio;
    }

    /**
     * «Advertencia: se borra» → «> **Advertencia:** se borra».
     *
     * La etiqueta se toma de TiposDeNota, no del texto del documento, para
     * que «Importante:» y «Cuidado:» acaben escritos como el sistema los
     * nombra hoy.
     */
    private function nota(BloqueDeWord $bloque): string
    {
        $texto = $bloque->textoMarcado ?: $bloque->texto;
        $resto = trim((string) preg_replace('/^[^:]{0,30}:\s*/u', '', $texto));

        if ($bloque->tipoDeNota === null || $bloque->tipoDeNota === TiposDeNota::INFORMATIVA) {
            return '> '.($resto !== '' ? $resto : $texto);
        }

        return '> **'.TiposDeNota::etiqueta($bloque->tipoDeNota).':** '.($resto !== '' ? $resto : $texto);
    }

    /** @param  array<int, array<int, string>>  $filas */
    private function tabla(array $filas): string
    {
        if ($filas === []) {
            return '';
        }

        $columnas = max(array_map('count', $filas));
        $linea = function (array $celdas) use ($columnas): string {
            $celdas = array_pad($celdas, $columnas, '');

            return '| '.implode(' | ', array_map(
                fn (string $c) => str_replace('|', '\\|', $c),
                $celdas
            )).' |';
        };

        $salida = [$linea(array_shift($filas)), '|'.str_repeat('---|', $columnas)];

        foreach ($filas as $fila) {
            $salida[] = $linea($fila);
        }

        return implode("\n", $salida);
    }

    /**
     * Saca las imágenes que valen la pena a imagenes/.
     *
     * Se descartan los iconos, las bandas decorativas y las que se repiten
     * tres veces o más, que son el membrete de la plantilla y no contenido.
     *
     * @return array<string, string> ruta en el .docx → ruta relativa en la carpeta
     */
    private function extraerImagenes(string $docx, string $destino): array
    {
        $zip = new ZipArchive;

        if ($zip->open($docx) !== true) {
            return [];
        }

        $huellas = [];
        $datos = [];

        for ($i = 0; $i < $zip->numFiles; $i++) {
            $nombre = (string) $zip->getNameIndex($i);

            if (! str_starts_with($nombre, 'word/media/')) {
                continue;
            }

            $bytes = $zip->getFromIndex($i);

            if ($bytes === false) {
                continue;
            }

            $huella = md5($bytes);
            $huellas[$huella] = ($huellas[$huella] ?? 0) + 1;
            $datos[$nombre] = ['bytes' => $bytes, 'huella' => $huella];
        }

        $zip->close();

        $mapa = [];
        $n = 0;

        foreach ($datos as $nombre => $info) {
            $medida = @getimagesizefromstring($info['bytes']);

            if ($medida === false
                || ! $this->validador->esAprovechable((int) $medida[0], (int) $medida[1])
                || $huellas[$info['huella']] >= self::REPETIDA_ES_MEMBRETE) {
                $this->descartadas++;

                continue;
            }

            $extension = match ($medida[2]) {
                IMAGETYPE_JPEG => 'jpg',
                IMAGETYPE_GIF => 'gif',
                IMAGETYPE_WEBP => 'webp',
                default => 'png',
            };

            $relativa = sprintf('imagenes/captura-%03d.%s', ++$n, $extension);
            file_put_contents($destino.'/'.$relativa, $info['bytes']);
            $mapa[$nombre] = $relativa;
        }

        return $mapa;
    }

    private function prepararCarpeta(string $destino): void
    {
        foreach (['', '/contenido', '/imagenes', '/documentos'] as $sub) {
            if (! is_dir($destino.$sub) && ! @mkdir($destino.$sub, 0777, true) && ! is_dir($destino.$sub)) {
                throw new RuntimeException("No se pudo crear la carpeta {$destino}{$sub}.");
            }
        }
    }

    /** @param  array<string, string>  $claves */
    private function claves(array $claves): string
    {
        $lineas = '';

        foreach ($claves as $clave => $valor) {
            $lineas .= $clave.': '.str_replace(["\r", "\n"], ' ', (string) $valor)."\n";
        }

        return $lineas;
    }
}
