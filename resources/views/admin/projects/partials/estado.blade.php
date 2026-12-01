{{--
    Insignia de estado del proyecto (Editorial Sand, 6.5.3).
    El texto dice el estado; el color y el punto solo lo refuerzan.
    En edición → aviso · Listo para entregar → info · Entregado → éxito.
--}}
@php
    $variante = match ($estado?->value) {
        'en_edicion' => 'ui-insignia-aviso',
        'listo' => 'ui-insignia-info',
        'entregado' => 'ui-insignia-exito',
        default => '',
    };
@endphp
<span class="ui-insignia {{ $variante }}"><span class="ui-insignia-punto" aria-hidden="true"></span> {{ $estado?->label() }}</span>
