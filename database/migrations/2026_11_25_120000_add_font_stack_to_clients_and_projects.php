<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * La tipografía, lo único que sobrevive del tema.
 *
 * Los colores pasan a ser del estilo, cerrados. La tipografía no: elegir
 * entre serifa, sans o estrecha es una decisión de legibilidad —«cabe más
 * texto»— y no de marca, así que se queda elegible.
 *
 * Misma escalera que el estilo: lo que diga el documento, si no lo del
 * cliente, si no la que traiga el estilo. Nulo significa «la de arriba», que
 * es un estado distinto de haber elegido esa misma a mano.
 *
 * Solo hace algo en los estilos que miran `--tipografia`; los que traen sus
 * fuentes incrustadas ni siquiera muestran el selector.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            $table->string('font_stack', 30)->nullable()->after('design');
        });

        Schema::table('projects', function (Blueprint $table) {
            $table->string('font_stack', 30)->nullable()->after('design');
        });
    }

    public function down(): void
    {
        Schema::table('clients', fn (Blueprint $table) => $table->dropColumn('font_stack'));
        Schema::table('projects', fn (Blueprint $table) => $table->dropColumn('font_stack'));
    }
};
