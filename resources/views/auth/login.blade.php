{{-- Iniciar sesión (Fortify). Fase 6.7.5: Editorial Sand; campos, ruta y CSRF sin cambios. Fase 8.0.3: aviso de bloqueo (T-69). --}}
<x-guest-layout titulo="Iniciar sesión">
    <x-authentication-card titulo="Iniciar sesión"
        descripcion="Entra con la cuenta que te asignó quien administra el portal.">

        {{-- Fase 8.0.3 (T-69): bloqueo por solicitudes o por fallos, el mismo aviso para los dos
             y para cualquier cuenta (exista o no). Mismo componente que en la recuperación. --}}
        @if ($bloqueado ?? false)
            <x-acceso.aviso tipo="error" icono="ri-time-line" class="mb-5" data-bloqueo>
                <p>{{ \App\Support\InicioDeSesion::MENSAJE_BLOQUEO }}</p>
            </x-acceso.aviso>
        @endif

        @session('status')
            <x-acceso.aviso tipo="exito" class="mb-5">{{ $value }}</x-acceso.aviso>
        @endsession

        <x-acceso.errores class="mb-5" />

        <form method="POST" action="{{ route('login') }}" class="space-y-5">
            @csrf

            <x-acceso.campo nombre="email" tipo="email" etiqueta="Correo electrónico" icono="ri-mail-line"
                :valor="old('email')" autocomplete="username" placeholder="nombre@empresa.com"
                :autofocus="! $errors->any() && ! ($bloqueado ?? false)" />

            <x-acceso.campo nombre="password" etiqueta="Contraseña" icono="ri-lock-line" contrasena
                autocomplete="current-password" />

            <div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-3">
                <label for="remember_me" class="flex cursor-pointer items-center gap-2.5 text-ui-body-sm text-ui-on-surface">
                    <input type="checkbox" id="remember_me" name="remember" class="ui-check">
                    Mantener la sesión iniciada
                </label>
                @if (Route::has('password.request'))
                    <a href="{{ route('password.request') }}" class="ui-enlace">¿Olvidaste tu contraseña?</a>
                @endif
            </div>

            <button type="submit" class="ui-btn ui-btn-primario h-11 w-full">
                <i class="ri-login-box-line" aria-hidden="true"></i>
                Iniciar sesión
            </button>
        </form>

        <p class="mt-6 text-ui-body-sm text-ui-on-surface-muted">
            ¿No tienes cuenta? Las cuentas las crea quien administra el portal.
        </p>
    </x-authentication-card>
</x-guest-layout>
