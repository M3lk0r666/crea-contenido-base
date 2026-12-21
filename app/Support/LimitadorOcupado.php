<?php

namespace App\Support;

use RuntimeException;

/**
 * Fase 8.0.3 (H-8.0.3-05) · No se obtuvo a tiempo el bloqueo de una clave de
 * limitador. Quien la atrapa responde 429 (Retry-After 1) con el mismo aviso
 * que un bloqueo por límite; el registro distingue los dos casos
 * («Limitador ocupado…» frente a ninguna entrada). El mensaje solo lleva el
 * propósito, nunca la clave.
 */
final class LimitadorOcupado extends RuntimeException
{
    public function __construct(public readonly string $proposito)
    {
        parent::__construct("Limitador ocupado ({$proposito}).");
    }
}
