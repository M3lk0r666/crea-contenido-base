<?php

namespace App\Enums;

enum PageStatus: string
{
    case Borrador = 'borrador';
    case Publicada = 'publicada';

    public function label(): string
    {
        return match ($this) {
            self::Borrador => 'Borrador',
            self::Publicada => 'Publicada',
        };
    }

    public function esBorrador(): bool
    {
        return $this === self::Borrador;
    }

    /** @return array<int, array{name: string, id: string}> */
    public static function options(): array
    {
        return array_map(fn (self $c) => ['id' => $c->value, 'name' => $c->label()], self::cases());
    }
}
