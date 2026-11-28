<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Un tema deja de ser «colores sueltos» y pasa a ser una apariencia completa.
 *
 * Hasta ahora el estilo se elegía por proyecto y el tema por cliente, como si
 * fueran dos ejes libres. No lo son: lo que significa cada color depende del
 * estilo —en el Handbook el primario «apenas se nota» y el secundario no se
 * usa—, así que un tema no se puede llevar de un estilo a otro con sentido.
 *
 * - `design`: de qué estilo sale esta apariencia.
 * - `is_base`: las que se siembran desde el disco. Se ven y se duplican, pero
 *   no se editan: los estilos viven junto al código y un cambio hecho aquí se
 *   perdería en el siguiente despliegue.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('themes', function (Blueprint $table) {
            $table->string('design', 60)->nullable()->after('slug');
            $table->boolean('is_base')->default(false)->after('is_default');
        });
    }

    public function down(): void
    {
        Schema::table('themes', function (Blueprint $table) {
            $table->dropColumn(['design', 'is_base']);
        });
    }
};
