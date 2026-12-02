{{--
    El aviso sobre la cola. Se esconde por completo cuando no hay nada que
    decir: «hidden» saca el elemento del flujo, así que no deja un hueco en el
    «space-y» de la pantalla.
    Editorial Sand (fase 6.5.5): ui-aviso-aviso; mismos textos y condiciones.
--}}
<div @class(['hidden' => ! $detenida && $rescatadas === 0])>
    <div class="ui-aviso ui-aviso-aviso" role="status">
        <i class="ri-error-warning-line" aria-hidden="true"></i>

        <div class="min-w-0 space-y-2">
            @if ($detenida)
                <p class="text-ui-title-sm">La cola está detenida</p>
                <p>
                    Hay trabajos esperando y nadie los recoge. Las construcciones que se pidan ahora
                    no van a generarse hasta que el worker vuelva a correr:
                </p>
                <code class="inline-block rounded-ui-xs border border-ui-border bg-ui-surface px-2 py-1 font-ui-mono text-ui-mono-sm text-ui-on-surface">php artisan queue:work</code>
            @endif

            @if ($rescatadas > 0)
                <p @class(['text-ui-title-sm', 'pt-1' => $detenida])>
                    @if ($rescatadas === 1)
                        Una construcción se dio por perdida
                    @else
                        {{ $rescatadas }} construcciones se dieron por perdidas
                    @endif
                </p>
                <p>
                    {{ $rescatadas === 1 ? 'Llevaba' : 'Llevaban' }} más de {{ $espera }}
                    {{ $espera === 1 ? 'minuto' : 'minutos' }} esperando en la cola sin que nadie
                    {{ $rescatadas === 1 ? 'la' : 'las' }} recogiera. Con el worker encendido vuelve a construir.
                </p>
            @endif
        </div>
    </div>
</div>
