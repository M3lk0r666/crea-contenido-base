<?php

/*
|--------------------------------------------------------------------------
| Knowledge Studio
|--------------------------------------------------------------------------
| Un libro digital: papel cálido, titulares en serifa, verde profundo para
| la navegación y terracota para los acentos. Esquinas suaves y mucho aire.
|
| Usa el armazón compartido (estilos/base): mismos ids y mismo JavaScript
| que los demás estilos. Todo el cambio está en las hojas.
|
| Lo que lo distingue de los otros dos sobrios es la división de voces: la
| serifa narra —capítulos y apartados— y la sans instruye —pasos, menú,
| etiquetas—. Si los titulares pasan a la sans, el estilo se cae.
|
| Ojo con una cosa que solo se ve midiendo el original: aquí los títulos
| van en TINTA, no en verde. El verde es de la navegación y de la marca.
| Pintarlos de verde lo convertiría en otro diseño.
*/

return [
    'nombre' => 'Knowledge Studio',

    'descripcion' => 'Papel cálido, titulares en serifa y verde profundo. Se lee como un '
        .'libro de texto bien hecho.',

    'para' => 'Manuales de aprendizaje, tutoriales y guías para usuario final.',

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
     * El original se apoya en dos: el verde que ancla la identidad y la
     * navegación, y el terracota de los acentos editoriales. El tercero es
     * el mismo terracota en una versión más oscura, la que el original
     * reserva para cuando el color tiene que leerse como texto.
     */
    'tema' => [
        'paleta' => ['primario' => '#285C4D', 'secundario' => '#C47D45', 'acento' => '#8C4F1B'],

        // Trae «Source Serif 4», «Open Sans» y «Source Code Pro».
        'tipografia' => false,

        'ranuras' => [
            'primario' => [
                'ayuda' => 'Menú activo, enlaces, botón principal y el primer tramo de la franja.',
                'texto' => 'claro',
            ],
            'secundario' => [
                'ayuda' => 'Acentos editoriales: etiquetas de categoría, la flecha de «siguiente» '
                    .'y el segundo tramo de la franja.',
                'texto' => 'oscuro',
            ],
            'acento' => [
                'ayuda' => 'El terracota cuando tiene que leerse como texto, y el tercer tramo '
                    .'de la franja.',
                'texto' => 'claro',
            ],
        ],
        'fijos' => [
            [
                'etiqueta' => 'Papel',
                'color' => '#F6F3EC',
                'porque' => 'El fondo cálido es la mitad del estilo: es lo que hace que una '
                    .'sesión larga de lectura canse menos. En blanco sería otro diseño.',
            ],
            [
                'etiqueta' => 'Tinta de los títulos',
                'color' => '#262C29',
                'porque' => 'Los titulares van en tinta, no en el color de marca. Es lo que '
                    .'los hace leerse como un libro y no como una interfaz.',
            ],
        ],
    ],
];
