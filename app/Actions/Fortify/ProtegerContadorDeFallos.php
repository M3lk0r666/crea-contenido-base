<?php

namespace App\Actions\Fortify;

use App\Support\BloqueoDeLimitador;
use App\Support\ContadorDeFallosDeInicio;
use App\Support\InicioDeSesion;
use App\Support\LimitadorOcupado;
use Closure;
use Illuminate\Http\Request;

/**
 * Fase 8.0.3 (H-8.0.3-05) · Primer paso del pipeline de inicio de sesión.
 *
 * El contador de fallos se consulta al principio (EnsureLoginIsNotThrottled)
 * y se suma después de validar la contraseña (RedirectIfTwoFactor… /
 * AttemptToAuthenticate). Si varias solicitudes de la misma cuenta e IP
 * llegan a la vez, todas pasarían la consulta antes de que se sume ningún
 * fallo. Este paso toma el bloqueo de la clave «login-fallos» de esa cuenta e
 * IP y lo mantiene hasta que el resto del pipeline termina: consulta,
 * validación, suma del fallo o reinicio (PrepareAuthenticatedSession) quedan
 * en una sola operación. Solo serializa solicitudes de la misma cuenta e IP
 * (que el límite de solicitudes ya reduce a 5 por minuto); no hay bloqueo
 * global.
 *
 * Si no se obtiene el bloqueo a tiempo, responde 429 sin validar nada.
 */
class ProtegerContadorDeFallos
{
    public function __construct(private ContadorDeFallosDeInicio $contador) {}

    public function handle(Request $request, Closure $next)
    {
        try {
            return BloqueoDeLimitador::ejecutar($this->contador->claveDe($request), fn () => $next($request));
        } catch (LimitadorOcupado) {
            return InicioDeSesion::respuestaDeBloqueo($request, 1);
        }
    }
}
