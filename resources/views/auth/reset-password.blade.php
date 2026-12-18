{{--
    Elegir una contraseña nueva desde el enlace del correo (Fortify).
    Fase 6.7.5: solo presentación. El token viaja en el campo oculto que
    exige Fortify y no se muestra ni se guarda en otro lado.
    Fase 6.7.5.1 (T-60b): al pasar el límite por IP (429) se vuelve a esta
    pantalla con un aviso; el token sigue en el campo oculto.
--}}
<x-guest-layout titulo="Restablecer contraseña">
    <x-authentication-card titulo="Restablecer contraseña" icono="ri-lock-password-line"
        descripcion="Elige una contraseña nueva para tu cuenta. Al guardarla podrás iniciar sesión con ella.">

        @if ($limiteAlcanzado ?? false)
            <x-acceso.aviso tipo="error" icono="ri-time-line" class="mb-5" data-limite>
                <p>{{ \App\Support\RecuperacionDeContrasena::MENSAJE_LIMITE }}</p>
            </x-acceso.aviso>
        @endif

        <x-acceso.errores class="mb-5" />

        <form method="POST" action="{{ route('password.update') }}" class="space-y-5">
            @csrf

            <input type="hidden" name="token" value="{{ $request->route('token') ?? $request->input('token') }}">

            <x-acceso.campo nombre="email" tipo="email" etiqueta="Correo electrónico" icono="ri-mail-line"
                :valor="old('email', $request->email)" autocomplete="username" />

            <x-acceso.campo nombre="password" etiqueta="Contraseña nueva" icono="ri-lock-line" contrasena
                autocomplete="new-password" ayuda="Mínimo 8 caracteres." :autofocus="! $errors->any() && ! ($limiteAlcanzado ?? false)" />

            <x-acceso.campo nombre="password_confirmation" etiqueta="Confirma la contraseña nueva" icono="ri-lock-line"
                contrasena autocomplete="new-password" />

            <button type="submit" class="ui-btn ui-btn-primario h-11 w-full">
                <i class="ri-check-line" aria-hidden="true"></i>
                Restablecer contraseña
            </button>
        </form>

        <p class="mt-6 text-ui-body-sm text-ui-on-surface-muted">
            <a href="{{ route('login') }}" class="ui-enlace">Volver a iniciar sesión</a>
        </p>
    </x-authentication-card>
</x-guest-layout>
