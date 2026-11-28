<?php

namespace App\Livewire\Ayuda;

use App\Services\Ayuda\GuiaDeEscritura;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * La guía de escritura, al alcance sin salir de lo que se está escribiendo.
 *
 * Vive en el armazón del panel, así que se puede abrir desde cualquier
 * pantalla. El contenido es largo, por eso solo se arma la primera vez que
 * alguien lo abre, no en cada página que se carga.
 */
class Panel extends Component
{
    public bool $abierto = false;

    /** Apartado al que saltar al abrir, si se pidió uno. */
    public string $ancla = '';

    private bool $cargar = false;

    #[On('ayuda-abrir')]
    public function abrir(string $ancla = ''): void
    {
        $this->ancla = $ancla;
        $this->abierto = true;
        $this->cargar = true;
    }

    public function cerrar(): void
    {
        $this->abierto = false;
    }

    public function render(GuiaDeEscritura $guia)
    {
        $contenido = ($this->abierto || $this->cargar)
            ? $guia->contenido()
            : ['html' => '', 'indice' => []];

        return view('livewire.ayuda.panel', [
            'html' => $contenido['html'],
            'indice' => $contenido['indice'],
        ]);
    }
}
