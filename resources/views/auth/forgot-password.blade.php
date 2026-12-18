{{--
    Solicitar el enlace de restablecimiento. Fase 6.7.5: presentación.
    Fase 6.7.5.1 (T-60): la respuesta a una solicitud válida es siempre la
    misma, en un aviso informativo que no afirma que el correo salió; el
    límite de solicitudes (429) se avisa aquí mismo.
--}}
<x-guest-layout titulo="Recuperar contraseña">
    <x-authentication-card titulo="Recuperar contraseña" icono="ri-key-2-line"
        descripcion="Escribe el correo de tu cuenta y te enviaremos un enlace para elegir una contraseña nueva.">

        @if ($limiteAlcanzado ?? false)
            <x-acceso.aviso tipo="error" icono="ri-time-line" class="mb-5" data-limite>
                <p>{{ \App\Support\RecuperacionDeContrasena::MENSAJE_LIMITE }}</p>
            </x-acceso.aviso>
        @endif

        @unless ($limiteAlcanzado ?? false)
            @session('status')
                <x-acceso.aviso tipo="info" class="mb-5" data-respuesta-neutra>
                    <p>{{ $value }}</p>
                    <p class="mt-1">Revisa también tu carpeta de correo no deseado. El enlace caduca y solo sirve una vez.</p>
                </x-acceso.aviso>
            @endsession
        @endunless

        <x-acceso.errores class="mb-5" />

        <form method="POST" action="{{ route('password.email') }}" class="space-y-5">
            @csrf

            <x-acceso.campo nombre="email" tipo="email" etiqueta="Correo electrónico" icono="ri-mail-line"
                :valor="old('email')" autocomplete="username" placeholder="nombre@empresa.com"
                :autofocus="! $errors->any() && ! ($limiteAlcanzado ?? false)" />

            <button type="submit" class="ui-btn ui-btn-primario h-11 w-full">
                <i class="ri-mail-send-line" aria-hidden="true"></i>
                Enviar enlace de recuperación
            </button>
        </form>

        <p class="mt-6 text-ui-body-sm text-ui-on-surface-muted">
            ¿La recordaste?
            <a href="{{ route('login') }}" class="ui-enlace">Volver a iniciar sesión</a>
        </p>
    </x-authentication-card>
</x-guest-layout>
