<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;
use ZipArchive;

/**
 * Comprueba que lo que hay dentro del archivo es lo que dice su extensión
 * (fase 6.6.6.1, T-34).
 *
 * `mimes` e `image` deciden con el tipo que adivina finfo y, cuando finfo
 * duda (un texto: «text/plain»), con la extensión: así pasaba un texto
 * llamado «captura.png». Esta regla mira el contenido:
 *
 *  - imagen: getimagesize reconoce un PNG, JPEG, GIF o WebP que coincide
 *    con la extensión, con medidas razonables, y GD puede decodificarla
 *    entera (una PNG truncada o un JPEG roto no pasan);
 *  - pdf: cabecera %PDF-x.y al principio, y al final startxref con un
 *    desplazamiento dentro del archivo y %%EOF, y al menos un objeto;
 *  - docx: un ZIP que se abre, con [Content_Types].xml y word/document.xml
 *    (y que no sea un Excel o un PowerPoint renombrado), sin demasiadas entradas ni un tamaño
 *    descomprimido desproporcionado (bombas de compresión).
 *
 * No modifica el archivo: solo lo lee.
 */
class ContenidoReal implements ValidationRule
{
    /** Más píxeles que esto no se decodifica (≈ 160 MB de memoria con GD). */
    public const MEGAPIXELES_MAXIMOS = 40;

    public const LADO_MAXIMO = 20000;

    public const DOCX_ENTRADAS_MAXIMAS = 10000;

    public const DOCX_DESCOMPRIMIDO_MAXIMO = 512 * 1024 * 1024;

    public const DOCX_PROPORCION_MAXIMA = 100;

    private const IMAGENES = [
        IMAGETYPE_PNG => ['png'],
        IMAGETYPE_JPEG => ['jpg', 'jpeg'],
        IMAGETYPE_GIF => ['gif'],
        IMAGETYPE_WEBP => ['webp'],
    ];

    /** @param  array<int, 'imagen'|'pdf'|'docx'>  $tipos */
    public function __construct(private array $tipos)
    {
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! $value instanceof UploadedFile) {
            $fail('El :attribute no es un archivo.');

            return;
        }

        if ($motivo = $this->motivo($value->getRealPath() ?: '', $value->getClientOriginalExtension())) {
            $fail($motivo);
        }
    }

    /** Null si el archivo es válido; si no, por qué no. */
    public function motivo(string $ruta, string $extension): ?string
    {
        $extension = strtolower($extension);

        if ($ruta === '' || ! is_file($ruta) || ! is_readable($ruta)) {
            return 'No se pudo leer el archivo.';
        }

        if ($extension === 'pdf') {
            return in_array('pdf', $this->tipos, true) ? $this->pdf($ruta) : 'Ese tipo de archivo no se admite aquí.';
        }

        if ($extension === 'docx') {
            return in_array('docx', $this->tipos, true) ? $this->docx($ruta) : 'Ese tipo de archivo no se admite aquí.';
        }

        if (in_array($extension, ['png', 'jpg', 'jpeg', 'gif', 'webp'], true)) {
            return in_array('imagen', $this->tipos, true) ? $this->imagen($ruta, $extension) : 'Ese tipo de archivo no se admite aquí.';
        }

        return 'Ese tipo de archivo no se admite aquí.';
    }

    private function imagen(string $ruta, string $extension): ?string
    {
        $info = @getimagesize($ruta);

        if ($info === false || ! isset(self::IMAGENES[$info[2]])) {
            return 'El archivo no es una imagen PNG, JPG, GIF o WebP válida.';
        }

        if (! in_array($extension, self::IMAGENES[$info[2]], true)) {
            return 'El contenido de la imagen no coincide con su extensión.';
        }

        [$ancho, $alto] = $info;

        if ($ancho < 1 || $alto < 1 || $ancho > self::LADO_MAXIMO || $alto > self::LADO_MAXIMO
            || $ancho * $alto > self::MEGAPIXELES_MAXIMOS * 1_000_000) {
            return 'La imagen es demasiado grande (máximo '.self::MEGAPIXELES_MAXIMOS.' megapíxeles).';
        }

        return $this->decodifica($ruta, $info[2]) ? null : 'La imagen está dañada o incompleta.';
    }

    /** GD tiene que poder leerla entera; sin GD (o sin ese formato) basta getimagesize. */
    private function decodifica(string $ruta, int $tipo): bool
    {
        $soporte = [IMAGETYPE_PNG => IMG_PNG, IMAGETYPE_JPEG => IMG_JPG, IMAGETYPE_GIF => IMG_GIF, IMAGETYPE_WEBP => IMG_WEBP];

        if (! extension_loaded('gd') || ! (imagetypes() & $soporte[$tipo])) {
            return true;
        }

        // Por defecto GD acepta un JPEG truncado con un aviso; aquí no.
        $antes = ini_set('gd.jpeg_ignore_warning', '0');

        try {
            $imagen = match ($tipo) {
                IMAGETYPE_PNG => @imagecreatefrompng($ruta),
                IMAGETYPE_JPEG => @imagecreatefromjpeg($ruta),
                IMAGETYPE_GIF => @imagecreatefromgif($ruta),
                IMAGETYPE_WEBP => @imagecreatefromwebp($ruta),
            };
        } catch (\Throwable) {
            $imagen = false;
        } finally {
            if ($antes !== false) {
                ini_set('gd.jpeg_ignore_warning', $antes);
            }
        }

        if ($imagen === false) {
            return false;
        }

        imagedestroy($imagen);

        return true;
    }

    private function pdf(string $ruta): ?string
    {
        $tamano = filesize($ruta);
        $manejador = fopen($ruta, 'rb');

        if ($manejador === false || $tamano < 64) {
            return 'El archivo no es un PDF válido.';
        }

        $inicio = (string) fread($manejador, 1024);
        fseek($manejador, max(0, $tamano - 2048));
        $final = (string) fread($manejador, 2048);
        fclose($manejador);

        if (! preg_match('/%PDF-[12]\.\d/', $inicio)) {
            return 'El archivo no es un PDF válido.';
        }

        if (! preg_match('/startxref\s+(\d+)\s+%%EOF\s*$/', $final, $m) || (int) $m[1] >= $tamano) {
            return 'El PDF está incompleto o dañado.';
        }

        // Al menos un objeto completo («n g obj … endobj»).
        $contenido = (string) file_get_contents($ruta, false, null, 0, min($tamano, 4 * 1024 * 1024));

        if (! preg_match('/\d+\s+\d+\s+obj\b/', $contenido) || ! str_contains($contenido, 'endobj')) {
            return 'El PDF está incompleto o dañado.';
        }

        return null;
    }

    private function docx(string $ruta): ?string
    {
        if (! class_exists(ZipArchive::class)) {
            return null; // El importador tampoco podría abrirlo; él avisa.
        }

        $zip = new ZipArchive;

        if ($zip->open($ruta) !== true) {
            return 'El archivo no es un documento de Word (.docx) válido.';
        }

        try {
            if ($zip->numFiles < 1 || $zip->numFiles > self::DOCX_ENTRADAS_MAXIMAS) {
                return 'El documento de Word tiene una estructura no admitida.';
            }

            $descomprimido = 0;
            $comprimido = 0;

            for ($i = 0; $i < $zip->numFiles; $i++) {
                $entrada = $zip->statIndex($i);

                if ($entrada === false) {
                    return 'El documento de Word está dañado.';
                }

                $descomprimido += (int) $entrada['size'];
                $comprimido += (int) $entrada['comp_size'];
            }

            if ($descomprimido > self::DOCX_DESCOMPRIMIDO_MAXIMO
                || ($comprimido > 0 && $descomprimido / $comprimido > self::DOCX_PROPORCION_MAXIMA)) {
                return 'El documento de Word es demasiado grande al descomprimirlo.';
            }

            $tipos = $zip->getFromName('[Content_Types].xml');

            // Lo que el importador necesita: el índice de tipos y word/document.xml.
            // Un Excel o un PowerPoint renombrados no pasan.
            if ($tipos === false || $zip->locateName('word/document.xml') === false
                || str_contains($tipos, 'spreadsheetml.sheet.main') || str_contains($tipos, 'presentationml.presentation.main')) {
                return 'El archivo no es un documento de Word (.docx) válido.';
            }
        } finally {
            $zip->close();
        }

        return null;
    }
}
