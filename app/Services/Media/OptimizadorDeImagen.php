<?php

namespace App\Services\Media;

/**
 * Redimensiona imágenes con GD, sin dependencias externas.
 * Se usa para las miniaturas del panel y, al construir, para aligerar
 * las capturas cuando el proyecto lo pide.
 */
class OptimizadorDeImagen
{
    public function disponible(): bool
    {
        return extension_loaded('gd');
    }

    /** Genera una miniatura JPG. Devuelve false si no se pudo. */
    public function miniatura(string $origen, string $destino, int $anchoMaximo): bool
    {
        return $this->redimensionar($origen, $destino, $anchoMaximo, 72, true);
    }

    /**
     * Copia la imagen reducida al ancho indicado.
     * Si ya es más angosta, la deja igual.
     */
    public function redimensionar(string $origen, string $destino, int $anchoMaximo, int $calidad = 82, bool $forzarJpg = false): bool
    {
        if (! $this->disponible() || ! is_file($origen)) {
            return false;
        }

        $info = @getimagesize($origen);

        if (! $info) {
            return false;
        }

        [$ancho, $alto] = $info;
        $imagen = $this->abrir($origen, $info['mime'] ?? '');

        if (! $imagen) {
            return false;
        }

        $this->crearCarpeta($destino);

        // Más angosta que el límite: se copia tal cual, salvo que haga falta JPG.
        if ($ancho <= $anchoMaximo && ! $forzarJpg) {
            imagedestroy($imagen);

            return copy($origen, $destino);
        }

        $nuevoAncho = min($ancho, $anchoMaximo);
        $nuevoAlto = (int) round($alto * ($nuevoAncho / $ancho));

        $destinoImg = imagecreatetruecolor($nuevoAncho, $nuevoAlto);

        // Fondo blanco: las capturas con transparencia no deben salir en negro.
        $blanco = imagecolorallocate($destinoImg, 255, 255, 255);
        imagefilledrectangle($destinoImg, 0, 0, $nuevoAncho, $nuevoAlto, $blanco);
        imagecopyresampled($destinoImg, $imagen, 0, 0, 0, 0, $nuevoAncho, $nuevoAlto, $ancho, $alto);

        $ok = imagejpeg($destinoImg, $destino, $calidad);

        imagedestroy($imagen);
        imagedestroy($destinoImg);

        return $ok;
    }

    /**
     * Reduce una imagen que ya está en memoria, conservando su formato.
     *
     * Se conserva el formato a propósito: al construir, el HTML ya apunta a
     * «imagenes/alta-1.png» y cambiar el archivo a JPEG dejaría un nombre que
     * miente. El ahorro viene del tamaño, que es donde está el peso.
     *
     * Devuelve el contenido original si no se puede reducir o si ya es chica.
     */
    public function comprimirContenido(string $binario, string $mime, int $anchoMaximo, int $calidad = 82): string
    {
        if (! $this->disponible() || $binario === '') {
            return $binario;
        }

        $imagen = @imagecreatefromstring($binario);

        if (! $imagen) {
            return $binario;
        }

        $ancho = imagesx($imagen);
        $alto = imagesy($imagen);

        if ($ancho <= $anchoMaximo) {
            imagedestroy($imagen);

            return $binario;
        }

        $nuevoAncho = $anchoMaximo;
        $nuevoAlto = max(1, (int) round($alto * ($nuevoAncho / $ancho)));

        $destino = imagecreatetruecolor($nuevoAncho, $nuevoAlto);

        // Sin esto, un PNG con transparencia saldría con fondo negro.
        imagealphablending($destino, false);
        imagesavealpha($destino, true);
        imagefill($destino, 0, 0, imagecolorallocatealpha($destino, 0, 0, 0, 127));
        imagecopyresampled($destino, $imagen, 0, 0, 0, 0, $nuevoAncho, $nuevoAlto, $ancho, $alto);

        ob_start();

        $ok = match ($mime) {
            'image/jpeg' => imagejpeg($destino, null, $calidad),
            'image/webp' => function_exists('imagewebp') ? imagewebp($destino, null, $calidad) : false,
            'image/gif' => imagegif($destino),
            default => imagepng($destino, null, 8),
        };

        $resultado = (string) ob_get_clean();

        imagedestroy($imagen);
        imagedestroy($destino);

        // Si el "comprimido" pesa más (pasa con capturas planas), se deja el original.
        return $ok && $resultado !== '' && strlen($resultado) < strlen($binario)
            ? $resultado
            : $binario;
    }

    private function abrir(string $archivo, string $mime): mixed
    {
        return match ($mime) {
            'image/jpeg' => @imagecreatefromjpeg($archivo),
            'image/png' => @imagecreatefrompng($archivo),
            'image/gif' => @imagecreatefromgif($archivo),
            'image/webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($archivo) : false,
            default => false,
        };
    }

    private function crearCarpeta(string $archivo): void
    {
        $carpeta = dirname($archivo);

        if (! is_dir($carpeta)) {
            @mkdir($carpeta, 0775, true);
        }
    }
}
