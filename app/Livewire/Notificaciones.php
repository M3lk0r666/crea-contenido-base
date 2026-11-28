<?php

namespace App\Livewire;

use Illuminate\Notifications\DatabaseNotification;
use Livewire\Component;

/**
 * La campana de la barra superior.
 *
 * Se revisa sola cada minuto mientras la pestaña está a la vista; no hay
 * websockets en el servidor y para avisos de este tipo no hacen falta.
 */
class Notificaciones extends Component
{
    private const CUANTAS = 8;

    /** Abre el aviso: lo marca como leído y lleva a donde apunta. */
    public function abrir(string $id)
    {
        $aviso = $this->buscar($id);
        $aviso->markAsRead();

        return $this->redirect($aviso->data['url'] ?? route('admin.dashboard'));
    }

    public function marcarTodas(): void
    {
        auth()->user()->unreadNotifications()->update(['read_at' => now()]);
    }

    private function buscar(string $id): DatabaseNotification
    {
        // Solo las de quien pregunta: el id viene del navegador.
        return auth()->user()->notifications()->whereKey($id)->firstOrFail();
    }

    public function render()
    {
        $usuario = auth()->user();

        return view('livewire.notificaciones', [
            'avisos' => $usuario->notifications()->latest()->take(self::CUANTAS)->get(),
            'sinLeer' => $usuario->unreadNotifications()->count(),
        ]);
    }
}
