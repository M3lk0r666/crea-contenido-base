<?php

namespace App\Services\Media;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Guarda los logos de la empresa y de los clientes.
 *
 * Viajan dentro del documento entregado (en base64), así que se reducen al
 * alto con el que se muestran: un logo de 2000 px engordaría cada archivo
 * sin que se vea mejor. El PNG conserva su transparencia.
 */
class AlmacenDeLogos
{
    /** Doble del alto con el que se dibuja en la barra, para pantallas nítidas. */
    private const ALTO = 96;

    // Sin SVG a propósito: el logo se incrusta en el documento y un SVG
    // puede traer scripts dentro.
    public const EXTENSIONES = ['png', 'jpg', 'jpeg', 'webp'];

    public function reglaDeValidacion(): array
    {
        // ContenidoReal mira dentro del archivo (6.6.6.1): «image» y «mimes»
        // dejaban pasar un texto con extensión de imagen.
        return ['nullable', 'image', 'mimes:'.implode(',', self::EXTENSIONES), 'max:2048', new \App\Rules\ContenidoReal(['imagen'])];
    }

    /** Guarda el archivo y devuelve su ruta dentro del disco público. */
    public function guardar(UploadedFile $archivo, string $prefijo): string
    {
        $destino = 'logos/'.$prefijo.'-'.Str::random(8).'.png';

        $reducido = $this->reducir($archivo->getRealPath());

        Storage::disk('public')->put(
            $destino,
            $reducido ?? (string) file_get_contents($archivo->getRealPath())
        );

        return $destino;
    }

    public function eliminar(?string $ruta): void
    {
        if (filled($ruta) && Storage::disk('public')->exists($ruta)) {
            Storage::disk('public')->delete($ruta);
        }
    }

    public function url(?string $ruta): ?string
    {
        return filled($ruta) ? Storage::disk('public')->url($ruta) : null;
    }

    /**
     * La URL solo si el archivo sigue en el disco (fase 7.0, T-14): para que
     * un logotipo borrado a mano no se pinte como imagen rota en el portal;
     * en su lugar salen las iniciales.
     */
    public function urlSiExiste(?string $ruta): ?string
    {
        return filled($ruta) && Storage::disk('public')->exists($ruta) ? $this->url($ruta) : null;
    }

    /** El logo tal como viaja dentro del documento entregado. */
    public function incrustado(?string $ruta): ?string
    {
        if (blank($ruta) || ! Storage::disk('public')->exists($ruta)) {
            return null;
        }

        return 'data:image/png;base64,'.base64_encode((string) Storage::disk('public')->get($ruta));
    }

    /** Reduce al alto de la barra conservando la transparencia. Null si no se pudo. */
    private function reducir(string $origen): ?string
    {
        if (! extension_loaded('gd')) {
            return null;
        }

        $info = @getimagesize($origen);

        if (! $info) {
            return null;
        }

        [$ancho, $alto] = $info;

        $imagen = match ($info['mime'] ?? '') {
            'image/jpeg' => @imagecreatefromjpeg($origen),
            'image/png' => @imagecreatefrompng($origen),
            'image/webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($origen) : false,
            default => false,
        };

        if (! $imagen || $alto < 1) {
            return null;
        }

        $nuevoAlto = min($alto, self::ALTO);
        $nuevoAncho = max(1, (int) round($ancho * ($nuevoAlto / $alto)));

        $destino = imagecreatetruecolor($nuevoAncho, $nuevoAlto);

        imagealphablending($destino, false);
        imagesavealpha($destino, true);
        imagefill($destino, 0, 0, imagecolorallocatealpha($destino, 0, 0, 0, 127));
        imagecopyresampled($destino, $imagen, 0, 0, 0, 0, $nuevoAncho, $nuevoAlto, $ancho, $alto);

        ob_start();
        imagepng($destino, null, 9);
        $contenido = (string) ob_get_clean();

        imagedestroy($imagen);
        imagedestroy($destino);

        return $contenido !== '' ? $contenido : null;
    }
}
