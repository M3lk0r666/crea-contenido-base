<?php

/*
|--------------------------------------------------------------------------
| Netjer corporativo
|--------------------------------------------------------------------------
| El estilo con el que nació el sistema. Es la referencia: cualquier estilo
| nuevo debe cumplir el mismo contrato de datos (ver CONTRATO-DISENOS.md).
*/

return [
    'nombre' => 'Netjer corporativo',

    'descripcion' => 'Menú lateral con secciones, buscador que cruza todo el documento '
        .'y tarjetas de captura con sus pasos al lado.',

    'para' => 'Manuales y guías de operación.',

    // Se incrustan en este orden, después del contenido.css compartido y
    // antes de las variables del tema, para que el tema siempre gane.
    'estilos' => ['interfaz.css'],

    'script' => 'documento.js',

    'vista' => 'documento',

    // ¿Sabe mostrar varios documentos en un mismo archivo (paquete del cliente)?
    'paquete' => true,

    // Versión del contrato de datos que consume. Si el armador cambia la
    // forma del JSON, aquí se nota cuál estilo se quedó atrás.
    'contrato' => 1,

    /*
     * Qué hace este estilo con el tema.
     *
     * Es el único que usa las tres ranuras a fondo, y por eso durante mucho
     * tiempo el formulario de temas se escribió pensando solo en él.
     */
    'tema' => [
        // Los colores de la casa. El CSS repite esto en su :root, y una
        // prueba compara las dos fuentes para que no se separen.
        'paleta' => ['primario' => '#FF7F00', 'secundario' => '#FB983C', 'acento' => '#A31F36'],

        'tipografia' => 'sistema',

        'ranuras' => [
            'primario' => [
                'ayuda' => 'Menú activo, pasos numerados, botones y la franja de la barra.',
                'texto' => 'claro',
            ],
            'secundario' => [
                'ayuda' => 'Etiquetas de sección, la ruta del portal y el filete de las notas.',
                'texto' => 'claro',
            ],
            'acento' => [
                'ayuda' => 'Enlaces del contenido, categorías y la insignia del cliente.',
                'texto' => 'claro',
            ],
        ],
    ],
];
