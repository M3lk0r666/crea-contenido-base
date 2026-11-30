{{--
    El botón «Probar» de Configuración. Lleva la tabla con lo que se usó
    para enviarlo: cuando llegan dos pruebas seguidas, eso es justo lo que
    hace falta para saber cuál es cuál.
--}}
<x-correo.base titulo="Prueba de correo saliente"
    nota="Este mensaje se manda desde Configuración → Correo (SMTP) y no se guarda en ningún lado.">

    <x-correo.parrafo>Funciona.</x-correo.parrafo>

    <x-correo.parrafo>
        Este mensaje salió del sistema de documentación de {{ $empresa }} para comprobar que el
        correo está bien configurado.
    </x-correo.parrafo>

    <x-correo.titulo>Configuración usada</x-correo.titulo>

    <x-correo.tabla :cabeceras="['Dato', 'Valor']" :filas="$datos" :mono="[1]" />

    <x-correo.aviso>
        Como estás leyendo esto, las invitaciones de alta y los enlaces para restablecer
        contraseñas ya pueden salir por este mismo buzón.
    </x-correo.aviso>

</x-correo.base>
