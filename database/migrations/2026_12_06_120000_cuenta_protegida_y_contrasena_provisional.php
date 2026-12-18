<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Fase 6.7.1.1 (autorizada por Alberto): Super Admin y contraseña provisional.
 *
 * - cuenta_protegida: verdadero solo en la cuenta Super Admin y nulo en todas
 *   las demás. El índice único admite muchos nulos (MySQL y SQLite), así que
 *   la base misma impide que haya dos cuentas protegidas aunque dos procesos
 *   intenten crearlas a la vez. Quién es Super Admin lo dice el rol
 *   «super-admin»; esta columna es el candado de unicidad.
 * - debe_cambiar_password: la contraseña actual es provisional (generada por
 *   consola o puesta por un administrador) y hay que cambiarla al entrar.
 * - password_provisional_vence: hasta cuándo sirve la provisional generada
 *   por consola. Nulo: sin vencimiento.
 *
 * No toca ninguna cuenta existente: las tres columnas nacen vacías o en falso.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('cuenta_protegida')->nullable()->unique()->after('password');
            $table->boolean('debe_cambiar_password')->default(false)->after('cuenta_protegida');
            $table->timestamp('password_provisional_vence')->nullable()->after('debe_cambiar_password');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['cuenta_protegida']);
            $table->dropColumn(['cuenta_protegida', 'debe_cambiar_password', 'password_provisional_vence']);
        });
    }
};
