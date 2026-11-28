{{--
    Un campo de formulario: etiqueta, control, ayuda y error.

    El control va en el slot. Para un input sencillo basta con pasar
    «modelo» y, si se quiere, «icono» (Remix) y «prefijo» (texto fijo a la
    izquierda, como el inicio de una dirección).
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
    $borde = $conError
        ? 'border-red-500 focus:border-red-500 focus:ring-red-500/15'
        : 'border-slate-200 focus:border-indigo-600 focus:ring-indigo-600/15 dark:border-slate-700';
@endphp

<div {{ $attributes->only('class') }}>
    <label for="{{ $id }}" class="mb-1.5 block text-[13px] font-medium text-slate-900 dark:text-slate-200">
        {{ $etiqueta }}
        @if ($requerido)
            <span class="text-red-500" aria-hidden="true">*</span>
        @endif
    </label>

    @if ($slot->isNotEmpty())
        {{ $slot }}
    @else
        <div class="flex">
            @if ($prefijo)
                <span class="flex h-11 flex-none items-center rounded-l-lg border border-r-0 border-slate-200 bg-slate-50 px-3 text-[13px] text-slate-500 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-400">{{ $prefijo }}</span>
            @endif
            <div class="relative w-full">
                @if ($icono)
                    <i class="{{ $icono }} pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400"></i>
                @endif
                <input id="{{ $id }}" type="{{ $tipo }}" wire:model="{{ $modelo }}"
                    @if ($conError) aria-invalid="true" aria-describedby="{{ $id }}-error" @endif
                    {{ $attributes->except(['class', 'wire:model']) }}
                    class="h-11 w-full border bg-white text-sm text-slate-900 placeholder:text-slate-400 transition-shadow focus:ring-[3px] dark:bg-slate-900 dark:text-slate-100 {{ $borde }} {{ $prefijo ? 'rounded-r-lg' : 'rounded-lg' }} {{ $icono ? 'pl-10 pr-3.5' : 'px-3.5' }}">
            </div>
        </div>
    @endif

    @if ($conError)
        <p id="{{ $id }}-error" class="mt-1.5 text-xs text-red-600 dark:text-red-400">{{ $errors->first($modelo) }}</p>
    @elseif ($ayuda)
        <p class="mt-1.5 text-xs text-slate-500 dark:text-slate-400">{{ $ayuda }}</p>
    @endif
</div>
