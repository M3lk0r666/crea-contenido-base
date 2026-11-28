<?php

namespace App\Models;

use App\Enums\BuildStatus;
use App\Enums\OutputMode;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/**
 * Cada vez que se construye el documento de un proyecto queda una fila aquí,
 * con el archivo que recibió el cliente y lo que se avisó al generarlo.
 *
 * El archivo vive en el disco privado «builds»: solo se baja por la ruta de
 * descarga, que comprueba permisos.
 */
class Build extends Model
{
    /** @use HasFactory<\Database\Factories\BuildFactory> */
    use HasFactory;

    protected $fillable = [
        'project_id', 'user_id', 'status', 'output_mode', 'design', 'filename', 'disk_path',
        'size', 'pages_count', 'images_count', 'attachments_count',
        'compressed_images', 'warnings', 'error', 'duration_ms',
    ];

    protected function casts(): array
    {
        return [
            'status' => BuildStatus::class,
            'output_mode' => OutputMode::class,
            'warnings' => 'array',
            'compressed_images' => 'boolean',
            'purged_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        // Al borrar el registro se borra el archivo: no tiene sentido por separado.
        static::deleting(function (self $build) {
            $build->borrarArchivo();
        });
    }

    /** @return BelongsTo<Project, $this> */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function estaLista(): bool
    {
        return $this->status === BuildStatus::Lista && $this->archivoExiste();
    }

    public function archivoExiste(): bool
    {
        return filled($this->disk_path) && Storage::disk('builds')->exists($this->disk_path);
    }

    public function borrarArchivo(): void
    {
        if ($this->archivoExiste()) {
            Storage::disk('builds')->delete($this->disk_path);
        }
    }

    /** ¿Se borró el archivo para hacer sitio, conservando el registro? */
    public function fueDepurada(): bool
    {
        return filled($this->purged_at);
    }

    /**
     * Borra el archivo y deja constancia, sin tocar la fila.
     *
     * Devuelve false si no había archivo o si el sistema no lo dejó borrar
     * —en Windows, uno abierto en otro programa—. El disco «builds» está
     * configurado para no lanzar excepciones, así que eso llega como false.
     */
    public function depurar(): bool
    {
        if (! $this->archivoExiste() || ! Storage::disk('builds')->delete($this->disk_path)) {
            return false;
        }

        $this->forceFill(['purged_at' => now()])->save();

        return true;
    }

    /** @return array<int, string> */
    public function avisos(): array
    {
        return $this->warnings ?? [];
    }

    public function tamanoLegible(): string
    {
        $bytes = (int) $this->size;

        if ($bytes < 1024) {
            return $bytes.' B';
        }

        $unidades = ['KB', 'MB', 'GB'];
        $valor = $bytes / 1024;
        $i = 0;

        while ($valor >= 1024 && $i < count($unidades) - 1) {
            $valor /= 1024;
            $i++;
        }

        return number_format($valor, $valor >= 10 ? 0 : 1).' '.$unidades[$i];
    }
}
