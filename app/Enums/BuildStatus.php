<?php

namespace App\Enums;

enum BuildStatus: string
{
    /** Registrada y esperando a que un trabajador la tome. */
    case EnCola = 'en_cola';

    /** Un trabajador la está armando ahora mismo. */
    case Construyendo = 'construyendo';

    case Lista = 'lista';

    case Fallida = 'fallida';

    public function label(): string
    {
        return match ($this) {
            self::EnCola => 'En cola',
            self::Construyendo => 'Construyendo',
            self::Lista => 'Lista',
            self::Fallida => 'Falló',
        };
    }

    /** Todavía no termina: la pantalla tiene que seguir preguntando. */
    public function enProceso(): bool
    {
        return $this === self::EnCola || $this === self::Construyendo;
    }
}
