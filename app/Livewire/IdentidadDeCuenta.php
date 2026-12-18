<?php

namespace App\Livewire;

use Livewire\Attributes\On;
use Livewire\Component;

/**
 * Nombre, correo y avatar de quien está dentro, donde el marco del portal los
 * muestra (fase 7.0, T-63): pie del menú lateral, botón y menú de la cuenta en
 * la barra superior y tarjeta de Perfil.
 *
 * Jetstream ya avisa con «refresh-navigation-menu» al guardar el nombre o al
 * quitar la foto (su navigation-menu era quien lo escuchaba). Aquí se escucha
 * ese mismo aviso y solo se vuelve a dibujar este bloque, con el usuario
 * recién leído: sin consultas periódicas, sin recargar la página y con el
 * mismo <x-avatar> de siempre (R-78). Al subir una foto Jetstream recarga la
 * página, así que ese caso ya salía bien.
 */
class IdentidadDeCuenta extends Component
{
    /** lateral | boton | menu | perfil */
    public string $lugar = 'lateral';

    #[On('refresh-navigation-menu')]
    public function refrescar(): void
    {
        // Basta con volver a dibujar: render() lee el usuario de nuevo.
    }

    public function render()
    {
        $usuario = auth()->user()?->fresh();

        return view('livewire.identidad-de-cuenta', [
            'usuario' => $usuario,
            'rol' => $usuario?->getRoleNames()->first(),
        ]);
    }
}
