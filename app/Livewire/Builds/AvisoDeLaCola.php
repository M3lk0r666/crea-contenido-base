<?php

namespace App\Livewire\Builds;

use App\Services\Build\VigilanteDeLaCola;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * El aviso sobre la cola, arriba de la lista de construcciones.
 *
 * Hace dos cosas, y las hace al abrirse la pantalla porque es ahí cuando a
 * alguien le importa: da por perdidas las construcciones que llevan
 * demasiado esperando, y avisa si la cola está detenida.
 *
 * Va montado ANTES de la tabla a propósito: así, cuando la tabla hace su
 * consulta, las filas rescatadas ya dicen «fallida» y no se queda una
 * mintiendo «en cola» hasta la siguiente visita.
 *
 * El vigilante se pide con «app()» y no por el argumento del método porque
 * Livewire llama a «render()» sin argumentos (HandleComponents, línea 312):
 * declararlo ahí haría estallar el componente al dibujarse.
 */
class AvisoDeLaCola extends Component
{
    /** Cuántas se dieron por perdidas en esta visita. */
    public int $rescatadas = 0;

    public function mount(): void
    {
        $this->rescatadas = $this->vigilante()->rescatarOlvidadas();
    }

    #[On('construcciones-cambiaron')]
    public function actualizar(): void
    {
        // Basta con volver a dibujar: el estado de la cola se consulta al
        // renderizar. No se vuelve a rescatar, para no andar cancelando
        // trabajos cada vez que alguien pide una construcción nueva.
    }

    public function render()
    {
        return view('livewire.builds.aviso-de-la-cola', [
            'detenida' => $this->vigilante()->colaDetenida(),
            'espera' => $this->vigilante()->espera(),
        ]);
    }

    private function vigilante(): VigilanteDeLaCola
    {
        return app(VigilanteDeLaCola::class);
    }
}
