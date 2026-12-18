{{--
    «Establece tu contraseña» (fase 6.7.1.1): cambio obligatorio de una
    contraseña provisional. Fase 6.7.5: se integra en la familia de acceso
    (layout, marca, tema, campos y panel editorial) sin cambiar su lógica.

    Sin Livewire (livewire=false): mientras la contraseña sea provisional,
    CambioDeContrasenaObligatorio rechaza sus peticiones. Sin «Volver al
    inicio» ni otra navegación: la única salida es cambiarla o cerrar sesión.
--}}
<x-guest-layout titulo="Establece tu contraseña" :livewire="false">
    <x-authentication-card titulo="Establece tu contraseña" icono="ri-shield-keyhole-line" :volver="false"
        descripcion="Entraste con una contraseña provisional. Antes de continuar, elige una contraseña definitiva que solo tú conozcas.">

        @if (auth()->user()->password_provisional_vence)
            <x-acceso.aviso tipo="info" icono="ri-time-line" class="mb-5">
                La contraseña provisional vence el {{ auth()->user()->password_provisional_vence->format('d/m/Y \a \l\a\s H:i') }}.
            </x-acceso.aviso>
        @endif

        @if ($errors->any())
            <x-acceso.aviso tipo="error" class="mb-5" id="errores-establecer">Revisa los campos marcados.</x-acceso.aviso>
        @endif

        <form method="POST" action="{{ route('password.provisional.actualizar') }}" class="space-y-5" novalidate>
            @csrf
            @method('PUT')

            <x-acceso.campo nombre="current_password" etiqueta="Contraseña actual" icono="ri-lock-line" contrasena
                ayuda="La provisional que te dieron." autocomplete="current-password" :autofocus="! $errors->any()" />

            <x-acceso.campo nombre="password" etiqueta="Nueva contraseña" icono="ri-lock-line" contrasena
                ayuda="Mínimo 8 caracteres, distinta de la provisional." autocomplete="new-password" />

            <x-acceso.campo nombre="password_confirmation" etiqueta="Confirma la nueva contraseña" icono="ri-lock-line"
                contrasena autocomplete="new-password" />

            <button type="submit" class="ui-btn ui-btn-primario h-11 w-full">
                <i class="ri-check-line" aria-hidden="true"></i>
                Actualizar contraseña
            </button>
        </form>

        <p class="mt-5 text-ui-body-sm text-ui-on-surface-muted">
            Al actualizarla se cerrarán tus sesiones abiertas y volverás a iniciar sesión.
        </p>

        <form method="POST" action="{{ route('logout') }}" class="mt-4 border-t border-ui-border pt-4">
            @csrf
            <p class="text-ui-body-sm text-ui-on-surface-muted">
                ¿No eres {{ auth()->user()->name }}?
                <button type="submit" class="ui-enlace ml-1">Cerrar sesión</button>
            </p>
        </form>
    </x-authentication-card>
</x-guest-layout>
