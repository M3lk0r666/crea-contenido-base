<?php

namespace App\Support;

use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Fase 8.0.3 (T-62) · Normalización de los correos ya guardados en users.email
 * (y en password_reset_tokens.email, que los referencia).
 *
 * 1. Detecta conflictos ANTES de tocar nada: cuentas distintas cuyo correo solo
 *    difiere en mayúsculas o espacios (posibles en SQLite, que distingue
 *    mayúsculas; MariaDB las impide con su índice único sin distinción). Si hay
 *    alguno, se detiene sin cambiar nada y nombra solo los identificadores.
 * 2. Si no hay, cambia en una transacción cada correo a su forma normal, por
 *    id y comprobando el valor anterior. No fusiona cuentas, no borra usuarios,
 *    no cambia ids, roles, permisos ni relaciones.
 *
 * La conversión pierde la escritura original: respaldo() la devuelve para que
 * quien migra la guarde fuera de la base, y restaurar() la vuelve a poner.
 */
final class NormalizacionDeCorreos
{
    /** @return list<list<int>>  grupos de ids que chocarían al normalizar */
    public static function conflictos(?ConnectionInterface $db = null): array
    {
        $db ??= DB::connection();
        $grupos = [];
        foreach ($db->table('users')->orderBy('id')->get(['id', 'email']) as $u) {
            $grupos[(string) CorreoDeUsuario::normalizar($u->email)][] = (int) $u->id;
        }

        return array_values(array_filter($grupos, fn ($ids) => count($ids) > 1));
    }

    /** @return list<string>  correos de tokens que chocarían al normalizar (la clave primaria es el correo) */
    public static function conflictosDeTokens(?ConnectionInterface $db = null): array
    {
        $db ??= DB::connection();
        $grupos = [];
        foreach ($db->table('password_reset_tokens')->pluck('email') as $correo) {
            $grupos[(string) CorreoDeUsuario::normalizar($correo)][] = $correo;
        }

        return array_keys(array_filter($grupos, fn ($c) => count($c) > 1));
    }

    /** @return array<int, string>  id => correo tal como está (para guardarlo fuera de la base antes de migrar) */
    public static function respaldo(?ConnectionInterface $db = null): array
    {
        $db ??= DB::connection();

        return $db->table('users')->orderBy('id')->pluck('email', 'id')->map(fn ($c) => (string) $c)->all();
    }

    /**
     * @return array{usuarios: int, tokens: int}
     *
     * @throws RuntimeException si hay conflictos (sin haber cambiado nada)
     */
    public static function aplicar(?ConnectionInterface $db = null): array
    {
        $db ??= DB::connection();

        $conflictos = self::conflictos($db);
        $deTokens = self::conflictosDeTokens($db);
        if ($conflictos !== [] || $deTokens !== []) {
            throw new RuntimeException('Normalización de correos detenida sin cambios: '
                .($conflictos !== [] ? count($conflictos).' grupo(s) de cuentas con el mismo correo salvo mayúsculas o espacios (ids: '
                    .implode('; ', array_map(fn ($g) => implode(', ', $g), $conflictos)).')' : '')
                .($deTokens !== [] ? ($conflictos !== [] ? ' y ' : '').count($deTokens).' token(s) de recuperación duplicados' : '')
                .'. Resolverlos a mano (no se fusionan ni se borran cuentas).');
        }

        return $db->transaction(function () use ($db) {
            $usuarios = 0;
            foreach ($db->table('users')->orderBy('id')->get(['id', 'email']) as $u) {
                $normal = CorreoDeUsuario::normalizar($u->email);
                if ($normal === $u->email) {
                    continue;
                }
                $cambiadas = $db->table('users')->where('id', $u->id)->where('email', $u->email)->update(['email' => $normal]);
                if ($cambiadas !== 1) {
                    throw new RuntimeException("La cuenta {$u->id} cambió durante la normalización; no se aplicó ningún cambio.");
                }
                $usuarios++;
            }

            $tokens = 0;
            foreach ($db->table('password_reset_tokens')->pluck('email') as $correo) {
                $normal = CorreoDeUsuario::normalizar($correo);
                if ($normal !== $correo) {
                    $tokens += $db->table('password_reset_tokens')->where('email', $correo)->update(['email' => $normal]);
                }
            }

            return ['usuarios' => $usuarios, 'tokens' => $tokens];
        });
    }

    /**
     * Vuelve a poner los correos de un respaldo (reversión). Solo toca las cuentas
     * del respaldo que siguen existiendo y cuyo correo es la forma normal del
     * guardado (no deshace cambios posteriores de la persona). Todo o nada.
     *
     * @param  array<int, string>  $respaldo
     * @return int cuentas restauradas
     */
    public static function restaurar(array $respaldo, ?ConnectionInterface $db = null): int
    {
        $db ??= DB::connection();

        return $db->transaction(function () use ($respaldo, $db) {
            $n = 0;
            foreach ($respaldo as $id => $original) {
                // La comparación se hace en PHP: en MariaDB «Ana@x» = «ana@x» (cotejamiento sin mayúsculas).
                $actual = $db->table('users')->where('id', $id)->value('email');
                if ($actual !== null && $actual !== $original && $actual === CorreoDeUsuario::normalizar($original)) {
                    $n += $db->table('users')->where('id', $id)->update(['email' => $original]);
                }
            }

            return $n;
        });
    }
}
