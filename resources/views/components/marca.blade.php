{{--
    Marca del producto Doc’s Studio (fase 6.7.7, R-79). Una sola fuente para el
    nombre, el símbolo y sus variantes; no lleva la empresa emisora ni APP_NAME.

    variante
        palabra   solo el nombre en Playfair, con el apóstrofo en primary
                  (Welcome, acceso, menú del celular). Las clases de tamaño y
                  de foco las pone quien la usa, así se conserva lo aprobado.
        completa  símbolo + nombre (menú lateral abierto, páginas de error)
        simbolo   solo el símbolo (menú lateral plegado). Lleva nombre accesible.
    tamano      sm (28 px) | md (32 px): tamaño del símbolo
    href        si se pasa, la marca es un enlace (con foco visible)

    El símbolo es el de las referencias de Stitch (00-identidad-visual,
    02-app-shell): un cuadro en primary con el libro abierto de Remix Icon
    (ri-book-open-line, local) en on-primary. Es el mismo dibujo que el favicon.

        <x-marca variante="completa" :href="route('admin.dashboard')" />
--}}
@props([
    'variante' => 'palabra',
    'tamano' => 'sm',
    'href' => null,
])

@php
    $etiqueta = \App\Support\Identidad::MARCA;
    $etiquetaSimbolo = $attributes->get('aria-label', $etiqueta);
    $claseSimbolo = 'ui-marca-simbolo'.($tamano === 'md' ? ' ui-marca-simbolo-md' : '');
@endphp

@if ($variante === 'palabra')
    @if ($href)
        <a href="{{ $href }}" {{ $attributes }}>Doc<span class="text-ui-primary">’</span>s Studio</a>
    @else
        <span {{ $attributes }}>Doc<span class="text-ui-primary">’</span>s Studio</span>
    @endif
@else
    @if ($href)
        <a href="{{ $href }}" {{ $attributes->except('aria-label')->merge(['class' => 'ui-marca']) }} @if ($variante === 'simbolo') aria-label="{{ $etiquetaSimbolo }}" @endif>
    @else
        <span {{ $attributes->except('aria-label')->merge(['class' => 'ui-marca']) }} @if ($variante === 'simbolo') role="img" aria-label="{{ $etiquetaSimbolo }}" @endif>
    @endif
        <span class="{{ $claseSimbolo }}" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="currentColor" xmlns="http://www.w3.org/2000/svg" focusable="false"><path d="M13 21V23H11V21H3C2.44772 21 2 20.5523 2 20V4C2 3.44772 2.44772 3 3 3H9C10.1947 3 11.2671 3.52375 12 4.35418C12.7329 3.52375 13.8053 3 15 3H21C21.5523 3 22 3.44772 22 4V20C22 20.5523 21.5523 21 21 21H13ZM20 19V5H15C13.8954 5 13 5.89543 13 7V19H20ZM11 19V7C11 5.89543 10.1046 5 9 5H4V19H11Z"/></svg>
        </span>
        @if ($variante === 'completa')
            <span class="ui-marca-nombre">Doc<span class="text-ui-primary">’</span>s Studio</span>
        @endif
    @if ($href)
        </a>
    @else
        </span>
    @endif
@endif
