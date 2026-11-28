<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class Media extends Model
{
    /** @use HasFactory<\Database\Factories\MediaFactory> */
    use HasFactory;

    protected $table = 'media';

    protected $fillable = [
        'project_id', 'path', 'kind', 'disk_path', 'thumb_path',
        'original_name', 'mime', 'size', 'width', 'height', 'created_by',
    ];

    public const IMAGEN = 'imagen';

    public const DOCUMENTO = 'documento';

    /** @return BelongsTo<Project, $this> */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function esImagen(): bool
    {
        return $this->kind === self::IMAGEN;
    }

    /** Dirección para mostrarla en el panel y en la vista previa. */
    public function url(): string
    {
        return Storage::disk('public')->url($this->disk_path);
    }

    public function urlMiniatura(): string
    {
        return $this->thumb_path
            ? Storage::disk('public')->url($this->thumb_path)
            : $this->url();
    }

    /** Contenido del archivo, para incrustarlo al construir el entregable. */
    public function contenido(): string
    {
        return (string) Storage::disk('public')->get($this->disk_path);
    }

    public function pesoLegible(): string
    {
        $kb = $this->size / 1024;

        return $kb >= 1024
            ? number_format($kb / 1024, 1).' MB'
            : number_format($kb, 0).' KB';
    }

    /** Lo que se escribe en el Markdown para insertarla. */
    public function sintaxisMarkdown(): string
    {
        $alt = pathinfo((string) $this->original_name, PATHINFO_FILENAME) ?: 'Captura';

        return $this->esImagen()
            ? "![{$alt}]({$this->path})"
            : "[{$alt}]({$this->path})";
    }
}
