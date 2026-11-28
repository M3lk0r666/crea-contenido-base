<?php

namespace App\Enums;

enum SectionStatus: string
{
    case Activa = 'activa';
    case EnPreparacion = 'preparacion';

    public function label(): string
    {
        return match ($this) {
            self::Activa => 'Activa',
            self::EnPreparacion => 'En preparación',
        };
    }

    /** Texto que se muestra al cliente junto al nombre de la sección. */
    public function etiquetaPublica(): ?string
    {
        return $this === self::EnPreparacion ? 'en preparación' : null;
    }

    /** @return array<int, array{name: string, id: string}> */
    public static function options(): array
    {
        return array_map(fn (self $c) => ['id' => $c->value, 'name' => $c->label()], self::cases());
    }
}
