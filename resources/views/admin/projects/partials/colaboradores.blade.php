{{--
    Celda «Colaboradores»: quién tiene asignado el proyecto ahora mismo.

    A diferencia del creador, esto cambia. Y el creador no sale aquí aunque
    esté asignado: ya tiene su columna, y repetirlo haría pensar que son dos
    personas distintas.

    Se muestran hasta cuatro; el resto va en un «+N» con sus nombres en el
    título, porque en una tabla no cabe la lista entera y pasar el cursor es
    más barato que abrir el proyecto para averiguarlo.
--}}
@php
    $asignados = ($proyecto->relationLoaded('creators') ? $proyecto->creators : collect())
        ->reject(fn ($persona) => $proyecto->autor && $persona->is($proyecto->autor))
        ->values();

    $insignia = 'inline-block max-w-full truncate rounded-full border px-2 py-0.5 text-[11px] font-medium leading-5';
@endphp

<div class="flex min-w-[13rem] max-w-[16rem] flex-wrap items-start gap-1">
    @forelse ($asignados->take(4) as $persona)
        <span class="{{ $insignia }} border-indigo-200 bg-indigo-50 text-indigo-700 dark:border-indigo-500/30 dark:bg-indigo-500/10 dark:text-indigo-300"
            title="Colabora: {{ $persona->name }}">{{ $persona->name }}</span>
    @empty
        <span class="text-[11px] text-slate-400 dark:text-slate-500">Sin colaboradores</span>
    @endforelse

    @if ($asignados->count() > 4)
        <span class="{{ $insignia }} border-slate-200 bg-slate-50 text-slate-500 dark:border-slate-700 dark:bg-slate-800/60 dark:text-slate-400"
            title="También colaboran: {{ $asignados->skip(4)->pluck('name')->implode(', ') }}">+{{ $asignados->count() - 4 }}</span>
    @endif
</div>
