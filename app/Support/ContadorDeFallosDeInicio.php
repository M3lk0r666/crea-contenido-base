<?php

namespace App\Support;

use Illuminate\Http\Request;
use Laravel\Fortify\LoginRateLimiter;

/**
 * Fase 8.0.3 (T-69, T-70) · Contador de autenticaciones FALLIDAS del inicio de
 * sesión (5 fallos permitidos; el 6.º intento dentro de la ventana de 60 s se
 * bloquea). Sustituye al LoginRateLimiter de Fortify (mismos métodos, que usan
 * EnsureLoginIsNotThrottled, RedirectIfTwoFactorAuthenticatable,
 * AttemptToAuthenticate y PrepareAuthenticatedSession) con dos cambios:
 *
 *  - la clave es HMAC («login-fallos»), sin correo ni IP legibles (T-70);
 *  - el reinicio tras completar la autenticación lo hace Fortify
 *    (PrepareAuthenticatedSession) cuando no hay dos pasos; con dos pasos se
 *    reinicia solo al completar el segundo factor o un código de recuperación
 *    válido (InicioDeSesion::recordarContadorPendiente / reiniciarTrasDosPasos).
 *
 * Es independiente del límite de solicitudes («login-solicitudes»), que cuenta
 * todas las peticiones y no se reinicia al entrar.
 *
 * H-8.0.3-05: sumar y reiniciar pasan por BloqueoDeLimitador (bloqueo de esta
 * clave, reentrante). En el inicio de sesión el bloqueo ya lo tomó
 * ProtegerContadorDeFallos para todo el pipeline; fuera de él (segundo paso,
 * herramientas) lo toma aquí.
 */
class ContadorDeFallosDeInicio extends LoginRateLimiter
{
    public const MAXIMO = 5;

    public const VENTANA = 60;

    public function increment(Request $request)
    {
        return BloqueoDeLimitador::ejecutar($this->claveDe($request), fn () => parent::increment($request));
    }

    public function clear(Request $request)
    {
        return BloqueoDeLimitador::ejecutar($this->claveDe($request), fn () => parent::clear($request));
    }

    public function claveDe(Request $request): string
    {
        return $this->throttleKey($request);
    }

    protected function throttleKey(Request $request)
    {
        return ClavesDeLimitador::correoEIp('login-fallos', $request->input(\Laravel\Fortify\Fortify::username()), $request->ip());
    }
}
