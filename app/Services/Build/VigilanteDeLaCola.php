<?php

namespace App\Services\Build;

use App\Enums\BuildStatus;
use App\Models\Build;
use Illuminate\Support\Facades\DB;

/**
 * Se asegura de que una construcción no se quede esperando para siempre.
 *
 * El caso que resuelve: se pide una construcción, se encola, y nadie está
 * corriendo «php artisan queue:work». El trabajo no se ejecuta nunca y la
 * fila se queda en «En cola» sin que nada lo diga. Quien pidió el documento
 * se queda mirando un icono que gira.
 *
 * Tres decisiones, y las tres son la misma idea: LENTO NO ES MUERTO.
 *
 * 1. **Solo se rescata lo que está «en cola», nunca lo que está
 *    «construyendo».** Son cosas distintas: en cola significa que nadie lo
 *    ha recogido, mientras que construyendo significa que un worker lo tiene
 *    y está trabajando. Un PDF de muchas páginas tarda minutos de forma
 *    legítima, y los dos jobs marcan «construyendo» en su primera línea, así
 *    que lo lento pasa su tiempo ahí. De eso ya se encarga el tiempo límite
 *    del propio job.
 *
 * 2. **Si hay un worker trabajando, no se cancela nada.** Un paquete ZIP
 *    puede ocupar al worker media hora (ConstruirPaquete::$timeout = 1800).
 *    Mientras eso pasa, lo que se pida después espera en cola con el worker
 *    perfectamente vivo. Cancelarlo sería tirar a la basura un trabajo que
 *    iba a ejecutarse en cuanto el anterior terminara.
 *
 * 3. **Se revisa al mirar, no por un cron.** Dejarle esto solo al programador
 *    de tareas sería apoyarse en otro proceso de fondo, que es justo lo que
 *    puede no estar corriendo. Abriendo la pantalla de construcciones se
 *    revisa, que es exactamente cuando a alguien le importa. El comando
 *    «contenido:revisar-cola» existe además para producción.
 */
class VigilanteDeLaCola
{
    /**
     * Minutos que una construcción puede esperar en cola, con la cola
     * parada, antes de darla por perdida.
     *
     * Generoso a propósito: equivocarse esperando de más solo cuesta que el
     * aviso tarde, mientras que equivocarse cancelando cuesta un documento.
     */
    public const ESPERA = 10;

    /**
     * Segundos tras los cuales una reserva se considera abandonada.
     *
     * Un trabajo «reservado» es uno que un worker tomó. Si el worker murió a
     * media faena, la reserva se queda ahí y nadie la suelta, de modo que
     * pasado este plazo deja de contar como señal de vida.
     *
     * **Tiene que ser mayor que el tiempo límite más largo de los jobs**
     * (hoy ConstruirPaquete, 1800 s). Si no, un paquete legítimo en marcha
     * se leería como un worker muerto. Hay una prueba que lo vigila.
     */
    public const RESERVA_MAXIMA = 2400;

    /** Segundos que algo puede estar disponible sin que nadie lo tome. */
    private const PACIENCIA = 120;

    public function espera(): int
    {
        return self::ESPERA;
    }

    /**
     * ¿Hay un worker ocupado con algo ahora mismo?
     *
     * Lo que delata a un worker vivo es un trabajo reservado: alguien lo
     * tomó y no ha terminado. Si la reserva es antiquísima, en cambio, lo
     * que hay es un worker que se murió sosteniéndola.
     */
    public function hayWorkerTrabajando(): bool
    {
        return $this->cola()
            ?->whereNotNull('reserved_at')
            ->where('reserved_at', '>=', now()->subSeconds(self::RESERVA_MAXIMA)->getTimestamp())
            ->exists() ?? false;
    }

    /**
     * ¿Hay trabajos esperando y nadie que los recoja?
     *
     * Con un worker ocupado la cola no está detenida, solo con tráfico.
     */
    public function colaDetenida(): bool
    {
        if ($this->hayWorkerTrabajando()) {
            return false;
        }

        return $this->cola()
            ?->whereNull('reserved_at')
            ->where('available_at', '<=', now()->subSeconds(self::PACIENCIA)->getTimestamp())
            ->exists() ?? false;
    }

    /**
     * Da por perdidas las construcciones que llevan demasiado esperando.
     *
     * @return int cuántas se rescataron
     */
    public function rescatarOlvidadas(): int
    {
        // Con la cola en movimiento no se toca nada: lo que espera va a
        // ejecutarse en cuanto el worker suelte lo que tiene entre manos.
        if ($this->hayWorkerTrabajando()) {
            return 0;
        }

        $olvidadas = Build::query()
            ->where('status', BuildStatus::EnCola)
            ->where('created_at', '<=', now()->subMinutes(self::ESPERA))
            ->get();

        foreach ($olvidadas as $construccion) {
            $construccion->forceFill([
                'status' => BuildStatus::Fallida,
                'error' => 'Nadie recogió el trabajo en '.self::ESPERA.' minutos. '
                    .'Suele ser que no está corriendo «php artisan queue:work». '
                    .'Revisa el worker y vuelve a construir.',
            ])->save();
        }

        return $olvidadas->count();
    }

    /**
     * La consulta a la tabla de trabajos, o null si aquí no hay nada que
     * mirar: con otro driver la tabla no cuenta la verdad, y en una base
     * recién creada puede no existir todavía.
     */
    private function cola(): ?\Illuminate\Database\Query\Builder
    {
        if (config('queue.default') !== 'database') {
            return null;
        }

        $tabla = config('queue.connections.database.table', 'jobs');

        try {
            if (! DB::getSchemaBuilder()->hasTable($tabla)) {
                return null;
            }
        } catch (\Throwable) {
            return null;
        }

        return DB::table($tabla);
    }
}
