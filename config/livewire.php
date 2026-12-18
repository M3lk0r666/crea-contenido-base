<?php

/*
 * Solo lo que cambia respecto a lo que trae Livewire (fase 6.6.6.1, T-34).
 *
 * Livewire guarda cada archivo subido en un temporal *antes* de que el
 * componente lo valide. Sin esto usaba el disco por defecto, «public», es
 * decir una carpeta servida en /storage: un archivo rechazado (incluso un
 * .php) quedaba ahí, con su extensión, al alcance de una URL.
 *
 * Ahora el temporal va al disco privado «local» (storage/app/private), que
 * solo se sirve con URL firmada; la vista previa de un logo usa la ruta
 * firmada de Livewire. Cada componente sigue con sus propias reglas
 * (incluida App\Rules\ContenidoReal, que mira el contenido); estas son el
 * filtro previo: las extensiones y el tamaño que alguno de ellos admite.
 *
 * Como este bloque reemplaza entero el de Livewire, se repiten las vistas
 * previas permitidas (solo imágenes rasterizadas: sin SVG).
 */
return [

    'temporary_file_upload' => [
        'disk' => 'local',
        // Unión de las extensiones que aceptan Capturas (imágenes y PDF), los
        // logos y la foto de perfil (imágenes) e Importar desde Word (.docx).
        // El tamaño es el que ya regía (12 MB, el valor de Livewire): Importar
        // desde Word declara 60 MB pero en la práctica nunca pasó de 12.
        'rules' => ['required', 'file', 'max:12288', 'extensions:png,jpg,jpeg,gif,webp,pdf,docx'],
        'preview_mimes' => ['png', 'gif', 'jpg', 'jpeg', 'webp'],
    ],

];
