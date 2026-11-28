<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * El estilo deja de ser del cliente y pasa a ser de cada documento.
 *
 * Esa casilla en el cliente era un resto del modelo anterior: ahí vivía el
 * tema —los colores del cliente—, y tenía sentido que sus documentos lo
 * heredaran. Al decidir que los colores son del estilo y que del cliente solo
 * van su nombre y su logotipo, la herencia se quedó sin razón de ser.
 *
 * El estilo se elige por **para qué sirve el documento**, no por de quién es:
 * del mismo cliente puede haber una guía rápida y un manual que se vean
 * distinto. Es lo que ya decía el campo `para` de cada estilo.
 *
 * **Antes de quitar la columna se baja su valor a los documentos que estaban
 * heredando.** Sin eso, los que no habían elegido nada pasarían de golpe al
 * predeterminado y cambiarían de aspecto sin que nadie lo pidiera.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['design', 'font_stack'] as $campo) {
            $this->bajarALosDocumentos($campo);
        }

        Schema::table('clients', function (Blueprint $table) {
            $table->dropColumn(['design', 'font_stack']);
        });
    }

    public function down(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            $table->string('design', 60)->nullable()->after('logo_path');
            $table->string('font_stack', 30)->nullable()->after('design');
        });

        // Lo que se bajó a cada documento se queda en cada documento: no hay
        // manera de saber cuál de ellos lo había elegido por su cuenta.
    }

    /** Lo que el cliente tenía puesto pasa a sus documentos que no eligieron. */
    private function bajarALosDocumentos(string $campo): void
    {
        $clientes = DB::table('clients')
            ->whereNotNull($campo)
            ->where($campo, '!=', '')
            ->pluck($campo, 'id');

        foreach ($clientes as $clienteId => $valor) {
            DB::table('projects')
                ->where('client_id', $clienteId)
                ->where(fn ($q) => $q->whereNull($campo)->orWhere($campo, ''))
                ->update([$campo => $valor]);
        }
    }
};
