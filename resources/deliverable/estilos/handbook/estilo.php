<?php

/*
|--------------------------------------------------------------------------
| Handbook
|--------------------------------------------------------------------------
| Manual técnico ilustrado: fondo de papel gris, hojas blancas con filete
| negro de 2 px y sombra dura encima, amarillo señal para lo que manda y
| bloques didácticos con su insignia dibujada.
|
| Portado de los HTML que están en disenos-nuevos/handbook/, midiendo su
| configuración de Tailwind en vez de ajustar a ojo. El amarillo y la tinta
| negra son estructurales, como el filete de Neo-brutalism: el tema del
| cliente entra por las tres ranuras de siempre (azul, verde y rojo), que
| aquí son los acentos y no la identidad.
|
| Usa el armazón compartido (estilos/base): mismos ids y mismo JavaScript.
| Todo el cambio está en las hojas de estilo.
*/

return [
    'nombre' => 'Handbook',

    'descripcion' => 'Manual ilustrado de alto contraste: hojas de papel con filete negro, '
        .'pasos numerados y recuadros didácticos con icono.',

    'para' => 'Manuales de operación y guías de capacitación.',

    // El orden importa: la tipografía primero, luego la interfaz, y al final
    // los ajustes al cuerpo de la página.
    'estilos' => ['tipografias.css', 'interfaz.css', 'contenido.css'],

    'script' => 'documento.js',

    'vista' => 'documento',

    'paquete' => true,

    'contrato' => 1,

    /*
     * Qué hace este estilo con el tema.
     *
     * Casi nada, y conviene decirlo: su color de marca es el amarillo señal,
     * que va aparte. De las tres ranuras, el secundario no se usa en ninguna
     * regla y el acento solo en el borde de la insignia de borrador. Si el
     * formulario dijera lo de siempre —«menú activo, pasos y botones»—
     * estaría mintiendo.
     */
    'tema' => [
        'paleta' => ['primario' => '#2776C7', 'secundario' => '#279B55', 'acento' => '#D94A38'],

        // Trae «Reddit Sans» y «Red Hat Display» incrustadas y no mira
        // «--tipografia»: ofrecer el selector aquí no cambiaría nada.
        'tipografia' => false,

        'ranuras' => [
            'primario' => [
                'ayuda' => 'Apenas se nota: este estilo pinta con el amarillo señal, de abajo.',
                'texto' => 'claro',
            ],
            'secundario' => [
                'ayuda' => 'Sin uso en este estilo. Los recuadros didácticos traen su propia paleta.',
                'texto' => 'claro',
                'usa' => false,
            ],
            'acento' => [
                'ayuda' => 'Solo el contorno de la insignia de «borrador».',
                'texto' => 'claro',
            ],
        ],
        'extra' => [
            'senal' => [
                'etiqueta' => 'Señal',
                'ayuda' => 'El color que manda: menú activo, numeración de pasos, botones y el cintillo de la portada. Lleva texto oscuro encima.',
                'omision' => '#FFD600',
                'texto' => 'oscuro',
            ],
        ],
        'fijos' => [
            [
                'etiqueta' => 'Tinta',
                'color' => '#171717',
                'porque' => 'Los filetes y las cajas negras son la mitad del carácter del manual ilustrado.',
            ],
        ],
    ],
];
