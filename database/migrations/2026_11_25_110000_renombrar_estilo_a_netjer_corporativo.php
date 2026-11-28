<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * «Moderno institucional» pasa a ser «Netjer corporativo».
 *
 * El estilo con el que nació el sistema se queda con los colores de la casa
 * —naranja y guinda— en vez de con un azul genérico. No es solo un nombre: es
 * la decisión de que el entregable sea un producto de Netjer y no un documento
 * pintado con los colores de cada cliente.
 *
 * **Ningún documento cambia de aspecto.** Hoy se arman con este estilo pero
 * pintados con esos mismos naranja y guinda, que venían del tema; ahora salen
 * del propio estilo. El resultado es el mismo, sin tema de por medio.
 *
 * El identificador vive en tres tablas porque también se guarda con cada
 * archivo entregado: hay que poder decir con qué salió cada uno.
 */
return new class extends Migration
{
    private const ANTES = 'moderno-institucional';

    private const AHORA = 'netjer-corporativo';

    public function up(): void
    {
        $this->renombrar(self::ANTES, self::AHORA);
    }

    public function down(): void
    {
        $this->renombrar(self::AHORA, self::ANTES);
    }

    private function renombrar(string $de, string $a): void
    {
        foreach (['clients', 'projects', 'builds', 'themes'] as $tabla) {
            if (! \Illuminate\Support\Facades\Schema::hasTable($tabla)) {
                continue;
            }

            DB::table($tabla)->where('design', $de)->update(['design' => $a]);
        }
    }
};
