<?php

namespace App\Services\Build;

use App\Models\Build;
use App\Models\Project;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Deja en el disco solo las últimas construcciones de cada proyecto.
 *
 * Construir el mismo documento diez veces mientras se afina un estilo deja
 * diez archivos de ~9 MB, y nadie los borra: `Build::borrarArchivo()` solo se
 * dispara al eliminar la fila a mano.
 *
 * **Se borra el archivo, no la fila.** El historial —quién construyó qué, con
 * qué diseño, con qué avisos y cuánto tardó— es parte de lo que el sistema
 * promete y pesa unos cientos de bytes; lo que estorba son los megas. La fila
 * queda marcada con `purged_at` y la tabla de construcciones lo dice.
 */
class LimpiadorDeConstrucciones
{
    /** Cuántas se conservan de cada carpeta y formato si nadie dice otra cosa. */
    public const CONSERVAR = 3;

    /**
     * Borra lo que sobra de un proyecto, o de todos si no se nombra ninguno.
     *
     * @param  int|null  $dias  Si se indica, borra además las que pasen de esa
     *                          edad, salvo la más reciente de cada una.
     */
    public function podar(
        ?Project $project = null,
        ?int $conservar = null,
        ?int $dias = null,
        bool $simular = false,
    ): ResumenDeLimpieza {
        $conservar = max(1, $conservar ?? self::CONSERVAR);
        $limite = $dias !== null && $dias > 0 ? now()->subDays($dias) : null;

        $resumen = new ResumenDeLimpieza;

        foreach ($this->porCanasta($project) as $canasta) {
            $resumen = $resumen->mas($this->podarCanasta($canasta, $conservar, $limite, $simular));
        }

        return $resumen;
    }

    /**
     * Para llamar al terminar de construir.
     *
     * Una limpieza que falla no puede convertir en error una construcción que
     * ya quedó bien escrita y registrada: el archivo es lo que el usuario
     * estaba esperando, y el disco se puede ordenar después a mano.
     */
    public function podarEnSilencio(Project $project): void
    {
        try {
            $this->podar($project);
        } catch (Throwable $e) {
            report($e);
        }
    }

    /**
     * Las construcciones con archivo, agrupadas por carpeta y formato.
     *
     * Se agrupa por carpeta y no solo por proyecto porque el paquete de un
     * cliente se guarda contra uno de sus proyectos pero vive en
     * `clientes/<id>/`: mezclarlos haría que construir el proyecto tres veces
     * se llevara el paquete. Y se agrupa por formato porque conservar «las 3
     * últimas» a secas se llevaría el PDF del que solo existe uno.
     *
     * @return Collection<string, Collection<int, Build>>
     */
    private function porCanasta(?Project $project): Collection
    {
        return Build::query()
            ->whereNotNull('disk_path')
            ->whereNull('purged_at')
            ->when($project, fn ($consulta) => $consulta->where('project_id', $project->id))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get()
            ->groupBy(fn (Build $build) => dirname((string) $build->disk_path).'|'.$build->output_mode?->value);
    }

    /**
     * @param  Collection<int, Build>  $canasta  De la más reciente a la más vieja.
     */
    private function podarCanasta(
        Collection $canasta,
        int $conservar,
        ?Carbon $limite,
        bool $simular,
    ): ResumenDeLimpieza {
        $borradas = [];
        $fallidas = [];

        foreach ($canasta->values() as $posicion => $build) {
            // La más reciente de cada carpeta y formato no se toca nunca: es
            // lo último que se le entregó al cliente.
            if ($posicion === 0) {
                continue;
            }

            $motivo = match (true) {
                $posicion >= $conservar => 'sobra',
                $limite !== null && $build->created_at?->lt($limite) => 'vieja',
                default => null,
            };

            // Si el archivo ya no está —lo borró alguien por su cuenta— no hay
            // nada que liberar ni nada que reportar como falla.
            if ($motivo === null || ! $build->archivoExiste()) {
                continue;
            }

            $borrada = [
                'ruta' => (string) $build->disk_path,
                'bytes' => (int) Storage::disk('builds')->size((string) $build->disk_path),
                'motivo' => $motivo,
            ];

            if ($simular || $build->depurar()) {
                $borradas[] = $borrada;
            } else {
                $fallidas[] = $borrada['ruta'];
            }
        }

        return new ResumenDeLimpieza($borradas, $fallidas);
    }

    /**
     * Archivos en el disco que ninguna construcción reclama.
     *
     * Aparecen cuando se vacía la base sin vaciar el disco —un `migrate:fresh`
     * en desarrollo— o cuando algo se interrumpe a medio escribir. Nadie los
     * va a borrar nunca, así que hay que poder verlos.
     *
     * @return array<int, array{ruta: string, bytes: int, motivo: string}>
     */
    public function huerfanos(): array
    {
        $reclamadas = Build::query()
            ->whereNotNull('disk_path')
            ->pluck('disk_path')
            ->flip();

        $sueltos = [];

        foreach (Storage::disk('builds')->allFiles() as $ruta) {
            if ($reclamadas->has($ruta) || str_starts_with(basename($ruta), '.')) {
                continue;
            }

            $sueltos[] = [
                'ruta' => $ruta,
                'bytes' => (int) Storage::disk('builds')->size($ruta),
                'motivo' => 'huérfano',
            ];
        }

        return $sueltos;
    }

    /**
     * @param  array<int, array{ruta: string, bytes: int, motivo: string}>  $sueltos
     */
    public function barrer(array $sueltos, bool $simular = false): ResumenDeLimpieza
    {
        if ($simular) {
            return new ResumenDeLimpieza($sueltos);
        }

        $borradas = [];
        $fallidas = [];

        foreach ($sueltos as $suelto) {
            if (Storage::disk('builds')->delete($suelto['ruta'])) {
                $borradas[] = $suelto;
            } else {
                $fallidas[] = $suelto['ruta'];
            }
        }

        return new ResumenDeLimpieza($borradas, $fallidas);
    }
}
