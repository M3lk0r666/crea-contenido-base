{{--
    Aviso de las pantallas de acceso (fase 6.7.5): estado de una operación
    (tipo «exito» o «info», role="status") o resumen de errores (tipo
    «error», role="alert", recibe el foco al cargar para que se lea).
    El texto se escapa siempre.
--}}
@props(['tipo' => 'info', 'icono' => null])

@php
    $icono = $icono ?? match ($tipo) {
        'exito' => 'ri-checkbox-circle-line',
        'error' => 'ri-error-warning-line',
        'aviso' => 'ri-alert-line',
        default => 'ri-information-line',
    };
    $clase = match ($tipo) {
        'exito' => 'ui-aviso-exito',
        'error' => 'ui-aviso-error',
        'aviso' => 'ui-aviso-aviso',
        default => 'ui-aviso-info',
    };
@endphp

<div {{ $attributes->merge([
    'class' => "ui-aviso {$clase} focus:outline-none focus-visible:ring-2 focus-visible:ring-ui-primary",
    'role' => $tipo === 'error' ? 'alert' : 'status',
]) }} @if ($tipo === 'error') tabindex="-1" data-aviso-error @endif>
    <i class="{{ $icono }}" aria-hidden="true"></i>
    <div class="min-w-0">{{ $slot }}</div>
</div>
