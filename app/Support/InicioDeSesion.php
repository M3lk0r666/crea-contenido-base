<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ViewErrorBag;
use Symfony\Component\HttpFoundation\Response;

/**
 * Fase 8.0.3 (T-69) · Política del inicio de sesión.
 *
 * Dos controles independientes, los dos por correo + IP y con claves HMAC:
 *
 *  1. Límite de solicitudes («login-solicitudes»): 5 peticiones POST /login por
 *     minuto, correctas o no. No se reinicia nunca al entrar. Es el
 *     «throttle:login» de Fortify.
 *  2. Contador de fallos («login-fallos», ContadorDeFallosDeInicio): 5
 *     autenticaciones fallidas permitidas; el 6.º intento dentro de la ventana
 *     se bloquea. Se reinicia solo al completar la autenticación: sin dos pasos,
 *     al establecer la sesión; con dos pasos, al validar el segundo factor o un
 *     código de recuperación. Validar solo la contraseña, abandonar, cancelar o
 *     fallar el segundo paso no lo reinicia.
 *
 * Cualquiera de los dos responde igual (HTTP 429, Retry-After y el mismo
 * aviso en la pantalla de inicio de sesión), exista o no la cuenta.
 */
final class InicioDeSesion
{
    public const MENSAJE_BLOQUEO = 'Demasiados intentos de inicio de sesión. Espera unos instantes antes de volver a intentarlo.';

    /** Clave de sesión con la clave HMAC del contador mientras está pendiente el segundo paso. */
    public const SESION_CONTADOR = 'login.contador_de_fallos';

    /** Respuesta común a los dos bloqueos (no dice cuál fue ni si la cuenta existe). */
    public static function respuestaDeBloqueo(Request $request, int $segundos): Response
    {
        $segundos = max(1, $segundos);
        $cabeceras = [
            'Retry-After' => $segundos,
            'X-RateLimit-Limit' => ContadorDeFallosDeInicio::MAXIMO,
            'X-RateLimit-Remaining' => 0,
        ];

        if ($request->expectsJson()) {
            return response()->json(['message' => self::MENSAJE_BLOQUEO], 429, $cabeceras);
        }

        // Sin los errores de la petición anterior («credenciales no coinciden»): solo el aviso.
        // (Los componentes leen $errors de lo compartido, por eso se comparte vacío.)
        view()->share('errors', new ViewErrorBag);

        return response()->view('auth.login', ['bloqueado' => true], 429, $cabeceras);
    }

    /** Al pedir el segundo paso: recordar qué contador reiniciar si se completa. */
    public static function recordarContadorPendiente(Request $request): void
    {
        if ($request->hasSession()) {
            $request->session()->put(self::SESION_CONTADOR, app(ContadorDeFallosDeInicio::class)->claveDe($request));
        }
    }

    /** Segundo paso completado (código o código de recuperación): reiniciar el contador de fallos. */
    public static function reiniciarTrasDosPasos(Request $request): void
    {
        if ($request->hasSession() && ($clave = $request->session()->pull(self::SESION_CONTADOR))) {
            // H-8.0.3-05: con el bloqueo de la clave, para no cruzarse con un fallo que se esté sumando.
            // Si no se obtiene a tiempo, el contador no se reinicia (queda hasta que expire la ventana):
            // es el lado seguro y la sesión ya está iniciada.
            try {
                BloqueoDeLimitador::ejecutar((string) $clave, fn () => RateLimiter::clear((string) $clave));
            } catch (LimitadorOcupado) {
                // Ya registrado por BloqueoDeLimitador (solo el propósito).
            }
        }
    }
}
