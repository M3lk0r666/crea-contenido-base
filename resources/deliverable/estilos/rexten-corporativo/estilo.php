<?php

/*
|--------------------------------------------------------------------------
| Rexten corporativo
|--------------------------------------------------------------------------
| Documentación de ingeniería: predominio del blanco, filetes de 1 px y
| jerarquía tipográfica nítida. Sin tarjetas envolviendo cada párrafo, sin
| degradados y sin sombras difusas —solo las imprescindibles en lo que
| flota, como los resultados del buscador.
|
| Usa el armazón compartido (estilos/base): mismos ids y mismo JavaScript
| que los demás estilos. Todo el cambio está en las hojas.
|
| La identidad del original es el azul eléctrico, y su regla es que casi no
| se vea: solo el filete vertical del elemento activo y el foco del teclado.
| Nunca una superficie grande. Si eso se rompe, deja de ser Rexten.
*/

return [
    'nombre' => 'Rexten corporativo',

    'descripcion' => 'Blanco, filetes finos y tipografía nítida. Se lee como un manual '
        .'de ingeniería en telecomunicaciones.',

    'para' => 'Procedimientos técnicos y documentación de infraestructura.',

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
     * Los tres azules de la paleta no son intercambiables: el primario es
     * jerarquía —títulos y navegación activa—, el de acción son los enlaces,
     * y el secundario es lo seleccionado. El eléctrico va aparte porque no
     * es un color de superficie sino una marca de posición.
     */
    'tema' => [
        'paleta' => ['primario' => '#003D9B', 'secundario' => '#285AB9', 'acento' => '#0052CC'],

        // Trae «Inter» y «Source Code Pro» incrustadas.
        'tipografia' => false,

        'ranuras' => [
            'primario' => [
                'ayuda' => 'Títulos, encabezados de sección, el texto del menú activo y el primer tramo de la franja.',
                'texto' => 'claro',
            ],
            'secundario' => [
                'ayuda' => 'Segundo tramo de la franja y el filete de las notas informativas.',
                'texto' => 'claro',
            ],
            'acento' => [
                'ayuda' => 'Enlaces, referencias cruzadas, el botón de «siguiente» y el tercer tramo de la franja.',
                'texto' => 'claro',
            ],
        ],
        'extra' => [
            'electrico' => [
                'etiqueta' => 'Eléctrico',
                'ayuda' => 'Solo el filete vertical del elemento activo del menú y el foco del teclado. '
                    .'En superficies grandes rompe el estilo.',
                'omision' => '#1000F5',
                'texto' => 'claro',
            ],
        ],
        'fijos' => [
            [
                'etiqueta' => 'Filete',
                'color' => '#C3C6D6',
                'porque' => 'La profundidad de este estilo son líneas de 1 px, no sombras. '
                    .'Es lo que separa una superficie de otra.',
            ],
            [
                'etiqueta' => 'Papel',
                'color' => '#FFFFFF',
                'porque' => 'El blanco es el estilo: el original no tiene fondo tintado.',
            ],
        ],
    ],
];
