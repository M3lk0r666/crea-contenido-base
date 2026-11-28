<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * El documento pasa de dos a tres colores: principal, secundario y acento.
 *
 * Los temas que ya existen toman como secundario su color principal, para
 * que ninguno cambie de golpe; cada quien elige el tercero cuando quiera.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('themes', function (Blueprint $table) {
            $table->string('secondary_color', 7)->nullable()->after('primary_color');
        });

        DB::table('themes')->whereNull('secondary_color')->update(['secondary_color' => DB::raw('primary_color')]);
    }

    public function down(): void
    {
        Schema::table('themes', function (Blueprint $table) {
            $table->dropColumn('secondary_color');
        });
    }
};
