<?php

/*
|--------------------------------------------------------------------------
| OpenDocs
|--------------------------------------------------------------------------
| Documentación de proyecto libre, al modo de Apache Guacamole: blanco en
| las tres columnas, divisores de 1 px, nada de tarjetas alrededor de los
| párrafos y azul técnico solo en los enlaces y en lo que está activo.
|
| Usa el armazón compartido (estilos/base): mismos ids y mismo JavaScript
| que los demás estilos. Todo el cambio está en las hojas.
|
| Su firma son los avisos: encabezado tintado con el icono y la palabra, y
| el cuerpo en blanco debajo. Para armarlos se saca la etiqueta del
| párrafo con «data-etiqueta», que es justo para lo que el renderizador la
| pone. Si eso se rompe, el aviso sale con la palabra repetida.
|
| Se parece a Rexten en que los dos son blancos y sobrios, pero Rexten es
| corporativo —azul marino, todo medido— y este es de manual de software:
| más suelto, con el texto algo más grande y los avisos de Guacamole.
*/

return [
    'nombre' => 'OpenDocs',

    'descripcion' => 'Blanco uniforme, divisores finos y avisos con encabezado tintado. '
        .'Se lee como la documentación de un proyecto libre.',

    'para' => 'Manuales de software, guías de referencia y procedimientos paso a paso.',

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
     * El original se apoya en uno solo: el azul técnico. El «secundario»
     * no es un color de marca sino la tinta —el azul pizarra del texto y
     * de los títulos—, y por eso casi no se ve como color. El tercero es
     * un azul más hondo, para lo que tiene que distinguirse de un enlace.
     */
    'tema' => [
        'paleta' => ['primario' => '#2563EB', 'secundario' => '#243244', 'acento' => '#002A78'],

        // Trae «Schibsted Grotesk», «Lato» y «Source Code Pro».
        'tipografia' => false,

        'ranuras' => [
            'primario' => [
                'ayuda' => 'Enlaces, el filete de la página activa, el botón principal y el '
                    .'primer tramo de la franja.',
                'texto' => 'claro',
            ],
            'secundario' => [
                'ayuda' => 'La tinta: títulos y texto. Es el color del que está escrito el '
                    .'documento, no un adorno.',
                'texto' => 'claro',
            ],
            'acento' => [
                'ayuda' => 'Encabezado de los avisos informativos y el tercer tramo de la franja.',
                'texto' => 'claro',
            ],
        ],
        'fijos' => [
            [
                'etiqueta' => 'Papel',
                'color' => '#FFFFFF',
                'porque' => 'Blanco en las tres columnas, sin excepción. En cuanto una se tiñe '
                    .'deja de ser este estilo y se parece a los otros.',
            ],
            [
                'etiqueta' => 'Divisor',
                'color' => '#DCE1E6',
                'porque' => 'Sin sombras ni tarjetas, la única separación entre zonas es este '
                    .'filete de 1 px.',
            ],
        ],
    ],
];
