<?php

namespace Tests\Soporte\ReferenciaDocumental;

use RuntimeException;

/**
 * Fase 8.0.1 (P-06) · Imágenes ficticias de la referencia documental.
 *
 * Se dibujan con GD cada vez, a partir de este código: no hay binarios en el
 * repositorio. Así la referencia no depende de archivos sueltos y la copia al
 * equipo (que agrega metadatos de procedencia a las imágenes) no la altera.
 * Solo figuras geométricas y colores planos; ningún logotipo real.
 */
final class ImagenesDeReferencia
{
    /** nombre => [ancho, alto, ¿transparente?, descripción] */
    public const CATALOGO = [
        'logo-horizontal' => [360, 96, true, 'Logotipo horizontal con fondo transparente (emisora A)'],
        'logo-vertical' => [96, 160, true, 'Logotipo vertical con fondo transparente (emisora B, caso de T-58)'],
        'logo-cuadrado' => [128, 128, false, 'Logotipo cuadrado opaco (cliente)'],
        'logo-claro' => [240, 80, true, 'Logotipo claro (blanco) con transparencia (cliente)'],
        'captura-panel' => [800, 500, false, 'Captura de pantalla opaca (contenido)'],
        'diagrama-transparente' => [400, 260, true, 'Diagrama con transparencia (contenido)'],
    ];

    /**
     * Fase 8.0.3 (T-78) · Las únicas imágenes que el portal REMUESTREA al guardar
     * los datos de referencia (AlmacenDeLogos::reducir: alto máximo de 96 px con
     * imagecopyresampled). logo-horizontal ya mide 96 px de alto y no cambia de
     * tamaño, así que no está en la lista. Son las únicas a las que se aplica la
     * tolerancia de ToleranciaDeRemuestreo.
     */
    public const REMUESTREADAS = [
        'logo-emisora-b' => ['origen' => 'logo-vertical', 'ancho' => 58, 'alto' => 96,
            'operacion' => 'AlmacenDeLogos::reducir (alto máximo 96 px, imagecopyresampled): 96 × 160 → 58 × 96',
            'uso' => 'logotipo de la emisora 2 (emisión B)'],
        'logo-cliente' => ['origen' => 'logo-cuadrado', 'ancho' => 96, 'alto' => 96,
            'operacion' => 'AlmacenDeLogos::reducir (alto máximo 96 px, imagecopyresampled): 128 × 128 → 96 × 96',
            'uso' => 'logotipo del cliente (todas las emisiones)'],
    ];

    /** Bytes PNG de una imagen del catálogo. */
    public static function png(string $nombre): string
    {
        if (! extension_loaded('gd')) {
            throw new RuntimeException('La referencia documental necesita la extensión gd de PHP.');
        }

        [$ancho, $alto, $transparente] = self::CATALOGO[$nombre]
            ?? throw new RuntimeException("Imagen desconocida: {$nombre}");

        $img = imagecreatetruecolor($ancho, $alto);
        imagealphablending($img, false);
        imagesavealpha($img, true);

        $fondo = $transparente
            ? imagecolorallocatealpha($img, 0, 0, 0, 127)
            : imagecolorallocate($img, 255, 255, 255);
        imagefilledrectangle($img, 0, 0, $ancho - 1, $alto - 1, $fondo);
        imagealphablending($img, true);

        self::dibujar($img, $nombre, $ancho, $alto);

        ob_start();
        imagepng($img, null, 9);
        $bytes = (string) ob_get_clean();
        imagedestroy($img);

        return $bytes;
    }

    /** Huella de los píxeles (RGBA), independiente de cómo se comprimió el PNG. */
    public static function huellaDePixeles(string $bytesPng): string
    {
        $img = imagecreatefromstring($bytesPng);
        $huella = hash('sha256', imagesx($img).'x'.imagesy($img).self::pixelesArgb($img));
        imagedestroy($img);

        return $huella;
    }

    /**
     * Los píxeles como enteros de GD (alfa de 7 bits, rojo, verde, azul)
     * empaquetados en «N», fila por fila. Es lo que resume huellaDePixeles
     * (la misma huella que en la 8.0.1) y lo que compara la tolerancia de T-78.
     */
    public static function pixelesArgb(\GdImage $img): string
    {
        $ancho = imagesx($img);
        $alto = imagesy($img);
        $pixeles = '';
        for ($y = 0; $y < $alto; $y++) {
            for ($x = 0; $x < $ancho; $x++) {
                $pixeles .= pack('N', imagecolorat($img, $x, $y));
            }
        }

        return $pixeles;
    }

    private static function dibujar(\GdImage $img, string $nombre, int $w, int $h): void
    {
        $c = fn (int $r, int $g, int $b, int $a = 0) => imagecolorallocatealpha($img, $r, $g, $b, $a);

        match ($nombre) {
            'logo-horizontal' => (function () use ($img, $c, $h) {
                imagefilledellipse($img, 48, 48, 80, 80, $c(11, 87, 208));
                imagefilledellipse($img, 72, 48, 64, 64, $c(20, 20, 20, 30));
                imagefilledrectangle($img, 110, 26, 340, 42, $c(11, 87, 208));
                imagefilledrectangle($img, 110, 54, 280, 66, $c(90, 90, 90));
                imagefilledrectangle($img, 110, $h - 18, 220, $h - 12, $c(90, 90, 90, 60));
            })(),
            'logo-vertical' => (function () use ($img, $c) {
                imagefilledpolygon($img, [48, 10, 86, 70, 10, 70], $c(46, 125, 50));
                imagefilledpolygon($img, [48, 40, 90, 110, 6, 110], $c(27, 94, 32));
                imagefilledrectangle($img, 42, 110, 54, 128, $c(93, 64, 55));
                imagefilledrectangle($img, 12, 138, 84, 150, $c(46, 125, 50, 40));
            })(),
            'logo-cuadrado' => (function () use ($img, $c) {
                imagefilledrectangle($img, 8, 8, 119, 119, $c(242, 153, 74));
                imagefilledrectangle($img, 24, 24, 63, 63, $c(255, 255, 255));
                imagefilledrectangle($img, 64, 64, 103, 103, $c(255, 255, 255));
                imagerectangle($img, 8, 8, 119, 119, $c(120, 70, 20));
            })(),
            'logo-claro' => (function () use ($img, $c) {
                imagefilledellipse($img, 40, 40, 56, 56, $c(255, 255, 255));
                imagefilledrectangle($img, 80, 28, 228, 40, $c(255, 255, 255));
                imagefilledrectangle($img, 80, 48, 190, 56, $c(240, 240, 240, 20));
            })(),
            'captura-panel' => (function () use ($img, $c, $w, $h) {
                imagefilledrectangle($img, 0, 0, $w - 1, 47, $c(36, 41, 56));
                imagefilledrectangle($img, 0, 48, 179, $h - 1, $c(240, 237, 230));
                foreach ([80, 120, 160, 200] as $i => $y) {
                    imagefilledrectangle($img, 20, $y, 150, $y + 14, $c(130, 115, 79, $i * 20));
                }
                imagefilledrectangle($img, 210, 80, 770, 200, $c(250, 250, 250));
                imagerectangle($img, 210, 80, 770, 200, $c(200, 200, 200));
                imagefilledrectangle($img, 210, 230, 480, 470, $c(11, 87, 208, 50));
                imagefilledrectangle($img, 500, 230, 770, 470, $c(46, 125, 50, 50));
                imagefilledellipse($img, 740, 24, 28, 28, $c(255, 255, 255));
            })(),
            'diagrama-transparente' => (function () use ($img, $c) {
                imagesetthickness($img, 4);
                imagerectangle($img, 20, 90, 120, 170, $c(11, 87, 208));
                imagerectangle($img, 280, 90, 380, 170, $c(46, 125, 50));
                imageline($img, 120, 130, 280, 130, $c(90, 90, 90));
                imagefilledpolygon($img, [280, 130, 262, 120, 262, 140], $c(90, 90, 90));
                imagefilledellipse($img, 200, 50, 60, 60, $c(242, 153, 74, 40));
            })(),
        };
    }
}
