{{--
    Botón del portal.

    Sin «variante» es el botón de Jetstream de siempre (lo usan las pantallas
    de acceso y de perfil, que todavía no se rediseñan): mismo aspecto y mismo
    type="submit" por omisión.

    Con «variante» es el botón de Editorial Sand (fase 6.3.3, DESIGN_SYSTEM §8.1):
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

@if (! $variante)
<button {{ $attributes->merge(['type' => 'submit', 'class' => 'inline-flex h-11 items-center gap-2 rounded-lg border border-transparent bg-indigo-600 px-4 text-sm font-semibold text-white shadow-sm shadow-indigo-200 transition-colors hover:bg-indigo-700 active:bg-indigo-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2 disabled:opacity-50']) }}>
    {{ $slot }}
</button>
@else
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
@endif
