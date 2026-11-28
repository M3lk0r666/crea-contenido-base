<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Cuándo se borró el archivo de una construcción.
 *
 * El archivo se depura para liberar disco, pero la fila se queda: el
 * historial de qué se entregó, cuándo y con qué avisos es parte de lo que el
 * sistema promete. Esta fecha distingue «lo borramos nosotros al hacer sitio»
 * de «el archivo no está y no sabemos por qué».
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('builds', function (Blueprint $table) {
            $table->timestamp('purged_at')->nullable()->after('duration_ms');
        });
    }

    public function down(): void
    {
        Schema::table('builds', fn (Blueprint $table) => $table->dropColumn('purged_at'));
    }
};
