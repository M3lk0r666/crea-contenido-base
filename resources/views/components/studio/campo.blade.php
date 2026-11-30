{{--
    Un campo de formulario: etiqueta, control, ayuda y error.

    El control va en el slot. Para un input sencillo basta con pasar
    «modelo» y, si se quiere, «icono» (Remix) y «prefijo» (texto fijo a la
    izquierda, como el inicio de una dirección).

    Editorial Sand (fase 6.3.1): el input predeterminado usa .ui-control y la
    etiqueta, la ayuda y el error usan .ui-label / .ui-ayuda / .ui-error
    (resources/css/app.css). Un control propio en el slot puede usar las
    mismas clases: .ui-control para input/select/textarea y .ui-check para
    casillas y radios. El error se marca con aria-invalid="true".
--}}
@props([
    'etiqueta',
    'modelo' => null,
    'requerido' => false,
    'ayuda' => null,
    'icono' => null,
    'prefijo' => null,
    'tipo' => 'text',
    'id' => null,
])

@php
    $id ??= 'campo-'.str_replace('.', '-', (string) $modelo).'-'.uniqid();
    $conError = $modelo && $errors->has($modelo);
@endphp

<div {{ $attributes->only('class') }}>
    <label for="{{ $id }}" class="ui-label mb-1.5">
        {{ $etiqueta }}
        @if ($requerido)
            <span class="ui-label-requerido" aria-hidden="true">*</span>
        @endif
    </label>

    @if ($slot->isNotEmpty())
        {{ $slot }}
    @else
        <div class="flex">
            @if ($prefijo)
                <span class="flex min-h-ui-control flex-none items-center rounded-l-ui-sm border border-r-0 border-ui-border-strong bg-ui-surface-secondary px-3 text-ui-body-sm text-ui-on-surface-muted">{{ $prefijo }}</span>
            @endif
            <div class="relative w-full">
                @if ($icono)
                    <i class="{{ $icono }} pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-base text-ui-on-surface-muted" aria-hidden="true"></i>
                @endif
                <input id="{{ $id }}" type="{{ $tipo }}" wire:model="{{ $modelo }}"
                    @if ($conError) aria-invalid="true" aria-describedby="{{ $id }}-error" @endif
                    {{ $attributes->except(['class', 'wire:model']) }}
                    class="ui-control {{ $prefijo ? 'ui-control-con-prefijo' : '' }} {{ $icono ? 'ui-control-con-icono' : '' }}">
            </div>
        </div>
    @endif

    @if ($conError)
        <p id="{{ $id }}-error" class="ui-error mt-1.5">{{ $errors->first($modelo) }}</p>
    @elseif ($ayuda)
        <p class="ui-ayuda mt-1.5">{{ $ayuda }}</p>
    @endif
</div>
