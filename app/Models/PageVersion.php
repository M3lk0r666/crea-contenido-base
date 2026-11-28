<?php

namespace App\Models;

use App\Enums\PageStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Cómo estaba una página antes de un cambio.
 *
 * Sirve para dos cosas: ver qué se modificó y volver atrás si algo se borró
 * sin querer. No se guarda el HTML, que se vuelve a generar del Markdown.
 */
class PageVersion extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'page_id', 'user_id', 'title', 'summary', 'portal_path',
        'tags', 'body_md', 'status', 'motivo',
    ];

    protected function casts(): array
    {
        return ['status' => PageStatus::class];
    }

    /** @return BelongsTo<Page, $this> */
    public function page(): BelongsTo
    {
        return $this->belongsTo(Page::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function autor(): string
    {
        return $this->user?->name ?? 'Usuario dado de baja';
    }

    public function esRestauracion(): bool
    {
        return $this->motivo === 'restauracion';
    }

    /** Tamaño del contenido, para dar una idea de qué tanto cambió. */
    public function lineas(): int
    {
        return substr_count((string) $this->body_md, "\n") + 1;
    }
}
