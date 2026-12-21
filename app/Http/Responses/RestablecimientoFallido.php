<?php

namespace App\Http\Responses;

use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\FailedPasswordResetResponse;

/**
 * Fase 8.0.3 (H-8.0.3-03) · Respuesta de POST /reset-password cuando el broker no
 * restablece la contraseña.
 *
 * Antes, Fortify devolvía trans($status): «El token… es inválido» si la cuenta
 * existía y «No encontramos ningún usuario…» si no, así que el texto revelaba la
 * cuenta. Para los dos estados equivalentes (INVALID_USER e INVALID_TOKEN, que
 * cubre token inválido, expirado, ya usado o de otra cuenta) responde siempre lo
 * mismo: mismo mensaje, misma clave de error (`email`), misma redirección con el
 * correo escrito y la misma estructura JSON (422). Cualquier otro estado, que hoy
 * el broker no produce en este flujo, conserva el texto de Laravel.
 *
 * No cambia la validación del token, su expiración ni su consumo (los hace el
 * broker), ni las reglas de contraseña, el 2FA o los limitadores. No añade esperas:
 * los tiempos (T-60c) siguen fuera del alcance.
 */
class RestablecimientoFallido implements FailedPasswordResetResponse
{
    public const MENSAJE = 'El enlace de restablecimiento no es válido o ha expirado. Solicita uno nuevo para continuar.';

    public function __construct(protected string $status) {}

    public function toResponse($request)
    {
        $mensaje = in_array($this->status, [Password::INVALID_USER, Password::INVALID_TOKEN], true)
            ? self::MENSAJE
            : trans($this->status);

        if ($request->wantsJson()) {
            throw ValidationException::withMessages(['email' => [$mensaje]]);
        }

        return back()
            ->withInput($request->only('email'))
            ->withErrors(['email' => $mensaje]);
    }
}
