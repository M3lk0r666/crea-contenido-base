<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

/**
 * Un aviso de la campana.
 *
 * Todos tienen la misma forma (qué pasó, a qué se refiere y a dónde lleva),
 * así que basta una sola clase; el tipo queda en «clase» para poder
 * distinguirlos después si hace falta.
 */
class Aviso extends Notification
{
    public function __construct(
        public string $clase,
        public string $titulo,
        public string $texto,
        public string $url,
        public string $icono,
    ) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, string> */
    public function toArray(object $notifiable): array
    {
        return [
            'clase' => $this->clase,
            'titulo' => $this->titulo,
            'texto' => $this->texto,
            'url' => $this->url,
            'icono' => $this->icono,
        ];
    }
}
