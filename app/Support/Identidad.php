<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Identidad pública del producto (fase 6.7.7, R-79).
 *
 * «Doc’s Studio» es la marca del portal. Es independiente de APP_NAME (que
 * sigue siendo un dato técnico: correos, configuración), de la empresa
 * emisora configurada y de la identidad de cada documento. Aquí vive el
 * nombre y la convención de títulos del navegador: «Sección | Doc’s Studio».
 */
final class Identidad
{
    /** Nombre del producto, con el apóstrofo tipográfico. */
    public const MARCA = 'Doc’s Studio';

    /** Separador de los títulos del navegador. */
    public const SEPARADOR = ' | ';

    /** Largo máximo de la parte variable (nombres de proyectos o páginas). */
    public const LARGO_SECCION = 60;

    /**
     * Título de la pestaña: «Sección | Doc’s Studio», o solo la marca.
     * La sección se recorta si es muy larga; nunca lleva datos de la cuenta.
     */
    public static function titulo(?string $seccion = null): string
    {
        $seccion = trim((string) $seccion);

        if ($seccion === '' || $seccion === self::MARCA) {
            return self::MARCA;
        }

        return Str::limit($seccion, self::LARGO_SECCION, '…').self::SEPARADOR.self::MARCA;
    }
}
