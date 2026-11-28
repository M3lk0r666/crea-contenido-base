<?php

/*
|--------------------------------------------------------------------------
| Neo-brutalism
|--------------------------------------------------------------------------
| Bordes negros de 2 px, sombras sólidas desplazadas y etiquetas en
| versalitas. Sin degradados ni sombras difusas: la profundidad se construye
| con contraste y filetes.
|
| Usa el armazón compartido (estilos/base): mismos ids y mismo JavaScript que
| el moderno institucional. Todo el cambio está en las hojas de estilo, que
| es justo lo que el contrato permite.
*/

return [
    'nombre' => 'Neo-brutalism',

    'descripcion' => 'Bordes negros marcados, sombras duras y etiquetas en versalitas. '
        .'Se lee como una ficha técnica.',

    'para' => 'Documentación de software.',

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
     * Menos de lo que parece: el carácter lo pone el filete negro, que no se
     * negocia. Las tres ranuras pintan la sección activa y poco más, y el
     * naranja vivo de los estados encendidos es un cuarto color que no cabe
     * en ellas, así que se declara aparte.
     */
    'tema' => [
        'paleta' => ['primario' => '#AB3600', 'secundario' => '#006C4C', 'acento' => '#765B00'],

        // Trae «Inter» incrustada.
        'tipografia' => false,

        'ranuras' => [
            'primario' => [
                'ayuda' => 'Sección activa del menú, el primer tramo de la franja y el tono de las tarjetas.',
                'texto' => 'claro',
            ],
            'secundario' => [
                'ayuda' => 'Segundo tramo de la franja y el filete de las notas informativas.',
                'texto' => 'claro',
            ],
            'acento' => [
                'ayuda' => 'Tercer tramo de la franja y el filete de las notas pendientes.',
                'texto' => 'claro',
            ],
        ],
        'extra' => [
            'vivo' => [
                'etiqueta' => 'Encendido',
                'ayuda' => 'Botón principal, filtro elegido y el botón de «siguiente». Lleva texto oscuro encima.',
                'omision' => '#FF713D',
                'texto' => 'oscuro',
            ],
        ],
        'fijos' => [
            [
                'etiqueta' => 'Filete',
                'color' => '#242424',
                'porque' => 'Es el estilo. Con la paleta de un cliente encima dejaría de ser neo-brutalism.',
            ],
        ],
    ],
];
