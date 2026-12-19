<?php

namespace Tests\Soporte\Identidad;

/**
 * Fase 8.0.1 (T-67) · El símbolo de Doc’s Studio tal como se aprobó en la 6.7.7.
 *
 * Es la referencia de identidad de `public/favicon.svg`. Se guarda aquí, como texto
 * dentro de PHP, y no como un .svg aparte: la copia de archivos al equipo agrega
 * metadatos de procedencia a las imágenes, y la referencia tiene que quedar
 * exactamente igual a la aprobada (md5 f5157ac3bbaf68fe50908c907111c53c, 610 bytes).
 * FaviconSeguroTest comprueba esa huella para que nadie la cambie sin darse cuenta.
 */
final class FaviconAprobado
{
    public const MD5 = 'f5157ac3bbaf68fe50908c907111c53c';

    public const SVG = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><title>Doc’s Studio</title>'
        .'<style>.f{fill:#82734F}.g{fill:#FFFFFF}@media (prefers-color-scheme:dark){.f{fill:#C7B58A}.g{fill:#171614}}</style>'
        .'<rect class="f" width="64" height="64" rx="14"/>'
        .'<path class="g" transform="translate(14 14) scale(1.5)" d="M13 21V23H11V21H3C2.44772 21 2 20.5523 2 20V4C2 3.44772 2.44772 3 3 3H9C10.1947 3 11.2671 3.52375 12 4.35418C12.7329 3.52375 13.8053 3 15 3H21C21.5523 3 22 3.44772 22 4V20C22 20.5523 21.5523 21 21 21H13ZM20 19V5H15C13.8954 5 13 5.89543 13 7V19H20ZM11 19V7C11 5.89543 10.1046 5 9 5H4V19H11Z"/>'
        ."</svg>\n";

    /** Colores aprobados: marca y libro, en claro y en oscuro (DESIGN_SYSTEM §8.11). */
    public const COLORES = ['#82734F', '#FFFFFF', '#C7B58A', '#171614'];
}
