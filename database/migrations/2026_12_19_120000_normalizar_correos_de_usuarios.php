<?php

use App\Support\NormalizacionDeCorreos;
use Illuminate\Database\Migrations\Migration;

/**
 * Fase 8.0.3 (T-62) · Normaliza users.email (sin espacios alrededor, en
 * minúsculas) y los correos de password_reset_tokens.
 *
 * - Si hay cuentas que chocarían (mismo correo salvo mayúsculas o espacios),
 *   se detiene SIN cambiar nada y nombra solo sus ids. No fusiona ni borra.
 * - Los cambios van en una transacción (todo o nada) en SQLite y en MariaDB.
 * - Solo cambia datos, no el esquema.
 *
 * Reversión (decisión de Alberto, 19/12/2026): la conversión a minúsculas no se
 * puede deshacer por sí misma, y el único mecanismo de recuperación es el
 * respaldo completo previo de la base (INSTALACION 5.15.1). No se guardan los
 * correos originales en ningún otro lugar.
 *
 * down() se niega (decisión de Alberto, 19/12/2026): lanza una excepción con
 * el procedimiento, así `migrate:rollback`, `migrate:reset` y `migrate:refresh`
 * se detienen aquí, el registro de esta migración se conserva (Laravel lo
 * borra solo después de un down() que termina) y los correos no cambian. Antes,
 * un down() vacío hacía que Laravel la diera por revertida sin serlo.
 * Si en el futuro hay migraciones POSTERIORES, un rollback las revertiría a
 * ellas antes de llegar aquí: la excepción no hace atómico el rollback entero.
 * `migrate:fresh` no llama a down() y no se ve afectado (bases desechables).
 */
return new class extends Migration
{
    public const MENSAJE_IRREVERSIBLE = 'La normalización de correos (T-62) no se revierte con migrate:rollback. '
        .'Restaura el respaldo completo de la base conforme al procedimiento de recuperación (INSTALACION 5.15.1).';

    public function up(): void
    {
        NormalizacionDeCorreos::aplicar();
    }

    public function down(): void
    {
        throw new \RuntimeException(self::MENSAJE_IRREVERSIBLE);
    }
};
