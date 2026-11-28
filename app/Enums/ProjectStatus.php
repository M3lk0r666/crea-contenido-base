<?php

namespace App\Enums;

enum ProjectStatus: string
{
    case EnEdicion = 'en_edicion';
    case Listo = 'listo';
    case Entregado = 'entregado';

    public function label(): string
    {
        return match ($this) {
            self::EnEdicion => 'En edición',
            self::Listo => 'Listo para entregar',
            self::Entregado => 'Entregado',
        };
    }

    /** Color de la etiqueta en las tablas (paleta de WireUI). */
    public function color(): string
    {
        return match ($this) {
            self::EnEdicion => 'amber',
            self::Listo => 'blue',
            self::Entregado => 'green',
        };
    }

    /** @return array<int, array{name: string, id: string}> */
    public static function options(): array
    {
        return array_map(fn (self $c) => ['id' => $c->value, 'name' => $c->label()], self::cases());
    }
}
