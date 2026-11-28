{{--
    El aviso sobre la cola. Se esconde por completo cuando no hay nada que
    decir: «hidden» saca el elemento del flujo, así que no deja un hueco en el
    «space-y» de la pantalla.
--}}
<div @class(['hidden' => ! $detenida && $rescatadas === 0])>
    <div class="flex gap-3 rounded-xl border border-amber-200 bg-amber-50 p-4 dark:border-amber-500/30 dark:bg-amber-500/10">
        <i class="ri-error-warning-line mt-0.5 shrink-0 text-lg text-amber-600 dark:text-amber-400"></i>

        <div class="min-w-0 space-y-2 text-sm">
            @if ($detenida)
                <p class="font-medium text-amber-900 dark:text-amber-200">La cola está detenida</p>
                <p class="text-amber-800 dark:text-amber-300/90">
                    Hay trabajos esperando y nadie los recoge. Las construcciones que se pidan ahora
                    no van a generarse hasta que el worker vuelva a correr:
                </p>
                <code class="inline-block rounded-md bg-amber-100 px-2 py-1 font-mono text-xs text-amber-900 dark:bg-amber-500/15 dark:text-amber-200">php artisan queue:work</code>
            @endif

            @if ($rescatadas > 0)
                <p @class(['font-medium text-amber-900 dark:text-amber-200', 'pt-1' => $detenida])>
                    @if ($rescatadas === 1)
                        Una construcción se dio por perdida
                    @else
                        {{ $rescatadas }} construcciones se dieron por perdidas
                    @endif
                </p>
                <p class="text-amber-800 dark:text-amber-300/90">
                    {{ $rescatadas === 1 ? 'Llevaba' : 'Llevaban' }} más de {{ $espera }}
                    {{ $espera === 1 ? 'minuto' : 'minutos' }} esperando en la cola sin que nadie
                    {{ $rescatadas === 1 ? 'la' : 'las' }} recogiera. Con el worker encendido vuelve a construir.
                </p>
            @endif
        </div>
    </div>
</div>
