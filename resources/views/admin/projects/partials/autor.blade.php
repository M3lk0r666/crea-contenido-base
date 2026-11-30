{{--
    Celda «Creador» de la tabla de proyectos: quién levantó el documento.

    No cambia nunca, y no es lo mismo que los colaboradores —esos son quienes
    pueden trabajarlo ahora, y van en su propia columna—.

    Puede faltar: los proyectos anteriores a que esto se guardara salen como
    «sin registrar», que es la verdad, en vez de adivinar un nombre. Una
    suposición presentada como un hecho sería peor que el hueco.
--}}
@php($insignia = 'inline-block max-w-full truncate rounded-full border px-2 py-0.5 text-[11px] font-medium leading-5')

<div class="flex min-w-[8rem] max-w-[10rem] items-start">
    @if ($proyecto->autor)
        <span class="{{ $insignia }} border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-500/30 dark:bg-emerald-500/10 dark:text-emerald-300"
            title="Creó este proyecto: {{ $proyecto->autor->name }}">
            <span class="sr-only">Creado por</span>{{ $proyecto->autor->name }}
        </span>
    @else
        <span class="{{ $insignia }} border-amber-200 bg-amber-50 text-amber-700 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-300"
            title="Se creó antes de que el sistema guardara el autor">
            Sin registrar
        </span>
    @endif
</div>
