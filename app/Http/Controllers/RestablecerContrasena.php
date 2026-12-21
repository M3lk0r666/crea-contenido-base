<?php

namespace App\Http\Controllers;

use App\Support\CorreoDeUsuario;
use Illuminate\Contracts\Support\Responsable;
use Illuminate\Http\Request;
use Laravel\Fortify\Fortify;
use Laravel\Fortify\Http\Controllers\NewPasswordController;

/**
 * Fase 8.0.3 (H-8.0.3-06) · POST /reset-password con el correo normalizado.
 *
 * Fortify pasa el correo a minúsculas al iniciar sesión, al pedir la
 * recuperación y en el perfil (`lowercase_usernames`), pero no aquí: en
 * SQLite, un correo tecleado con mayúsculas no encontraba la cuenta (en
 * MariaDB sí, por la intercalación). Antes de que el broker busque la cuenta
 * y valide el token, el correo pasa por CorreoDeUsuario::normalizar (recorte
 * y minúsculas, sin tocar puntos ni etiquetas «+»), el mismo criterio con el
 * que se guardan las cuentas (T-62). Todo lo demás es el controlador de
 * Fortify: validación del token, caducidad, consumo, reglas de contraseña y la
 * respuesta neutra (H-8.0.3-03). Se registra en el contenedor en lugar del de
 * Fortify (FortifyServiceProvider), sin tocar vendor.
 */
class RestablecerContrasena extends NewPasswordController
{
    public function store(Request $request): Responsable
    {
        $campo = Fortify::email();
        if (is_string($request->input($campo))) {
            $request->merge([$campo => CorreoDeUsuario::normalizar($request->input($campo))]);
        }

        return parent::store($request);
    }
}
