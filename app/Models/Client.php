<?php

namespace App\Models;

use App\Services\Media\AlmacenDeLogos;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Client extends Model
{
    /** @use HasFactory<\Database\Factories\ClientFactory> */
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'logo_path',
        'contact_name',
        'contact_email',
        'contact_phone',
        'notes',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        // Si no se captura, el slug se arma a partir del nombre.
        static::saving(function (self $client) {
            if (blank($client->slug)) {
                $client->slug = static::slugUnico($client->name, $client->id);
            }
        });

        // Al borrar el cliente se va también su logo: si no, queda en disco sin dueño.
        static::deleting(function (self $client) {
            app(AlmacenDeLogos::class)->eliminar($client->logo_path);
        });
    }

    /** Genera un slug que no choque con otro cliente. */
    public static function slugUnico(string $nombre, ?int $ignorarId = null): string
    {
        $base = Str::slug($nombre) ?: 'cliente';
        $slug = $base;
        $n = 2;

        while (static::where('slug', $slug)->when($ignorarId, fn ($q) => $q->whereKeyNot($ignorarId))->exists()) {
            $slug = $base.'-'.$n++;
        }

        return $slug;
    }

    /** @return HasMany<Project, $this> */
    public function projects(): HasMany
    {
        return $this->hasMany(Project::class);
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
