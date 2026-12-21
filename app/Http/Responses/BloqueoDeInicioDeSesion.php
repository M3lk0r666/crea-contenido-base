<?php

namespace App\Http\Responses;

use App\Support\ContadorDeFallosDeInicio;
use App\Support\InicioDeSesion;
use Laravel\Fortify\Contracts\LockoutResponse;

/**
 * Fase 8.0.3 (T-69) · Respuesta del contador de fallos (EnsureLoginIsNotThrottled):
 * la misma que la del límite de solicitudes (InicioDeSesion::respuestaDeBloqueo),
 * con HTTP 429 y Retry-After. La de Fortify devolvía una redirección con un error
 * de validación y otro texto.
 */
class BloqueoDeInicioDeSesion implements LockoutResponse
{
    public function __construct(protected ContadorDeFallosDeInicio $contador)
    {
    }

    public function toResponse($request)
    {
        return InicioDeSesion::respuestaDeBloqueo($request, (int) $this->contador->availableIn($request));
    }
}
