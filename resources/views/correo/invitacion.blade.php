{{-- Alta de una persona: no lleva contraseña, lleva un enlace para que elija la suya. --}}
<x-correo.base titulo="Tu acceso al sistema de documentación"
    nota="Si el enlace ya caducó, entra a la pantalla de acceso y usa «olvidé mi contraseña» con este mismo correo. Llegarás al mismo sitio.">

    <x-correo.parrafo>Hola, {{ $nombre }}.</x-correo.parrafo>

    <x-correo.parrafo>
        Se te dio de alta en el sistema de documentación de {{ $empresa }}, donde se escriben y se
        construyen los manuales y las guías que se entregan a los clientes.
    </x-correo.parrafo>

    <x-correo.parrafo>Para entrar, lo primero es elegir tu contraseña:</x-correo.parrafo>

    <x-correo.boton :url="$enlace">Elegir mi contraseña</x-correo.boton>

    <x-correo.aviso>
        El enlace sirve durante <strong>{{ $vigencia }}</strong> y se puede usar una sola vez.
        Nadie más puede entrar con tu correo mientras no lo abras.
    </x-correo.aviso>

</x-correo.base>
