{{--
    Confirmar la contraseña antes de una operación protegida (Fortify,
    middleware password.confirm). Fase 6.7.5: solo presentación; la
    confirmación sigue siendo del servidor, no un diálogo visual.
--}}
<x-guest-layout titulo="Confirmar contraseña">
    <x-authentication-card titulo="Confirma tu contraseña" icono="ri-shield-keyhole-line"
        descripcion="Es una zona protegida del portal. Escribe tu contraseña para continuar.">

        <x-acceso.errores class="mb-5" />

        <form method="POST" action="{{ route('password.confirm') }}" class="space-y-5">
            @csrf

            <x-acceso.campo nombre="password" etiqueta="Contraseña" icono="ri-lock-line" contrasena
                autocomplete="current-password" :autofocus="! $errors->any()" />

            <button type="submit" class="ui-btn ui-btn-primario h-11 w-full">
                <i class="ri-check-line" aria-hidden="true"></i>
                Confirmar
            </button>
        </form>
    </x-authentication-card>
</x-guest-layout>
