<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * El diseño del entregable, separado del tema.
 *
 * Es el identificador de una carpeta en resources/deliverable/disenos, no una
 * llave foránea: los diseños viven en disco, no en la base. Si la carpeta
 * desaparece, el documento se construye con el predeterminado y se avisa.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            $table->string('design', 60)->nullable()->after('theme_id');
        });

        Schema::table('projects', function (Blueprint $table) {
            $table->string('design', 60)->nullable()->after('theme_id');
        });

        // Queda registrado con qué diseño salió cada archivo entregado.
        Schema::table('builds', function (Blueprint $table) {
            $table->string('design', 60)->nullable()->after('output_mode');
        });
    }

    public function down(): void
    {
        Schema::table('clients', fn (Blueprint $table) => $table->dropColumn('design'));
        Schema::table('projects', fn (Blueprint $table) => $table->dropColumn('design'));
        Schema::table('builds', fn (Blueprint $table) => $table->dropColumn('design'));
    }
};
