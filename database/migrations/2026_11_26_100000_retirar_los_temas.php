<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Se retira el concepto de tema.
 *
 * El entregable es un producto de la casa: cada estilo trae su paleta cerrada
 * y del cliente van su nombre y su logotipo. Con eso, un tema —tres colores y
 * una tipografía guardados aparte— dejó de significar nada: lo que el color
 * hacía dependía del estilo, así que los dos ejes nunca fueron independientes.
 *
 * Lo que sobrevive del tema es la tipografía, que ya vive en cada documento
 * porque es una decisión de lectura y no de marca.
 *
 * **No tiene vuelta atrás.** Los colores guardados en esta tabla se pierden;
 * los que importaban son hoy la paleta de fábrica del estilo «Netjer
 * corporativo», que vive en disco junto al código.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['clients', 'projects'] as $tabla) {
            if (! Schema::hasColumn($tabla, 'theme_id')) {
                continue;
            }

            Schema::table($tabla, function (Blueprint $table) {
                // Suelta la foránea y la columna de una vez, sin tener que
                // adivinar cómo se llamó el índice al crearlo.
                $table->dropConstrainedForeignId('theme_id');
            });
        }

        Schema::dropIfExists('themes');

        // El permiso se fue del catálogo: la fila que quedó en la base no la
        // muestra ya ninguna pantalla, pero tampoco tiene por qué seguir ahí.
        if (Schema::hasTable('permissions')) {
            DB::table('permissions')->where('name', 'temas.gestionar')->delete();
        }
    }

    public function down(): void
    {
        // Sin vuelta: la tabla volvería vacía y las columnas sin apuntar a
        // nada, que es peor que no tenerlas. Para recuperar el concepto hay
        // que revertir también el código que lo usaba.
    }
};
