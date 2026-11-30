{{-- «Olvidé mi contraseña». Mismo mecanismo que la invitación, otro texto. --}}
<x-correo.base titulo="Restablecer tu contraseña"
    nota="Si no fuiste tú, puedes ignorar este correo: tu contraseña no cambia mientras nadie abra ese enlace.">

    <x-correo.parrafo>Hola, {{ $nombre }}.</x-correo.parrafo>

    <x-correo.parrafo>Alguien pidió restablecer la contraseña de esta cuenta.</x-correo.parrafo>

    <x-correo.boton :url="$enlace">Elegir una contraseña nueva</x-correo.boton>

    <x-correo.aviso>
        El enlace sirve durante <strong>{{ $vigencia }}</strong> y se puede usar una sola vez.
    </x-correo.aviso>

</x-correo.base>
