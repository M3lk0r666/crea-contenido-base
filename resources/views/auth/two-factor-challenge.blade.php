{{--
    Verificación en dos pasos al iniciar sesión (Fortify). Fase 6.7.5: solo
    presentación. Los dos campos («code» y «recovery_code») son los de
    Fortify; el cambio entre uno y otro solo muestra u oculta, en el
    navegador, como hacía la vista de Jetstream. Sin Alpine.
--}}
@php
    $modoRecuperacion = $errors->has('recovery_code');
@endphp
<x-guest-layout titulo="Verificación en dos pasos">
    <x-authentication-card titulo="Verificación en dos pasos" icono="ri-shield-check-line">

        <div data-dos-pasos data-recuperacion="{{ $modoRecuperacion ? 'si' : 'no' }}">
            <p class="-mt-3 mb-6 text-ui-body-md text-ui-on-surface-muted" data-modo="codigo" @if ($modoRecuperacion) hidden @endif>
                Escribe el código de 6 dígitos que muestra tu aplicación de autenticación.
            </p>
            <p class="-mt-3 mb-6 text-ui-body-md text-ui-on-surface-muted" data-modo="recuperacion" @if (! $modoRecuperacion) hidden @endif>
                Escribe uno de tus códigos de recuperación. Cada código sirve una sola vez.
            </p>

            <x-acceso.errores class="mb-5" />

            <form method="POST" action="{{ route('two-factor.login') }}" class="space-y-5">
                @csrf

                <x-acceso.campo nombre="code" etiqueta="Código de la aplicación" icono="ri-smartphone-line"
                    :requerido="false" :oculto="$modoRecuperacion" inputmode="numeric" autocomplete="one-time-code"
                    :autofocus="! $modoRecuperacion" data-modo-campo="codigo" />

                <x-acceso.campo nombre="recovery_code" etiqueta="Código de recuperación" icono="ri-key-line"
                    :requerido="false" :oculto="! $modoRecuperacion" autocomplete="one-time-code"
                    :autofocus="$modoRecuperacion" data-modo-campo="recuperacion" />

                <button type="submit" class="ui-btn ui-btn-primario h-11 w-full">
                    <i class="ri-login-box-line" aria-hidden="true"></i>
                    Verificar e iniciar sesión
                </button>
            </form>

            <p class="mt-6 text-ui-body-sm text-ui-on-surface-muted">
                <button type="button" class="ui-enlace" data-cambiar-modo="recuperacion" @if ($modoRecuperacion) hidden @endif>
                    ¿No tienes tu aplicación? Usa un código de recuperación
                </button>
                <button type="button" class="ui-enlace" data-cambiar-modo="codigo" @if (! $modoRecuperacion) hidden @endif>
                    Usar el código de la aplicación
                </button>
            </p>
        </div>
    </x-authentication-card>

    <script>
        (function () {
            var caja = document.querySelector('[data-dos-pasos]');
            caja.querySelectorAll('[data-cambiar-modo]').forEach(function (boton) {
                boton.addEventListener('click', function () {
                    var modo = boton.getAttribute('data-cambiar-modo');
                    caja.querySelectorAll('[data-modo]').forEach(function (p) { p.hidden = p.getAttribute('data-modo') !== modo; });
                    caja.querySelectorAll('[data-modo-campo]').forEach(function (campo) {
                        campo.closest('[data-campo]').hidden = campo.getAttribute('data-modo-campo') !== modo;
                    });
                    caja.querySelectorAll('[data-cambiar-modo]').forEach(function (b) { b.hidden = b.getAttribute('data-cambiar-modo') === modo; });
                    caja.querySelector('[data-modo-campo="' + modo + '"]').focus();
                });
            });
        })();
    </script>
</x-guest-layout>
