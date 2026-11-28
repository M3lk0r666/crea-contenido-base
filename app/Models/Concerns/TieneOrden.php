<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;

/**
 * Orden manual dentro de un grupo (la sección dentro del proyecto,
 * la categoría dentro de la sección, la página dentro de la categoría).
 */
trait TieneOrden
{
    public static function bootTieneOrden(): void
    {
        static::creating(function ($modelo) {
            if (empty($modelo->position)) {
                $modelo->position = (int) $modelo->consultaDelGrupo()->max('position') + 1;
            }
        });
    }

    /** Consulta limitada a los hermanos del mismo grupo. */
    abstract public function consultaDelGrupo(): Builder;

    public function scopeEnOrden(Builder $consulta): Builder
    {
        return $consulta->orderBy('position')->orderBy('id');
    }

    /**
     * Reacomoda los hermanos según la lista de ids recibida.
     * Solo mueve los que de verdad pertenecen al grupo.
     *
     * @param  array<int, int|string>  $ids
     */
    public function reordenarHermanos(array $ids): void
    {
        $permitidos = $this->consultaDelGrupo()->pluck('id')->map(fn ($id) => (int) $id)->all();
        $posicion = 1;

        foreach ($ids as $id) {
            if (in_array((int) $id, $permitidos, true)) {
                static::whereKey((int) $id)->update(['position' => $posicion++]);
            }
        }
    }
}
