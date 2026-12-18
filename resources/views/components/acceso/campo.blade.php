{{--
    Campo de las pantallas de acceso (fase 6.7.5), con los patrones de
    Editorial Sand (ui-label, ui-control, ui-error, ui-ayuda).

    El «name» es el que espera Fortify y no se cambia. El error sale del
    mismo nombre en $errors y queda asociado con aria-describedby y
    aria-invalid. Con «contrasena» se añade el botón para mostrarla u
    ocultarla: solo cambia el type del campo en el navegador (empieza
    oculta, no envía el formulario, no toca el valor ni lo guarda en ningún
    lado). Los demás atributos (autocomplete, autofocus, inputmode,
    required…) pasan tal cual al <input>.

        <x-acceso.campo nombre="email" tipo="email" etiqueta="Correo electrónico"
            icono="ri-mail-line" :valor="old('email')" autocomplete="username" required autofocus />
--}}
@props([
    'nombre',
    'etiqueta',
    'tipo' => 'text',
    'id' => null,
    'valor' => null,
    'icono' => null,
    'ayuda' => null,
    'contrasena' => false,
    'requerido' => true,
    'oculto' => false,
])

@php
    $id = $id ?? 'campo-'.str_replace('_', '-', $nombre);
    $mensaje = $errors->first($nombre);
    $describe = $mensaje ? $id.'-error' : ($ayuda ? $id.'-ayuda' : null);
    $clases = 'ui-control h-11 w-full'.($icono ? ' ui-control-con-icono' : '').($contrasena ? ' pr-11' : '');
@endphp

<div {{ $oculto ? 'hidden' : '' }} data-campo="{{ $nombre }}">
    <label for="{{ $id }}" class="ui-label mb-1.5">
        {{ $etiqueta }}
        @if ($requerido)
            <span class="ui-label-requerido" aria-hidden="true">*</span>
        @endif
    </label>
    <div class="relative">
        @if ($icono)
            <i class="{{ $icono }} pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-base text-ui-on-surface-muted" aria-hidden="true"></i>
        @endif
        <input id="{{ $id }}" name="{{ $nombre }}" type="{{ $contrasena ? 'password' : $tipo }}"
            @if (! is_null($valor) && ! $contrasena) value="{{ $valor }}" @endif
            @if ($requerido) required @endif
            @if ($mensaje) aria-invalid="true" @endif
            @if ($describe) aria-describedby="{{ $describe }}" @endif
            {{ $attributes->merge(['class' => $clases]) }}>
        @if ($contrasena)
            <button type="button" data-ver-contrasena="{{ $id }}" aria-controls="{{ $id }}" aria-pressed="false"
                data-tip="Mostrar contraseña" class="ui-accion absolute right-1.5 top-1/2 -translate-y-1/2">
                <span class="sr-only">Mostrar contraseña</span>
                <i class="ri-eye-line" aria-hidden="true"></i>
            </button>
        @endif
    </div>
    @if ($mensaje)
        <p id="{{ $id }}-error" class="ui-error mt-1.5 flex items-start gap-1">
            <i class="ri-error-warning-line mt-px" aria-hidden="true"></i><span>{{ $mensaje }}</span>
        </p>
    @elseif ($ayuda)
        <p id="{{ $id }}-ayuda" class="ui-ayuda mt-1.5">{{ $ayuda }}</p>
    @endif
</div>

@if ($contrasena)
    @once
        <script>
            // Mostrar u ocultar una contraseña: solo cambia el type en el navegador.
            document.addEventListener('click', function (evento) {
                var boton = evento.target.closest('[data-ver-contrasena]');
                if (!boton) return;
                var campo = document.getElementById(boton.getAttribute('data-ver-contrasena'));
                if (!campo) return;
                var ver = campo.type === 'password';
                var texto = ver ? 'Ocultar contraseña' : 'Mostrar contraseña';
                campo.type = ver ? 'text' : 'password';
                boton.setAttribute('aria-pressed', ver ? 'true' : 'false');
                boton.setAttribute('data-tip', texto);
                boton.querySelector('.sr-only').textContent = texto;
                boton.querySelector('i').className = ver ? 'ri-eye-off-line' : 'ri-eye-line';
            });
        </script>
    @endonce
@endif
