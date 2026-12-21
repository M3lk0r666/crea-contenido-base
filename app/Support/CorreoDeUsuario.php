<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Fase 8.0.3 (T-62) · Normalización del correo con el que una persona inicia
 * sesión (users.email): sin espacios alrededor y en minúsculas. Nada más: no se
 * translitera ni se quitan puntos o etiquetas «+», para no cambiar a qué buzón
 * llega el correo. Fortify ya pasa a minúsculas el correo al iniciar sesión
 * (lowercase_usernames) y la recuperación también; así lo guardado y lo buscado
 * coinciden en SQLite (que distingue mayúsculas) y en MariaDB (que no).
 *
 * Solo para el correo de las cuentas; los correos de contacto de clientes,
 * emisoras o la configuración de correo quedan fuera de T-62.
 */
final class CorreoDeUsuario
{
    public static function normalizar(mixed $correo): mixed
    {
        return is_string($correo) ? Str::lower(trim($correo)) : $correo;
    }
}
