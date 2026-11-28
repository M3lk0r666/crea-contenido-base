<?php

namespace App\Models;

use App\Enums\SectionStatus;
use App\Models\Concerns\TieneOrden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Section extends Model
{
    /** @use HasFactory<\Database\Factories\SectionFactory> */
    use HasFactory;

    use TieneOrden;

    protected $fillable = [
        'project_id', 'name', 'slug', 'description',
        'search_placeholder', 'status', 'position',
    ];

    protected function casts(): array
    {
        return ['status' => SectionStatus::class];
    }

    protected static function booted(): void
    {
        static::saving(function (self $seccion) {
            if (blank($seccion->slug)) {
                $seccion->slug = static::slugUnico($seccion->name, $seccion->project_id, $seccion->id);
            }
        });
    }

    public static function slugUnico(string $nombre, int $projectId, ?int $ignorarId = null): string
    {
        $base = Str::slug($nombre) ?: 'seccion';
        $slug = $base;
        $n = 2;

        while (static::where('project_id', $projectId)
            ->where('slug', $slug)
            ->when($ignorarId, fn ($q) => $q->whereKeyNot($ignorarId))
            ->exists()) {
            $slug = $base.'-'.$n++;
        }

        return $slug;
    }

    public function consultaDelGrupo(): Builder
    {
        return static::query()->where('project_id', $this->project_id);
    }

    /** @return BelongsTo<Project, $this> */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /** @return HasMany<Category, $this> */
    public function categories(): HasMany
    {
        return $this->hasMany(Category::class)->orderBy('position')->orderBy('id');
    }

    /** @return HasMany<Page, $this> */
    public function pages(): HasMany
    {
        return $this->hasMany(Page::class)->orderBy('position')->orderBy('id');
    }

    /** Tareas frecuentes de la sección. @return BelongsToMany<Page, $this> */
    public function featuredPages(): BelongsToMany
    {
        return $this->belongsToMany(Page::class, 'featured_pages')
            ->withPivot('position')
            ->withTimestamps()
            ->orderBy('featured_pages.position');
    }

    public function estaActiva(): bool
    {
        return $this->status === SectionStatus::Activa;
    }
}
