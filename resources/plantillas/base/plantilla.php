<?php

/*
|--------------------------------------------------------------------------
| Contenido de arranque de un proyecto nuevo
|--------------------------------------------------------------------------
| Lo que se siembra al crear un proyecto con «Empezar con contenido de
| ejemplo» marcado. No es documentación del sistema: es un documento chico
| pero completo, para duplicar, editar y borrar.
|
| **Está hecho para ejercitar todo lo que el sistema ofrece.** Entre las seis
| páginas aparecen las ocho clases de nota, variables, etiquetas de búsqueda,
| enlaces entre páginas, enlaces externos, tablas, listas, pasos numerados con
| sub-pasos, una captura de verdad, un icono dentro del texto, categorías,
| tareas frecuentes, una sección en preparación y una página en borrador. Ese
| es el punto: que quien abre un proyecto nuevo vea de qué es capaz la
| herramienta en lugar de una pantalla vacía.
|
| **Esto se puede editar sin tocar código.** Los textos viven en «paginas/» y
| las imágenes en «imagenes/», igual que los estilos y la guía de escritura.
| Si al usarlo descubres que falta algo o que sobra una página, cámbialo aquí
| y el siguiente proyecto nace con tu versión.
|
| Reglas de este archivo:
|
| - El «slug» de una sección y el de una página forman el enlace interno
|   «#seccion/pagina». Si renombras un slug, revisa los enlaces de los .md.
| - «archivo» es el nombre dentro de «paginas/». Si falta, la página se crea
|   vacía en vez de romper el alta del proyecto.
| - «variables» son sugerencias: solo se escriben las que la persona no haya
|   capturado ya en el formulario. Lo que alguien escribió gana siempre.
*/

return [
    'nombre' => 'Arranque básico',

    'descripcion' => 'Tres secciones y seis páginas de ejemplo que usan todo lo que entiende '
        .'el editor. Pensado para duplicar y adaptar, no para conservar.',

    /*
     * Se escriben solo si el proyecto no las trae ya. Los valores son
     * evidentemente de relleno a propósito: quien los vea en la vista previa
     * sabe que hay que cambiarlos.
     */
    'variables' => [
        'cliente' => 'Nombre del cliente',
        'sede' => 'Centro',
        'responsable' => 'Nombre del responsable',
        'soporte' => 'soporte@ejemplo.com',
    ],

    /*
     * Las imágenes que la plantilla trae consigo. La ruta de la izquierda es
     * la que se escribe en el Markdown; el archivo vive en «imagenes/».
     *
     * Traerlas de verdad, en vez de referenciar archivos que no existen, es
     * deliberado: así el proyecto nuevo no nace con avisos de imagen rota, y
     * la tarjeta de captura —que es la pieza más vistosa del sistema— se ve
     * funcionando desde el primer momento.
     */
    'imagenes' => [
        'imagenes/captura-de-ejemplo.png' => 'captura-de-ejemplo.png',
        'imagenes/iconos/boton-ejemplo.png' => 'iconos/boton-ejemplo.png',
    ],

    'secciones' => [
        [
            'nombre' => 'Primeros pasos',
            'slug' => 'primeros-pasos',
            'descripcion' => 'Lo que conviene saber antes de usar el documento.',
            'buscador' => 'Busca un dato o un requisito…',
            'estado' => 'activa',
            'paginas' => [
                [
                    'titulo' => 'Bienvenida',
                    'slug' => 'bienvenida',
                    'resumen' => 'Para quién es esta guía y qué se encuentra en ella.',
                    'etiquetas' => 'inicio, portada, bienvenida',
                    'estado' => 'publicada',
                    'archivo' => 'bienvenida.md',
                ],
                [
                    'titulo' => 'Datos de la sede',
                    'slug' => 'datos-de-la-sede',
                    'resumen' => 'Responsable, soporte, horario y rango de extensiones.',
                    'etiquetas' => 'sede, datos, extensiones, contacto',
                    'estado' => 'publicada',
                    'archivo' => 'datos-de-la-sede.md',
                ],
            ],
        ],

        [
            'nombre' => 'Procedimientos',
            'slug' => 'procedimientos',
            'descripcion' => 'Una página por tarea, con sus capturas y sus pasos.',
            'buscador' => 'Busca una tarea: dar de alta, transferir…',
            'estado' => 'activa',

            // Las categorías agrupan las páginas dentro del menú de la sección.
            'categorias' => ['Tareas diarias', 'Configuración'],

            'paginas' => [
                [
                    'titulo' => 'Dar de alta un usuario',
                    'slug' => 'alta-de-usuario',
                    'resumen' => 'El molde de cualquier procedimiento: requisitos, pasos y comprobación.',
                    'etiquetas' => 'alta, usuario, cuenta, invitación',
                    'categoria' => 'Tareas diarias',
                    'ruta' => 'Administración → Usuarios → Nuevo',
                    'estado' => 'publicada',
                    // Las frecuentes salen destacadas en la portada de la sección.
                    'frecuente' => true,
                    'archivo' => 'alta-de-usuario.md',
                ],
                [
                    // El punto medio parte el título: en el menú se lee solo
                    // «Transferir una llamada», pero el buscador encuentra «Centro».
                    'titulo' => 'Sede Centro · Transferir una llamada',
                    'slug' => 'transferir-llamada',
                    'resumen' => 'Transferencia directa y con aviso.',
                    'etiquetas' => 'transferir, llamada, centro',
                    'categoria' => 'Tareas diarias',
                    'estado' => 'publicada',
                    'frecuente' => true,
                    'archivo' => 'transferir-llamada.md',
                ],
                [
                    'titulo' => 'Configurar el equipo',
                    'slug' => 'configurar-el-equipo',
                    'resumen' => 'Puesta a punto del equipo recién asignado.',
                    'etiquetas' => 'equipo, configuración, alta',
                    'categoria' => 'Configuración',
                    // En borrador a propósito: enseña que se puede escribir a
                    // medias sin que salga en el documento del cliente.
                    'estado' => 'borrador',
                    'archivo' => 'configurar-el-equipo.md',
                ],
            ],
        ],

        [
            'nombre' => 'Referencia',
            'slug' => 'referencia',
            'descripcion' => 'Consulta rápida: tablas, códigos y atajos.',
            'buscador' => 'Busca un código o un atajo…',
            // En preparación: se ve en el panel y se marca como tal en el menú.
            'estado' => 'preparacion',
            'paginas' => [
                [
                    'titulo' => 'Atajos y códigos',
                    'slug' => 'atajos-y-codigos',
                    'resumen' => 'Códigos del conmutador y atajos del portal.',
                    'etiquetas' => 'atajos, códigos, referencia',
                    'estado' => 'publicada',
                    'archivo' => 'atajos-y-codigos.md',
                ],
            ],
        ],
    ],
];
