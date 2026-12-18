<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Responses\RespuestaNeutraDeRecuperacion;
use App\Support\RecuperacionDeContrasena;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Laravel\Fortify\Fortify;

/**
 * POST /forgot-password (fase 6.7.5.1).
 *
 * Hace lo mismo que el controlador de Fortify —mismo broker, misma búsqueda,
 * misma espera entre tokens, mismo paso a minúsculas— con dos diferencias:
 * el envío pasa por el callback del broker para atrapar los fallos del
 * transporte (T-61) y la respuesta es siempre la neutra (T-60a). El límite de
 * solicitudes (T-60b) lo pone la ruta.
 */
class SolicitudDeRecuperacionController extends Controller
{
    public function __invoke(Request $request): RespuestaNeutraDeRecuperacion
    {
        $campo = Fortify::email();

        $request->validate(
            [$campo => ['required', 'string', 'email', 'max:255']],
            [],
            [$campo => 'correo electrónico'],
        );

        $correo = (string) $request->input($campo);

        if (config('fortify.lowercase_usernames')) {
            $correo = Str::lower($correo);
        }

        // Una solicitud a la vez por correo: el broker borra e inserta el token
        // sin transacción, y dos solicitudes simultáneas chocaban con la clave
        // primaria (error 500 con el correo en el registro). Con el candado, la
        // segunda espera y encuentra el token recién creado (espera del broker).
        $resultado = RecuperacionDeContrasena::enExclusiva($correo, fn () => Password::broker(config('fortify.passwords'))->sendResetLink(
            [$campo => $correo],
            fn ($usuario, $token) => RecuperacionDeContrasena::enviar($usuario, $token, $request),
        ));

        // INVALID_USER y RESET_THROTTLED no pasan por el callback.
        if (! $request->attributes->has(RecuperacionDeContrasena::ATRIBUTO)) {
            $request->attributes->set(RecuperacionDeContrasena::ATRIBUTO, $resultado);
        }

        return new RespuestaNeutraDeRecuperacion($resultado);
    }
}
