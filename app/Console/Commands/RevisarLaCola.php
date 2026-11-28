<?php

namespace App\Console\Commands;

use App\Services\Build\VigilanteDeLaCola;
use Illuminate\Console\Command;

/**
 * Lo mismo que hace la pantalla de construcciones al abrirse, pero para
 * programarlo en producción, donde nadie está mirando.
 *
 * Se agenda en routes/console.php; no hace falta en desarrollo, porque ahí
 * la pantalla ya lo revisa sola.
 */
class RevisarLaCola extends Command
{
    protected $signature = 'contenido:revisar-cola';

    protected $description = 'Da por perdidas las construcciones que llevan demasiado esperando en la cola';

    public function handle(VigilanteDeLaCola $vigilante): int
    {
        $rescatadas = $vigilante->rescatarOlvidadas();

        if ($rescatadas === 0) {
            $this->info('Nada que rescatar: no hay construcciones olvidadas en la cola.');
        } else {
            $this->warn(
                $rescatadas.' '.($rescatadas === 1 ? 'construcción quedó' : 'construcciones quedaron')
                .' marcada como fallida tras esperar más de '.$vigilante->espera().' minutos.'
            );
        }

        if ($vigilante->colaDetenida()) {
            $this->error('Hay trabajos esperando y nadie los recoge. ¿Está corriendo «php artisan queue:work»?');

            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
