{{--
    Botón del portal.

    Botón de Editorial Sand (fase 6.3.3, DESIGN_SYSTEM §8.1). Sin «variante» es
    el primario (fase 7.0: antes era el botón índigo de Jetstream, que ya solo
    usaban vistas de funciones apagadas: registro, verificación de correo y API).

        variante   primario | secundario | terciario | destructivo
        compacto   altura chica (paginación, acciones de fila, modales chicos)
        icono      clase de Remix Icon, p. ej. "ri-add-line"
        etiqueta   texto del botón si no se usa el slot
        cargando   nombre del método de Livewire: mientras corre, el icono
                   cambia por un spinner (equivale al «spinner» de WireUI)
        href       si se pasa, se dibuja un enlace <a> con el mismo aspecto
    Sin texto y con icono queda cuadrado (solo icono): pásale aria-label.
    El type sigue siendo "submit" por omisión; fuera de un formulario pasa
    type="button". Los atributos wire:*, x-on:*, :disabled… pasan tal cual.
--}}
@props([
    'variante' => null,
    'compacto' => false,
    'icono' => null,
    'etiqueta' => null,
    'cargando' => null,
    'href' => null,
])

@php
    // Clases escritas completas: Tailwind no ve las que se arman con variables.
    $claseVariante = match ($variante) {
        'secundario' => 'ui-btn-secundario',
        'terciario' => 'ui-btn-terciario',
        'destructivo' => 'ui-btn-destructivo',
        default => 'ui-btn-primario',
    };
    $texto = $slot->isNotEmpty() ? $slot : $etiqueta;
    $soloIcono = blank((string) $texto) && $icono;
    $clases = collect([
        'ui-btn',
        $claseVariante,
        $compacto ? 'ui-btn-compacto' : null,
        $soloIcono ? 'ui-btn-icono' : null,
    ])->filter()->implode(' ');
@endphp
@if ($href)
<a href="{{ $href }}" {{ $attributes->merge(['class' => $clases]) }}>
@else
<button {{ $attributes->merge(['type' => 'submit', 'class' => $clases]) }}>
@endif
    @if ($cargando)
        @if ($icono)
            <i class="{{ $icono }}" aria-hidden="true" wire:loading.remove wire:target="{{ $cargando }}"></i>
        @endif
        <i class="ri-loader-4-line animate-spin" aria-hidden="true" wire:loading wire:target="{{ $cargando }}"></i>
    @elseif ($icono)
        <i class="{{ $icono }}" aria-hidden="true"></i>
    @endif
    @unless ($soloIcono)
        {{ $texto }}
    @endunless
@if ($href)
</a>
@else
</button>
@endif
