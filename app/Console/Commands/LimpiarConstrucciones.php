<?php

namespace App\Console\Commands;

use App\Models\Project;
use App\Services\Build\LimpiadorDeConstrucciones;
use App\Services\Build\ResumenDeLimpieza;
use Illuminate\Console\Command;
use Illuminate\Support\Number;

/**
 * Libera el disco de construcciones viejas.
 *
 * Normalmente no hace falta: cada construcción poda su proyecto al terminar.
 * Esto es para la limpieza de una vez —el disco ya crecido— y para los
 * archivos huérfanos, que ninguna construcción reclama y que por lo mismo
 * nadie borraría nunca.
 */
class LimpiarConstrucciones extends Command
{
    protected $signature = 'contenido:limpiar-construcciones
        {--proyecto= : Limitar a un proyecto (su id)}
        {--conservar= : Cuántas conservar de cada carpeta y formato (por omisión 3)}
        {--dias= : Borrar además las que pasen de esta edad, salvo la más reciente}
        {--huerfanos : Borrar también los archivos que ninguna construcción reclama}
        {--simular : Enseñar lo que se borraría, sin borrar nada}';

    protected $description = 'Borra los archivos de construcciones viejas y conserva el historial';

    public function handle(LimpiadorDeConstrucciones $limpiador): int
    {
        $simular = (bool) $this->option('simular');
        $proyecto = null;

        if ($id = $this->option('proyecto')) {
            $proyecto = Project::find($id);

            if (! $proyecto) {
                $this->components->error('No existe el proyecto '.$id.'.');

                return self::FAILURE;
            }
        }

        $resumen = $limpiador->podar(
            $proyecto,
            $this->option('conservar') !== null ? (int) $this->option('conservar') : null,
            $this->option('dias') !== null ? (int) $this->option('dias') : null,
            $simular,
        );

        $sueltos = $limpiador->huerfanos();

        if ($this->option('huerfanos')) {
            $resumen = $resumen->mas($limpiador->barrer($sueltos, $simular));
            $sueltos = [];
        }

        $this->informar($resumen, $simular);

        if ($sueltos !== []) {
            $this->newLine();
            $this->components->warn(
                count($sueltos).' archivo(s) sueltos ('.Number::fileSize(array_sum(array_column($sueltos, 'bytes')), 1).')'
                .' que ninguna construcción reclama. Se borran con --huerfanos.'
            );
        }

        return self::SUCCESS;
    }

    private function informar(ResumenDeLimpieza $resumen, bool $simular): void
    {
        if (! $resumen->hayAlgo()) {
            $this->components->info('No hay nada que borrar.');

            return;
        }

        if ($resumen->archivos() > 0) {
            $this->table(
                ['Archivo', 'Tamaño', 'Motivo'],
                array_map(fn (array $b) => [
                    $b['ruta'],
                    Number::fileSize($b['bytes'], 1),
                    $b['motivo'],
                ], $resumen->borradas),
            );

            $this->components->info(
                ($simular ? 'Se borrarían ' : 'Se borraron ')
                .$resumen->archivos().' archivo(s): '.Number::fileSize($resumen->bytes(), 1).'.'
                .($simular ? '' : ' El historial queda completo.')
            );
        }

        foreach ($resumen->fallidas as $ruta) {
            $this->components->error('No se pudo borrar '.$ruta.'. ¿Está abierto en otro programa?');
        }
    }
}
