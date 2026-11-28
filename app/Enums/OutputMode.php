<?php

namespace App\Enums;

enum OutputMode: string
{
    /** Un solo archivo HTML con imágenes y PDFs incrustados. */
    case SelfContained = 'autocontenido';

    /** index.html + carpetas imagenes/ y documentos/ dentro de un ZIP. */
    case Folder = 'carpeta';

    /** El contenido en archivos de texto, para quien lo va a mantener. */
    case Markdown = 'markdown';

    /** Una versión lineal para imprimir o archivar. */
    case Pdf = 'pdf';

    public function label(): string
    {
        return match ($this) {
            self::SelfContained => 'Archivo único (autocontenido)',
            self::Folder => 'HTML + carpeta de imágenes',
            self::Markdown => 'Contenido en Markdown (ZIP)',
            self::Pdf => 'PDF para imprimir',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::SelfContained => 'Todo dentro de un .html: se manda por correo o USB sin perder archivos.',
            self::Folder => 'ZIP con index.html, imagenes/ y documentos/. Mejor para documentos grandes.',
            self::Markdown => 'El texto y las imágenes en archivos sueltos, para quien quiera mantenerlo por su cuenta.',
            self::Pdf => 'Lineal, para papel o expediente. No lleva menú ni buscador.',
        };
    }

    /** Los que puede elegir un proyecto como forma habitual de entrega. */
    public static function habituales(): array
    {
        return [self::SelfContained, self::Folder];
    }

    /** Lo que se le manda al cliente, frente al fuente que guardamos nosotros. */
    public function paraElCliente(): bool
    {
        return $this !== self::Markdown;
    }

    public function esDocumento(): bool
    {
        return in_array($this, [self::SelfContained, self::Folder], true);
    }

    /**
     * @param  array<int, self>|null  $cuales  por omisión, todos
     * @return array<int, array{name: string, id: string, description: string}>
     */
    public static function options(?array $cuales = null): array
    {
        return array_map(fn (self $c) => [
            'id' => $c->value,
            'name' => $c->label(),
            'description' => $c->description(),
        ], $cuales ?? self::cases());
    }
}
