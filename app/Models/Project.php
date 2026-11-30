<?php

namespace App\Models;

use App\Enums\OutputMode;
use App\Enums\ProjectStatus;
use App\Enums\ProjectType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Support\Str;

class Project extends Model
{
    /** @use HasFactory<\Database\Factories\ProjectFactory> */
    use HasFactory;

    protected $fillable = [
        'client_id',
        'name',
        'slug',
        'type',
        'subtitle',
        'design',
        'font_stack',
        'description',
        'version',
        'output_filename',
        'output_mode',
        'status',
        'created_by',
        'settings',
    ];

    protected function casts(): array
    {
        return [
            'type' => ProjectType::class,
            'output_mode' => OutputMode::class,
            'status' => ProjectStatus::class,
            'settings' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $project) {
            if (blank($project->slug)) {
                $project->slug = static::slugUnico($project->name, $project->client_id, $project->id);
            }

            if (blank($project->output_filename)) {
                $project->output_filename = Str::slug($project->name).'.html';
            }
        });
    }

    /** Genera un slug único dentro del mismo cliente. */
    public static function slugUnico(string $nombre, int $clientId, ?int $ignorarId = null): string
    {
        $base = Str::slug($nombre) ?: 'proyecto';
        $slug = $base;
        $n = 2;

        while (static::where('client_id', $clientId)
            ->where('slug', $slug)
            ->when($ignorarId, fn ($q) => $q->whereKeyNot($ignorarId))
            ->exists()) {
            $slug = $base.'-'.$n++;
        }

        return $slug;
    }

    /** @return BelongsTo<Client, $this> */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    /** Creadores asignados a este proyecto. @return BelongsToMany<User, $this> */
    public function creators(): BelongsToMany
    {
        return $this->belongsToMany(User::class)->withTimestamps();
    }

    /**
     * El estilo con el que se arma el documento.
     *
     * No se hereda del cliente a propósito: el estilo se elige por para qué
     * sirve el documento, no por de quién es. Una guía de teléfonos y un
     * manual del mismo cliente pueden verse distinto. Nulo = el
     * predeterminado; quien lo use pasa por el catálogo, que es el que sabe
     * si esa carpeta todavía existe.
     */
    public function estiloEfectivo(): ?string
    {
        return $this->design ?: null;
    }

    /**
     * La tipografía elegida, o null para la que traiga el estilo.
     *
     * Solo significa algo en los estilos que miran «--tipografia»; los que
     * traen sus fuentes incrustadas la ignoran.
     */
    public function tipografiaEfectiva(): ?string
    {
        return $this->font_stack ?: null;
    }

    /** @return HasMany<Build, $this> */
    public function builds(): HasMany
    {
        return $this->hasMany(Build::class)->latest();
    }

    /** @return HasMany<Section, $this> */
    /**
     * Quién levantó el proyecto.
     *
     * No es lo mismo que «creators»: esos son los que pueden trabajarlo
     * ahora. Esto es quién lo hizo, y no cambia aunque cambien los demás.
     * Puede ser nulo: los proyectos anteriores a que se guardara, y los de
     * un usuario dado de baja.
     *
     * @return BelongsTo<User, $this>
     */
    public function autor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function sections(): HasMany
    {
        return $this->hasMany(Section::class)->orderBy('position')->orderBy('id');
    }

    /** Todas las páginas del proyecto, sin importar la sección. @return HasManyThrough<Page, Section, $this> */
    public function pages(): HasManyThrough
    {
        return $this->hasManyThrough(Page::class, Section::class);
    }

    /** Nombre del archivo que recibirá el cliente, siempre con extensión. */
    public function nombreArchivo(): string
    {
        $nombre = $this->output_filename ?: Str::slug($this->name).'.html';

        return Str::endsWith($nombre, '.html') ? $nombre : $nombre.'.html';
    }
}
