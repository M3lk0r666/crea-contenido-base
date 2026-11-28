<?php

namespace App\Jobs;

use App\Enums\BuildStatus;
use App\Models\Build;
use App\Services\Avisos\Avisador;
use App\Services\Build\ConstructorDeDocumento;
use App\Services\Build\OpcionesDeConstruccion;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Str;
use Throwable;

/**
 * Construir el documento fuera de la petición del navegador.
 *
 * Un documento grande tarda, y mientras tanto el navegador se queda colgado
 * esperando una respuesta que puede no llegar antes de que Apache corte. La
 * fila de la construcción se crea antes de encolar, así que la pantalla
 * siempre tiene algo concreto que preguntar: en cola, construyendo, lista o
 * fallida.
 *
 * **Un solo intento.** Reintentar una construcción a medias dejaría archivos
 * sueltos en el disco y avisos duplicados; si falla, se vuelve a pedir desde
 * el portal, que es donde se ve por qué falló.
 */
class ConstruirDocumento implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    /** Lo que tarda un documento pesado con sus imágenes y, sobre todo, un PDF. */
    public int $timeout = 900;

    public function __construct(
        public Build $construccion,
        public OpcionesDeConstruccion $opciones,
    ) {}

    public function handle(ConstructorDeDocumento $constructor, Avisador $avisador): void
    {
        // Si la pantalla ya la dio por perdida —el worker no estaba cuando se
        // pidió—, no se reconstruye a destiempo. La fila dice «fallida» y así
        // se queda; para tenerla hay que volver a pedirla.
        if ($this->construccion->status === BuildStatus::Fallida) {
            return;
        }

        $this->construccion->forceFill(['status' => BuildStatus::Construyendo])->save();

        $construccion = $constructor->construir(
            $this->construccion->project,
            $this->opciones,
            $this->construccion->user,
            $this->construccion,
        );

        $avisador->construccion($construccion, $construccion->user);
    }

    /**
     * Lo que ve quien pidió la construcción cuando algo truena.
     *
     * El mensaje se guarda en la fila y no solo en la bitácora: quien
     * construye está en el portal, no leyendo logs.
     */
    public function failed(Throwable $error): void
    {
        $this->construccion->forceFill([
            'status' => BuildStatus::Fallida,
            'error' => Str::limit($error->getMessage(), 1000),
        ])->save();
    }
}
