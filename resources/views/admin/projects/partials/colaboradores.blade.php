{{--
    Celda «Colaboradores»: quién tiene asignado el proyecto ahora mismo.

    A diferencia del creador, esto cambia. Y el creador no sale aquí aunque
    esté asignado: ya tiene su columna, y repetirlo haría pensar que son dos
    personas distintas.

    Se muestran hasta cuatro; el resto va en un «+N» con sus nombres en el
    título.

    Editorial Sand (6.5.3): insignias neutras, para no competir con el autor.
--}}
@php
    $asignados = ($proyecto->relationLoaded('creators') ? $proyecto->creators : collect())
        ->reject(fn ($persona) => $proyecto->autor && $persona->is($proyecto->autor))
        ->values();
@endphp

<div class="flex min-w-[13rem] max-w-[16rem] flex-wrap items-start gap-1">
    @forelse ($asignados->take(4) as $persona)
        <span class="ui-insignia max-w-full" data-tip="Colabora: {{ $persona->name }}"><span class="truncate">{{ $persona->name }}</span></span>
    @empty
        <span class="text-ui-body-sm text-ui-on-surface-muted">Sin colaboradores</span>
    @endforelse

    @if ($asignados->count() > 4)
        <span class="ui-insignia tabular-nums"
            data-tip="También colaboran: {{ $asignados->skip(4)->pluck('name')->implode(', ') }}">+{{ $asignados->count() - 4 }}</span>
    @endif
</div>
