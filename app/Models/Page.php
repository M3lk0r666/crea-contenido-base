<?php

namespace App\Models;

use App\Enums\PageStatus;
use App\Models\Concerns\TieneOrden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Page extends Model
{
    /** @use HasFactory<\Database\Factories\PageFactory> */
    use HasFactory;

    use TieneOrden;

    protected $fillable = [
        'section_id', 'category_id', 'title', 'slug', 'summary',
        'portal_path', 'tags', 'body_md', 'body_html',
        'status', 'position', 'updated_by', 'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => PageStatus::class,
            'reviewed_at' => 'date',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $pagina) {
            // Al actualizar un solo campo (por ejemplo las etiquetas), el modelo
            // puede venir sin título ni slug cargados: ahí no hay nada que generar.
            if (blank($pagina->slug) && filled($pagina->title) && filled($pagina->section_id)) {
                $pagina->slug = static::slugUnico($pagina->title, $pagina->section_id, $pagina->id);
            }
        });
    }

    public static function slugUnico(string $titulo, int $sectionId, ?int $ignorarId = null): string
    {
        // El título puede traer el modelo o la sede delante ("GRP2670 · Transferir").
        $base = Str::slug(static::tituloCorto($titulo)) ?: 'pagina';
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

    /**
     * Lo que va después del punto medio. "GRP2670 · Conferencia" → "Conferencia".
     * En el menú del documento se muestra así, porque el prefijo ya está en la categoría.
     */
    public static function tituloCorto(string $titulo): string
    {
        return str_contains($titulo, ' · ')
            ? trim(Str::after($titulo, ' · '))
            : $titulo;
    }

    public function tituloDeMenu(): string
    {
        return static::tituloCorto($this->title);
    }

    /** @return BelongsTo<Section, $this> */
    public function section(): BelongsTo
    {
        return $this->belongsTo(Section::class);
    }

    /** @return BelongsTo<Category, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /** @return BelongsTo<User, $this> */
    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function consultaDelGrupo(): Builder
    {
        return static::query()
            ->where('section_id', $this->section_id)
            ->where('category_id', $this->category_id);
    }

    public function scopePublicadas(Builder $consulta): Builder
    {
        return $consulta->where('status', PageStatus::Publicada);
    }

    public function esBorrador(): bool
    {
        return $this->status === PageStatus::Borrador;
    }

    /** Referencia que usan los enlaces internos: #seccion/pagina */
    public function referencia(): string
    {
        return $this->section->slug.'/'.$this->slug;
    }

    /** Etiquetas como lista, para el buscador del documento. */
    public function etiquetas(): array
    {
        return collect(explode(',', (string) $this->tags))
            ->map(fn (string $t) => trim($t))
            ->filter()
            ->values()
            ->all();
    }
}
