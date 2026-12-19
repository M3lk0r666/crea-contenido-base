<?php

namespace Tests\Soporte\ReferenciaDocumental;

use RuntimeException;

/**
 * Fase 8.0.3 (T-78) · Tolerancia acotada para las imágenes que el portal
 * REMUESTREA al guardarlas (AlmacenDeLogos::reducir, imagecopyresampled).
 *
 * Distintas compilaciones de GD (la incluida en PHP para Windows frente a libgd
 * 2.3.3) redondean distinto al remuestrear: el mismo logotipo reducido sale con
 * algunos píxeles a 1 nivel de diferencia. Esta clase permite esa diferencia y
 * NADA más:
 *
 *  - solo para las imágenes de la lista del complemento de la referencia
 *    («imagenes_remuestreadas»), cada una con su origen y su operación;
 *  - mismas dimensiones exactas;
 *  - como máximo 1 nivel por canal (rojo, verde, azul y alfa de GD);
 *  - como máximo el 5 % de los píxeles de la imagen;
 *  - la posición no se tolera: la imagen aceptada se sustituye por la huella de
 *    la de referencia y la plantilla, las páginas y los flujos del PDF se siguen
 *    comparando exactos (si la imagen cambió de sitio, la huella cambia).
 *
 * Los recursos originales (las 6 imágenes de entrada) y cualquier otra imagen se
 * comparan por igualdad exacta de píxeles. En el entorno de referencia no se usa
 * esta clase: la comparación es exacta (ManifiestoDeReferencia::comparar).
 *
 * Los píxeles de referencia salen del complemento
 * tests/Fixtures/ReferenciaDocumental/referencia-documental-v1.remuestreo.json,
 * generado en el entorno de referencia con un manifiesto idéntico al esperado
 * (ver su «procedencia»). Nunca se generan desde los resultados candidatos.
 */
final class ToleranciaDeRemuestreo
{
    public const NIVEL_MAXIMO = 1;

    public const PROPORCION_MAXIMA = 0.05;

    /** @var array<string, array{ancho: int, alto: int, sha256_pixeles: string, pixeles: string}> */
    private array $imagenes = [];

    /** @var array<string, array{ancho: int, alto: int, componentes: int, imagen: string, muestras: string}> */
    private array $muestras = [];

    /** @var list<array<string, mixed>> diferencias aceptadas, para informarlas */
    public array $aceptadas = [];

    public static function ruta(): string
    {
        return base_path('tests/Fixtures/ReferenciaDocumental/'.ManifiestoDeReferencia::IDENTIFICADOR.'.remuestreo.json');
    }

    /** @return array<string, mixed> */
    public static function complemento(): array
    {
        $ruta = self::ruta();
        if (! is_file($ruta)) {
            throw new RuntimeException('Falta el complemento de remuestreo de la referencia: '.$ruta);
        }

        return json_decode((string) file_get_contents($ruta), true, flags: JSON_THROW_ON_ERROR);
    }

    public static function desdeComplemento(?array $complemento = null): self
    {
        $c = $complemento ?? self::complemento();
        $t = new self;

        foreach ($c['imagenes_remuestreadas'] as $id => $i) {
            $t->imagenes[$id] = [
                'ancho' => $i['ancho'], 'alto' => $i['alto'], 'sha256_pixeles' => $i['sha256_pixeles'],
                'pixeles' => self::descomprimir($i['pixeles_argb']),
            ];
        }
        foreach ($c['muestras_remuestreadas'] as $huella => $m) {
            $t->muestras[$huella] = [
                'ancho' => $m['ancho'], 'alto' => $m['alto'], 'componentes' => $m['componentes'],
                'imagen' => $m['imagen'], 'muestras' => self::descomprimir($m['muestras']),
            ];
        }

        return $t;
    }

    /** ¿Es una huella de las imágenes remuestreadas de la referencia? */
    public function esRemuestreada(string $huella): bool
    {
        foreach ($this->imagenes as $i) {
            if ($i['sha256_pixeles'] === $huella) {
                return true;
            }
        }

        return isset($this->muestras[$huella]);
    }

    /**
     * Huella con la que se compara una imagen incrustada (HTML o ZIP): la suya,
     * o la de la imagen remuestreada de referencia si difiere solo dentro de la
     * tolerancia.
     */
    public function huellaDeImagen(string $png, string $contexto): string
    {
        $huella = ImagenesDeReferencia::huellaDePixeles($png);
        if ($this->esRemuestreada($huella)) {
            return $huella;
        }

        $img = @imagecreatefromstring($png);
        if (! $img) {
            return $huella;
        }
        $ancho = imagesx($img);
        $alto = imagesy($img);

        foreach ($this->imagenes as $id => $ref) {
            if ($ref['ancho'] !== $ancho || $ref['alto'] !== $alto) {
                continue;
            }
            $candidata = ImagenesDeReferencia::pixelesArgb($img);
            $medida = self::medir($ref['pixeles'], $candidata, 4, true);
            if (self::dentro($medida, $ancho * $alto)) {
                $this->aceptadas[] = ['contexto' => $contexto, 'imagen' => $id, 'tipo' => 'imagen incrustada', ...$medida,
                    'proporcion' => round($medida['distintos'] / ($ancho * $alto), 4)];
                imagedestroy($img);

                return $ref['sha256_pixeles'];
            }
        }
        imagedestroy($img);

        return $huella;
    }

    /**
     * Huella de las muestras de una imagen de PDF (ya sin predictor): la suya, o
     * la de referencia si es una de las remuestreadas y difiere solo dentro de la
     * tolerancia.
     */
    public function huellaDeMuestras(int $ancho, int $alto, int $componentes, string $muestras, string $contexto): string
    {
        $huella = HuellaDePdf::huellaDeMuestras($ancho, $alto, $componentes, $muestras);
        if (isset($this->muestras[$huella])) {
            return $huella;
        }

        foreach ($this->muestras as $ref => $m) {
            if ($m['ancho'] !== $ancho || $m['alto'] !== $alto || $m['componentes'] !== $componentes) {
                continue;
            }
            $medida = self::medir($m['muestras'], $muestras, $componentes, false);
            if (self::dentro($medida, $ancho * $alto)) {
                $this->aceptadas[] = ['contexto' => $contexto, 'imagen' => $m['imagen'], 'tipo' => "imagen del PDF ({$componentes} canales)",
                    ...$medida, 'proporcion' => round($medida['distintos'] / ($ancho * $alto), 4)];

                return $ref;
            }
        }

        return $huella;
    }

    /**
     * Píxeles distintos y nivel máximo de diferencia.
     *
     * @return array{distintos: int, nivel_maximo: int}
     */
    public static function medir(string $a, string $b, int $canales, bool $argbGd): array
    {
        if (strlen($a) !== strlen($b)) {
            return ['distintos' => PHP_INT_MAX, 'nivel_maximo' => PHP_INT_MAX];
        }

        $distintos = 0;
        $maximo = 0;
        if ($argbGd) {
            // Enteros de GD empaquetados («N»): alfa (7 bits), rojo, verde, azul.
            $x = unpack('N*', $a);
            $y = unpack('N*', $b);
            foreach ($x as $i => $p) {
                $q = $y[$i];
                if ($p === $q) {
                    continue;
                }
                $distintos++;
                for ($d = 0; $d < 32; $d += 8) {
                    $maximo = max($maximo, abs((($p >> $d) & 0xFF) - (($q >> $d) & 0xFF)));
                }
            }
        } else {
            $total = strlen($a);
            for ($i = 0; $i < $total; $i += $canales) {
                $distinto = false;
                for ($c = 0; $c < $canales; $c++) {
                    $diferencia = abs(ord($a[$i + $c]) - ord($b[$i + $c]));
                    if ($diferencia > 0) {
                        $distinto = true;
                        $maximo = max($maximo, $diferencia);
                    }
                }
                $distintos += $distinto ? 1 : 0;
            }
        }

        return ['distintos' => $distintos, 'nivel_maximo' => $maximo];
    }

    public static function dentro(array $medida, int $pixeles): bool
    {
        return $medida['nivel_maximo'] <= self::NIVEL_MAXIMO
            && $medida['distintos'] <= floor(self::PROPORCION_MAXIMA * $pixeles);
    }

    public static function comprimir(string $bytes): string
    {
        return base64_encode((string) gzcompress($bytes, 9));
    }

    public static function descomprimir(string $texto): string
    {
        $bytes = gzuncompress((string) base64_decode($texto, true));
        if ($bytes === false) {
            throw new RuntimeException('Datos comprimidos no válidos en el complemento de remuestreo');
        }

        return $bytes;
    }
}
