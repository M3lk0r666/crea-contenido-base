{{-- Jetstream. Fase 6.7.6: el color por omisión pasa a los tokens ui-* y no se mezcla con las clases que se le pasen (solo lo usan Perfil y la pantalla de API, apagada). --}}
@props(['on'])

<div x-data="{ shown: false, timeout: null }"
    x-init="@this.on('{{ $on }}', () => { clearTimeout(timeout); shown = true; timeout = setTimeout(() => { shown = false }, 2000); })"
    x-show.transition.out.opacity.duration.1500ms="shown"
    x-transition:leave.opacity.duration.1500ms
    style="display: none;"
    {{ $attributes->has('class') ? $attributes : $attributes->merge(['class' => 'text-ui-body-sm text-ui-on-surface-muted']) }}>
    {{ $slot->isEmpty() ? 'Saved.' : $slot }}
</div>
