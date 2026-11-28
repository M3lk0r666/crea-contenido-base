<?php

namespace App\Models;

use App\Enums\ProjectType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * El esqueleto con el que arranca una página.
 *
 * Empezar con la pantalla en blanco es lo que más frena a quien documenta;
 * una plantilla con los apartados puestos convierte el trabajo en llenar
 * huecos. Una de ellas sirve para cualquier tipo de documento.
 */
class PageTemplate extends Model
{
    protected $fillable = [
        'name', 'slug', 'description', 'project_type', 'body_md', 'is_default', 'position',
    ];

    protected function casts(): array
    {
        return [
            'is_default' => 'boolean',
            'project_type' => ProjectType::class,
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $plantilla) {
            if (blank($plantilla->slug)) {
                $plantilla->slug = Str::slug($plantilla->name);
            }
        });

        static::saved(function (self $plantilla) {
            if ($plantilla->is_default) {
                static::where('id', '!=', $plantilla->id)->where('is_default', true)->update(['is_default' => false]);
            }
        });
    }

    /** Las que aplican a un tipo de documento, más las que sirven para todos. */
    public function scopeParaTipo(Builder $consulta, ?ProjectType $tipo): Builder
    {
        return $consulta->where(function (Builder $q) use ($tipo) {
            $q->whereNull('project_type');

            if ($tipo) {
                $q->orWhere('project_type', $tipo->value);
            }
        });
    }

    public function scopeEnOrden(Builder $consulta): Builder
    {
        return $consulta->orderByDesc('is_default')->orderBy('position')->orderBy('name');
    }

    public function esGeneral(): bool
    {
        return $this->project_type === null;
    }
}
