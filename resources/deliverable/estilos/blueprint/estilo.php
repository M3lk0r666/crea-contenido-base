<?php

/*
|--------------------------------------------------------------------------
| Blueprint
|--------------------------------------------------------------------------
| Un plano de ingeniería: fondo azulado, tarjetas blancas con filete de
| 1 px, esquinas casi rectas y etiquetas técnicas en condensada y
| versalitas —códigos de figura, de revisión, de sección—.
|
| Usa el armazón compartido (estilos/base): mismos ids y mismo JavaScript
| que los demás estilos. Todo el cambio está en las hojas.
|
| Se distingue de «Rexten corporativo», que también es sobrio y azul, en
| algo de fondo: aquí el papel está teñido y el contenido va en tarjetas
| blancas recortadas contra él; en Rexten el papel es blanco y continuo.
| Uno se lee como un plano, el otro como un manual.
*/

return [
    'nombre' => 'Blueprint',

    'descripcion' => 'Fondo azulado, tarjetas blancas con filete fino y etiquetas técnicas '
        .'en condensada. Se lee como un plano de ingeniería.',

    'para' => 'Infraestructura de red, topologías y procedimientos de campo.',

    // El orden importa: la tipografía primero, luego la interfaz, y al final
    // los ajustes al cuerpo de la página.
    'estilos' => ['tipografias.css', 'interfaz.css', 'contenido.css'],

    'script' => 'documento.js',

    'vista' => 'documento',

    'paquete' => true,

    'contrato' => 1,

    /*
     * Qué hace este estilo con cada color.
     *
     * El original se apoya en dos: el azul marino de los encabezados y el
     * cian técnico de lo que se puede tocar. El tercero es un cian más
     * hondo, para lo que tiene que distinguirse de un enlace sin gritar.
     */
    'tema' => [
        'paleta' => ['primario' => '#12304A', 'secundario' => '#007EA7', 'acento' => '#004D67'],

        // Trae «IBM Plex Sans», «Barlow Semi Condensed» e «IBM Plex Mono».
        'tipografia' => false,

        'ranuras' => [
            'primario' => [
                'ayuda' => 'Títulos, encabezados de sección, el menú activo, el botón principal '
                    .'y el marco del pie.',
                'texto' => 'claro',
            ],
            'secundario' => [
                'ayuda' => 'Enlaces, códigos de figura, el filete del elemento activo y el '
                    .'contorno de las tarjetas al pasar el mouse.',
                'texto' => 'claro',
            ],
            'acento' => [
                'ayuda' => 'Tercer tramo de la franja y el filete de los avisos técnicos.',
                'texto' => 'claro',
            ],
        ],
        'fijos' => [
            [
                'etiqueta' => 'Filete',
                'color' => '#C7D5E0',
                'porque' => 'La profundidad de este estilo son líneas de 1 px, no sombras: '
                    .'es lo que recorta cada tarjeta contra el fondo.',
            ],
            [
                'etiqueta' => 'Papel',
                'color' => '#F7F9FC',
                'porque' => 'El fondo teñido con las tarjetas blancas encima es el estilo. '
                    .'Con fondo blanco las tarjetas desaparecerían y sería otro diseño.',
            ],
        ],
    ],
];
