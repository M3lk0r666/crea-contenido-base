<?php

namespace App\Http\Middleware;

use App\Support\BloqueoDeLimitador;
use App\Support\InicioDeSesion;
use App\Support\LimitadorOcupado;
use Closure;
use Illuminate\Routing\Middleware\ThrottleRequests;

/**
 * Fase 8.0.3 (H-8.0.3-05) · `throttle:<limitador>` con admisión atómica para el
 * limitador «login».
 *
 * El ThrottleRequests de Laravel hace «¿supera el límite?» y «sumar uno» en
 * pasos separados: con solicitudes simultáneas, varias pasan la comprobación
 * antes de que nadie sume (en las pruebas, hasta 9 de 20 con límite 5). Aquí,
 * para «login», cada límite se comprueba y se suma dentro de un bloqueo de su
 * propia clave (BloqueoDeLimitador). El bloqueo cubre solo esas dos
 * operaciones, no la solicitud entera; el resto (cabeceras, respuesta de
 * bloqueo) es el de Laravel.
 *
 * Los demás limitadores con nombre (two-factor, recuperación, restablecer…)
 * siguen exactamente igual que en Laravel: su atomicidad está auditada y
 * registrada aparte (H-8.0.3-07), sin cambios.
 *
 * Se registra en el contenedor en lugar de ThrottleRequests
 * (FortifyServiceProvider), sin tocar vendor.
 */
class LimiteDeSolicitudesAtomico extends ThrottleRequests
{
    /** Limitadores con admisión atómica. */
    public const ATOMICOS = ['login'];

    private ?string $limitador = null;

    protected function handleRequestUsingNamedLimiter($request, Closure $next, $limiterName, Closure $limiter)
    {
        $this->limitador = $limiterName;
        try {
            return parent::handleRequestUsingNamedLimiter($request, $next, $limiterName, $limiter);
        } finally {
            $this->limitador = null;
        }
    }

    protected function handleRequest($request, Closure $next, array $limits)
    {
        if (! in_array($this->limitador, self::ATOMICOS, true)) {
            return parent::handleRequest($request, $next, $limits);
        }

        foreach ($limits as $limit) {
            try {
                $admitida = BloqueoDeLimitador::ejecutar($limit->key, function () use ($limit) {
                    if ($this->limiter->tooManyAttempts($limit->key, $limit->maxAttempts)) {
                        return false;
                    }
                    if (! $limit->afterCallback) {
                        $this->limiter->hit($limit->key, $limit->decaySeconds);
                    }

                    return true;
                });
            } catch (LimitadorOcupado) {
                return InicioDeSesion::respuestaDeBloqueo($request, 1);
            }

            if (! $admitida) {
                throw $this->buildException($request, $limit->key, $limit->maxAttempts, $limit->responseCallback);
            }
        }

        $response = $next($request);

        foreach ($limits as $limit) {
            if ($limit->afterCallback && ($limit->afterCallback)($response)) {
                BloqueoDeLimitador::ejecutar($limit->key, fn () => $this->limiter->hit($limit->key, $limit->decaySeconds));
            }

            $response = $this->addHeaders($response, $limit->maxAttempts, $this->calculateRemainingAttempts($limit->key, $limit->maxAttempts));
        }

        return $response;
    }
}
