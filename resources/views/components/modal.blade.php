{{--
    Modal de Jetstream. Fase 6.7.6: velo y caja con los tokens de Editorial Sand
    (overlay al 40 %, superficie, borde, radio lg y sombra de capa), role="dialog".
    El comportamiento es el de siempre: Alpine con @entangle, Escape y clic en el
    velo cierran, x-trap atrapa el foco. Solo lo usan dialog-modal y
    confirmation-modal (Perfil y la pantalla de API, apagada).
--}}
@props(['id', 'maxWidth'])

@php
$id = $id ?? md5($attributes->wire('model'));

$maxWidth = [
    'sm' => 'sm:max-w-sm',
    'md' => 'sm:max-w-md',
    'lg' => 'sm:max-w-lg',
    'xl' => 'sm:max-w-xl',
    '2xl' => 'sm:max-w-2xl',
][$maxWidth ?? '2xl'];
@endphp

<div
    x-data="{ show: @entangle($attributes->wire('model')) }"
    x-on:close.stop="show = false"
    x-on:keydown.escape.window="show = false"
    x-show="show"
    id="{{ $id }}"
    class="jetstream-modal fixed inset-0 z-50 flex items-center justify-center overflow-y-auto px-4 py-6"
    style="display: none;"
>
    <div x-show="show" class="fixed inset-0 transform transition-all" x-on:click="show = false" x-transition:enter="ease-out duration-300"
                    x-transition:enter-start="opacity-0"
                    x-transition:enter-end="opacity-100"
                    x-transition:leave="ease-in duration-200"
                    x-transition:leave-start="opacity-100"
                    x-transition:leave-end="opacity-0">
        <div class="absolute inset-0 bg-ui-overlay/40"></div>
    </div>

    <div x-show="show" class="ui-modal relative w-full overflow-hidden rounded-ui-lg border border-ui-border bg-ui-surface text-ui-on-surface shadow-ui-overlay transform transition-all sm:w-full {{ $maxWidth }} sm:mx-auto" role="dialog" aria-modal="true"
                    x-trap.inert.noscroll="show"
                    x-transition:enter="ease-out duration-300"
                    x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                    x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                    x-transition:leave="ease-in duration-200"
                    x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                    x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95">
        {{ $slot }}
    </div>
</div>
