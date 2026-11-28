<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Colores más allá de las tres ranuras.
 *
 * Las tres ranuras —principal, secundario y acento— alcanzaban cuando solo
 * existía el estilo moderno institucional. Los estilos nuevos traen colores
 * que no caben ahí: el naranja encendido de Neo-brutalism y el amarillo señal
 * del Handbook, que es su color de marca.
 *
 * Van en un JSON y no en columnas nuevas porque cada estilo declara las suyas
 * en su manifiesto: así agregar un estilo con un color propio no obliga a una
 * migración más. La clave es el identificador de la ranura («senal», «vivo»)
 * y el valor un #RRGGBB.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('themes', function (Blueprint $table) {
            $table->json('colors')->nullable()->after('accent_color');
        });
    }

    public function down(): void
    {
        Schema::table('themes', function (Blueprint $table) {
            $table->dropColumn('colors');
        });
    }
};
