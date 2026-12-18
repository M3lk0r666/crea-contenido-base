{{--
    Celda «Creador» de la tabla de proyectos: quién levantó el documento.

    No cambia nunca, y no es lo mismo que los colaboradores —esos son quienes
    pueden trabajarlo ahora, y van en su propia columna—.

    Puede faltar: los proyectos anteriores a que esto se guardara salen como
    «sin registrar», que es la verdad, en vez de adivinar un nombre.

    Editorial Sand (6.5.3): el autor en insignia de marca; «Sin registrar», neutra.
--}}
<div class="flex min-w-[8rem] max-w-[10rem] items-start">
    @if ($proyecto->autor)
        <span class="ui-insignia ui-insignia-marca max-w-full" data-tip="Creó este proyecto: {{ $proyecto->autor->name }}">
            <span class="sr-only">Creado por</span><span class="truncate">{{ $proyecto->autor->name }}</span>
        </span>
    @else
        <span class="ui-insignia" data-tip="Se creó antes de que el sistema guardara el autor">Sin registrar</span>
    @endif
</div>
