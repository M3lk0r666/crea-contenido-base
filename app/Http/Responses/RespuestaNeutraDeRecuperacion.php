<?php

namespace App\Http\Responses;

use App\Support\RecuperacionDeContrasena;
use Illuminate\Http\JsonResponse;
use Laravel\Fortify\Contracts\FailedPasswordResetLinkRequestResponse;
use Laravel\Fortify\Contracts\SuccessfulPasswordResetLinkRequestResponse;

/**
 * La única respuesta de «¿Olvidaste tu contraseña?» a una solicitud válida
 * (fase 6.7.5.1, T-60a): mismo código, mismo destino, mismo mensaje, haya o no
 * cuenta y haya salido o no el correo. El resultado interno se recibe pero no
 * se muestra.
 *
 * También queda ligada a los dos contratos de Fortify, para que el
 * controlador original, si alguna vez atendiera la ruta, responda igual.
 */
class RespuestaNeutraDeRecuperacion implements FailedPasswordResetLinkRequestResponse, SuccessfulPasswordResetLinkRequestResponse
{
    public function __construct(public readonly string $status = '') {}

    public function toResponse($request)
    {
        if ($request->wantsJson()) {
            return new JsonResponse(['message' => RecuperacionDeContrasena::MENSAJE_NEUTRO], 200);
        }

        return redirect()->route('password.request')
            ->with('status', RecuperacionDeContrasena::MENSAJE_NEUTRO);
    }
}
