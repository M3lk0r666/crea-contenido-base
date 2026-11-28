<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Una nota de revisión sobre una página. Nunca llega al documento del cliente. */
class PageComment extends Model
{
    protected $fillable = ['page_id', 'user_id', 'body', 'resolved_at', 'resolved_by'];

    protected function casts(): array
    {
        return ['resolved_at' => 'datetime'];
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

    /** @return BelongsTo<User, $this> */
    public function resolvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }

    public function estaResuelto(): bool
    {
        return $this->resolved_at !== null;
    }

    public function autor(): string
    {
        return $this->user?->name ?? 'Usuario dado de baja';
    }
}
