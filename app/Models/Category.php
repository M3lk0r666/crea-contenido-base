<?php

namespace App\Models;

use App\Models\Concerns\TieneOrden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Category extends Model
{
    /** @use HasFactory<\Database\Factories\CategoryFactory> */
    use HasFactory;

    use TieneOrden;

    protected $fillable = ['section_id', 'name', 'slug', 'position'];

    protected static function booted(): void
    {
        static::saving(function (self $categoria) {
            if (blank($categoria->slug)) {
                $categoria->slug = static::slugUnico($categoria->name, $categoria->section_id, $categoria->id);
            }
        });
    }

    public static function slugUnico(string $nombre, int $sectionId, ?int $ignorarId = null): string
    {
        $base = Str::slug($nombre) ?: 'categoria';
        $slug = $base;
        $n = 2;

        while (static::where('section_id', $sectionId)
            ->where('slug', $slug)
            ->when($ignorarId, fn ($q) => $q->whereKeyNot($ignorarId))
            ->exists()) {
            $slug = $base.'-'.$n++;
        }

        return $slug;
    }

    public function consultaDelGrupo(): Builder
    {
        return static::query()->where('section_id', $this->section_id);
    }

    /** @return BelongsTo<Section, $this> */
    public function section(): BelongsTo
    {
        return $this->belongsTo(Section::class);
    }

    /** @return HasMany<Page, $this> */
    public function pages(): HasMany
    {
        return $this->hasMany(Page::class)->orderBy('position')->orderBy('id');
    }
}
