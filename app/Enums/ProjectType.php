<?php

namespace App\Enums;

enum ProjectType: string
{
    case Manual = 'manual';
    case Guia = 'guia';
    case Tutorial = 'tutorial';
    case Referencia = 'referencia';

    public function label(): string
    {
        return match ($this) {
            self::Manual => 'Manual',
            self::Guia => 'Guía de procedimientos',
            self::Tutorial => 'Tutorial',
            self::Referencia => 'Guía rápida / referencia',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Manual => 'Documento extenso dividido en secciones y categorías.',
            self::Guia => 'Procedimientos por tarea, con capturas y pasos.',
            self::Tutorial => 'Contenido de aprendizaje, en orden.',
            self::Referencia => 'Consulta rápida: tablas, atajos y datos.',
        };
    }

    /** @return array<int, array{name: string, id: string, description: string}> */
    public static function options(): array
    {
        return array_map(fn (self $c) => [
            'id' => $c->value,
            'name' => $c->label(),
            'description' => $c->description(),
        ], self::cases());
    }
}
