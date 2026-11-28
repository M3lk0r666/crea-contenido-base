<?php

namespace Database\Seeders;

use App\Services\Ajustes\AjustesDelSistema;
use Illuminate\Database\Seeder;

/**
 * Datos de arranque de la empresa. Se completan desde /admin/configuracion;
 * aquí solo se deja lo mínimo para que el documento no salga sin firma.
 * No pisa lo que ya esté capturado.
 */
class SettingsSeeder extends Seeder
{
    public function run(): void
    {
        $ajustes = app(AjustesDelSistema::class);

        $iniciales = [
            'empresa_nombre' => 'Netjer',
            'pie_documento' => 'Netjer · Uso interno',
        ];

        $ajustes->guardar(array_filter(
            $iniciales,
            fn (string $clave) => $ajustes->obtener($clave) === '',
            ARRAY_FILTER_USE_KEY
        ));
    }
}
