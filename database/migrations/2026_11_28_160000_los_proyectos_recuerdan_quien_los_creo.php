<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Los proyectos recuerdan quién los creó.
 *
 * Hasta ahora no se guardaba en ningún lado: la tabla tenía los creadores
 * asignados —quién puede trabajarlo— pero no quién lo levantó. Con el taller
 * compartido, donde todos ven todo, esa es justo la pregunta que uno se hace
 * al mirar la lista.
 *
 * **Los proyectos que ya existen se quedan sin autor, a propósito.** Se
 * podría adivinar a partir de quién hizo la primera construcción o editó la
 * primera página, pero una suposición presentada como un hecho es peor que
 * un hueco: nadie volvería a dudar de ella. En pantalla salen como «sin
 * registrar», que es la verdad.
 *
 * Si el usuario se da de baja, el proyecto no se va con él: la columna queda
 * en nulo y el documento sigue ahí.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('projects', function (Blueprint $tabla) {
            $tabla->foreignId('created_by')->nullable()->after('status')
                ->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('projects', function (Blueprint $tabla) {
            $tabla->dropConstrainedForeignId('created_by');
        });
    }
};
