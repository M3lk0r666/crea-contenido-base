<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Integridad administrativa (fase 6.7.1.1, T-51).
 *
 * **Super Admin** es una cuenta con los roles «admin» y «super-admin». El
 * primero le da todo lo de administración por los caminos de siempre
 * (Gate::before, role:admin, administrar-sistema); el segundo la marca como
 * protegida: nadie la elimina, nadie le cambia el rol ni la contraseña desde
 * el portal, y solo se crea desde consola. La columna users.cuenta_protegida
 * (única) impide en la base que existan dos.
 *
 * Mientras una instalación no tenga Super Admin, la regla que sostiene el
 * acceso es otra: **ninguna operación del portal deja el sistema sin
 * administradores**. Las operaciones que podrían hacerlo (quitar el rol de
 * administrador, eliminar a un administrador) pasan por serializar(), para
 * que dos administradores no puedan, a la vez, dejar el sistema vacío.
 */
final class CuentaProtegida
{
    /** Nombre del rol en la base (Spatie). No se asigna desde el portal. */
    public const ROL = 'super-admin';

    /** Cómo se muestra. */
    public const NOMBRE = 'Super Admin';

    /** Vigencia de una contraseña provisional generada por consola. */
    public const HORAS_PROVISIONAL = 72;

    public static function existe(): bool
    {
        return User::where('cuenta_protegida', true)->exists()
            || User::whereHas('roles', fn ($q) => $q->where('name', self::ROL))->exists();
    }

    /**
     * Punto de serialización de las operaciones que cambian quién administra.
     *
     * Se llama **dentro** de una transacción. Escribe la fila del rol admin
     * (sin cambiarla): en MySQL eso toma el bloqueo exclusivo de esa fila
     * hasta el final de la transacción, y en SQLite toma el bloqueo de
     * escritura de la base. La segunda transacción espera a que la primera
     * termine y entonces cuenta los administradores ya actualizados.
     */
    public static function serializar(): void
    {
        DB::table('roles')
            ->where('name', PermisosDelSistema::ROL_TOTAL)
            ->where('guard_name', 'web')
            ->update(['updated_at' => DB::raw('updated_at')]);
    }

    /**
     * ¿Quitarle el rol de administrador a esta cuenta (o eliminarla) dejaría
     * el sistema sin administradores? Llamar después de serializar().
     */
    public static function quedariaSinAdministradores(User $afectado): bool
    {
        $esAdmin = $afectado->roles()->where('name', PermisosDelSistema::ROL_TOTAL)->exists();

        if (! $esAdmin) {
            return false;
        }

        return ! User::whereKeyNot($afectado->getKey())
            ->whereHas('roles', fn ($q) => $q->where('name', PermisosDelSistema::ROL_TOTAL))
            ->exists();
    }

    /**
     * Contraseña provisional: 20 caracteres de un alfabeto sin confusiones
     * (sin 0/O, 1/l/I), en cuatro grupos para dictarla o copiarla. Usa
     * random_int, el generador criptográfico de PHP: unos 116 bits.
     */
    public static function generarPasswordProvisional(): string
    {
        $alfabeto = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnpqrstuvwxyz23456789';
        $grupos = [];

        for ($g = 0; $g < 4; $g++) {
            $grupo = '';
            for ($i = 0; $i < 5; $i++) {
                $grupo .= $alfabeto[random_int(0, strlen($alfabeto) - 1)];
            }
            $grupos[] = $grupo;
        }

        return implode('-', $grupos);
    }

    /**
     * Cierra lo que la cuenta tenía abierto con la contraseña anterior:
     * sesiones guardadas en la base (con SESSION_DRIVER=database), la cookie
     * «recordarme» (remember_token nuevo) y los enlaces de restablecimiento
     * pendientes. Con otros drivers de sesión, las rutas del panel también
     * cierran las sesiones viejas por AuthenticateSession de Jetstream, que
     * compara el hash de la contraseña. No guarda el modelo.
     *
     * @return int sesiones cerradas en la base
     */
    public static function invalidarAccesos(User $usuario): int
    {
        $cerradas = 0;

        if (config('session.driver') === 'database') {
            $cerradas = DB::connection(config('session.connection'))
                ->table(config('session.table', 'sessions'))
                ->where('user_id', $usuario->getKey())
                ->delete();
        }

        DB::table(config('auth.passwords.users.table', 'password_reset_tokens'))
            ->where('email', $usuario->email)
            ->delete();

        $usuario->forceFill(['remember_token' => Str::random(60)]);

        return $cerradas;
    }
}
