<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * La identidad de la empresa pasa a ser la del emisor 1.
 *
 * Hasta ahora había una sola empresa y sus datos vivían en ajustes con el
 * prefijo «empresa_». Desde que son dos, cada una tiene su juego completo
 * —nombre, sitio, correo, teléfono, logo, color y pie— y un interruptor
 * dice cuál emite.
 *
 * Lo que ya estaba capturado se conserva como emisor 1. Nadie tiene que
 * volver a escribir nada ni a subir el logo otra vez: la ruta del archivo
 * se copia tal cual, así que el logo sigue donde estaba.
 *
 * **Las filas viejas no se borran en la subida.** Si hubiera que volver
 * atrás, ahí están; y una fila de más en una tabla de ajustes no estorba a
 * nadie, porque «todos()» solo devuelve lo que está en CAMPOS.
 */
return new class extends Migration
{
    /** La clave vieja y el campo del emisor al que corresponde. */
    private const EQUIVALENCIAS = [
        'empresa_nombre' => 'nombre',
        'empresa_sitio' => 'sitio',
        'empresa_correo' => 'correo',
        'empresa_telefono' => 'telefono',
        'empresa_logo' => 'logo',
        'empresa_color' => 'color',
        'pie_documento' => 'pie',
    ];

    public function up(): void
    {
        $viejos = DB::table('settings')
            ->whereIn('key', array_keys(self::EQUIVALENCIAS))
            ->pluck('value', 'key');

        foreach (self::EQUIVALENCIAS as $clave => $campo) {
            $valor = (string) ($viejos[$clave] ?? '');

            if ($valor === '') {
                continue;
            }

            DB::table('settings')->updateOrInsert(
                ['key' => "emisor1_{$campo}"],
                ['value' => $valor, 'updated_at' => now(), 'created_at' => now()]
            );
        }

        // Que el portal siga viéndose igual que antes de la migración.
        DB::table('settings')->updateOrInsert(
            ['key' => 'emisor_activo'],
            ['value' => '1', 'updated_at' => now(), 'created_at' => now()]
        );

        $this->olvidarLaCache();
    }

    public function down(): void
    {
        $nuevos = DB::table('settings')
            ->whereIn('key', array_map(fn ($c) => "emisor1_{$c}", self::EQUIVALENCIAS))
            ->pluck('value', 'key');

        foreach (self::EQUIVALENCIAS as $clave => $campo) {
            $valor = (string) ($nuevos["emisor1_{$campo}"] ?? '');

            if ($valor === '') {
                continue;
            }

            DB::table('settings')->updateOrInsert(
                ['key' => $clave],
                ['value' => $valor, 'updated_at' => now(), 'created_at' => now()]
            );
        }

        $this->olvidarLaCache();
    }

    /**
     * Los ajustes se guardan en caché «para siempre»: sin esto, el portal
     * seguiría leyendo la identidad vieja hasta que algo la limpiara.
     */
    private function olvidarLaCache(): void
    {
        try {
            app(\App\Services\Ajustes\AjustesDelSistema::class)->olvidar();
        } catch (\Throwable) {
            // En una base recién creada el servicio puede no resolverse.
        }
    }
};
