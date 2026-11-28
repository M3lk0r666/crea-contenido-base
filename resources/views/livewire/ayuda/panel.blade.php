{{--
    «Cómo escribir contenido»: la guía en un panel a la izquierda (diseño «Creador Studio»).

    El contenido sigue saliendo de resources/ayuda/escribir-contenido.md, con
    el mismo motor del documento. Aquí cada apartado (##) se vuelve una
    pestaña; buscar y cambiar de pestaña se hace en el navegador, sin ir al
    servidor. Alt + H lo abre desde cualquier pantalla del portal.
--}}
@php
    $iconos = \App\Services\Ayuda\GuiaDeEscritura::ICONOS;

    /*
     * Color de cada nota dentro del panel. Vive aquí y no en TiposDeNota
     * porque son clases de Tailwind del portal, no del entregable.
     */
    $colorDeNota = [
        'consejo' => 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300',
        'recuerda' => 'bg-indigo-50 text-indigo-700 dark:bg-indigo-500/10 dark:text-indigo-300',
        'advertencia' => 'bg-amber-50 text-amber-700 dark:bg-amber-500/10 dark:text-amber-300',
        'tecnico' => 'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300',
        'pendiente' => 'bg-yellow-50 text-yellow-800 dark:bg-yellow-500/10 dark:text-yellow-300',
        'comprobacion' => 'bg-teal-50 text-teal-700 dark:bg-teal-500/10 dark:text-teal-300',
        'profundizar' => 'bg-violet-50 text-violet-700 dark:bg-violet-500/10 dark:text-violet-300',
        'paso-importante' => 'bg-rose-50 text-rose-700 dark:bg-rose-500/10 dark:text-rose-300',
    ];

    /*
     * Las notas salen de TiposDeNota, no escritas a mano: así agregar un tipo
     * no obliga a acordarse de este panel. Ya pasó una vez que se renombró un
     * tipo y aquí se quedó el viejo.
     */
    $notas = collect(\App\Services\Markdown\TiposDeNota::TIPOS)
        ->map(fn ($tipo, $id) => [
            ltrim(\App\Services\Markdown\TiposDeNota::markdown($id), "\n"),
            $tipo['etiqueta'],
            $tipo['ayuda'],
            $colorDeNota[$id] ?? 'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300',
        ])
        ->values()
        ->all();

    // Lo que más se consulta mientras se escribe. Clic para copiar.
    $atajos = [
        ['**Guardar**', 'Negritas', 'Botones, menús y opciones', null],
        ['*Recepción PB*', 'Cursiva', 'Ejemplos y nombres', null],
        ['`extension 1001`', 'Código', 'Valores exactos', null],
        ...$notas,
        ['[texto](#seccion/pagina)', 'Enlace', 'A otra página del documento', null],
        ["![Descripción](imagenes/archivo.png)\n1. Primer paso", 'Captura con pasos', 'Sola en su línea, con los pasos debajo', null],
        ["| Columna | Columna |\n|---|---|\n| Dato | Dato |", 'Tabla', 'La línea de guiones es obligatoria', null],
    ];
    $primera = $indice[0]['id'] ?? '';

    // Orden de los apartados: el primero de la guía, la sintaxis rápida y el resto.
    $apartados = collect($indice)
        ->map(fn ($punto) => ['id' => $punto['id'], 'titulo' => $punto['titulo'], 'icono' => $iconos[$punto['id']] ?? 'ri-book-2-line'])
        ->values();
    if ($apartados->isNotEmpty()) {
        $apartados->splice(1, 0, [['id' => '__atajos', 'titulo' => 'Sintaxis rápida', 'icono' => 'ri-keyboard-line']]);
    }
@endphp

<div x-data x-on:keydown.alt.h.window.prevent="$wire.abrir()">
    @if ($abierto)
        {{-- Velo: cierra al hacer clic fuera, sin tapar del todo lo que se escribía --}}
        <div class="fixed inset-0 z-40 bg-slate-900/20 backdrop-blur-[1px]" wire:click="cerrar" aria-hidden="true"></div>

        <aside role="dialog" aria-modal="true" aria-labelledby="guia-titulo"
            class="fixed inset-y-0 left-0 z-50 flex w-full max-w-[520px] flex-col border-r border-slate-200 bg-white shadow-[0_20px_25px_-5px_rgba(15,23,42,0.1),0_8px_10px_-6px_rgba(15,23,42,0.04)] dark:border-slate-700 dark:bg-slate-900"
            x-data="{
                actual: @js($primera),
                menu: false,
                apartados: @js($apartados),
                posicion() { return Math.max(0, this.apartados.findIndex((a) => a.id === this.actual)) },
                apartado() { return this.apartados[this.posicion()] ?? { titulo: '', icono: '' } },
                mover(paso) {
                    const destino = this.apartados[this.posicion() + paso];
                    if (destino) this.ir(destino.id);
                },
                buscar: '',
                copiado: null,
                hayResultados: true,
                normalizar(texto) { return texto.toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '') },
                aplicar() {
                    const raiz = this.$refs.documento;
                    if (! raiz) return;
                    const termino = this.normalizar(this.buscar.trim());
                    const grupos = [];
                    let grupo = { id: @js($primera), titulo: null, partes: [] };
                    grupos.push(grupo);
                    [...raiz.children].forEach((el) => {
                        if (el.tagName === 'H2') { grupo = { id: el.id, titulo: el, partes: [] }; grupos.push(grupo); }
                        else { grupo.partes.push(el); }
                    });
                    let alguno = false;
                    grupos.forEach((g) => {
                        if (termino === '') {
                            const ver = g.id === this.actual;
                            if (g.titulo) g.titulo.style.display = ver ? '' : 'none';
                            g.partes.forEach((el) => el.style.display = ver ? '' : 'none');
                            return;
                        }
                        let coincide = g.titulo && this.normalizar(g.titulo.textContent).includes(termino);
                        // Si coincide un subtítulo (###), se muestra con todo lo que tiene debajo.
                        let subtitulo = false;
                        g.partes.forEach((el) => {
                            const propio = this.normalizar(el.textContent).includes(termino);
                            if (/^H[3-6]$/.test(el.tagName)) subtitulo = propio;
                            const ver = coincide || subtitulo || propio;
                            el.style.display = ver ? '' : 'none';
                            if (ver) alguno = true;
                        });
                        if (coincide) alguno = true;
                        const algunaParte = g.partes.some((el) => el.style.display !== 'none');
                        if (g.titulo) g.titulo.style.display = (coincide || algunaParte) ? '' : 'none';
                    });
                    this.hayResultados = termino === '' || alguno;
                },
                ir(id) {
                    this.buscar = '';
                    this.actual = id;
                    this.$nextTick(() => { this.aplicar(); this.$refs.cuerpo.scrollTop = 0 });
                },
                copiar(texto, i) {
                    navigator.clipboard?.writeText(texto);
                    this.copiado = i;
                    setTimeout(() => { if (this.copiado === i) this.copiado = null }, 1500);
                },
            }"
            x-init="
                const ancla = @js($ancla);
                if (ancla) {
                    const destino = $refs.documento?.querySelector('#' + CSS.escape(ancla));
                    if (destino) {
                        let titulo = destino.tagName === 'H2' ? destino : null;
                        for (let el = destino; ! titulo && el; el = el.previousElementSibling) { if (el.tagName === 'H2') titulo = el; }
                        if (titulo) actual = titulo.id;
                    }
                }
                aplicar();
                $watch('buscar', () => aplicar());
                $nextTick(() => $refs.buscador?.focus());
            "
            x-on:keydown.escape.window="$wire.cerrar()">

            <header class="flex-none space-y-3 border-b border-slate-200 px-5 py-4 dark:border-slate-800">
                <div class="flex items-start justify-between gap-3">
                    <div class="flex min-w-0 items-center gap-3">
                        <span class="flex h-9 w-9 flex-none items-center justify-center rounded-lg bg-indigo-50 text-indigo-600 dark:bg-indigo-500/10 dark:text-indigo-300">
                            <i class="ri-book-open-line text-lg"></i>
                        </span>
                        <div class="min-w-0">
                            <h2 id="guia-titulo" class="truncate text-lg font-semibold tracking-tight text-slate-900 dark:text-slate-50">Cómo escribir contenido</h2>
                            <p class="truncate text-[13px] text-slate-500 dark:text-slate-400">Consulta rápida, sin salir de la página.</p>
                        </div>
                    </div>

                    <div class="flex flex-none items-center gap-1">
                        <a href="{{ route('admin.ayuda.escribir') }}" target="_blank" rel="noopener" title="Abrir en una pestaña"
                            class="flex h-9 w-9 items-center justify-center rounded-lg text-slate-500 transition-colors hover:bg-slate-100 hover:text-slate-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-slate-100">
                            <span class="sr-only">Abrir en una pestaña</span><i class="ri-external-link-line text-lg"></i>
                        </a>
                        <button type="button" wire:click="cerrar" title="Cerrar (Esc)"
                            class="flex h-9 w-9 items-center justify-center rounded-lg text-slate-500 transition-colors hover:bg-slate-100 hover:text-slate-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-slate-100">
                            <span class="sr-only">Cerrar</span><i class="ri-close-line text-xl"></i>
                        </button>
                    </div>
                </div>

                <div class="relative">
                    <i class="ri-search-line pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-slate-400"></i>
                    <input type="search" x-ref="buscador" x-model.debounce.200ms="buscar" placeholder="Buscar en la guía: capturas, tabla, enlace…" aria-label="Buscar en la guía"
                        class="h-10 w-full rounded-lg border border-slate-200 bg-slate-50 pl-9 pr-3 text-sm text-slate-900 placeholder:text-slate-400 transition-shadow focus:border-indigo-600 focus:bg-white focus:ring-[3px] focus:ring-indigo-600/15 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100 dark:focus:bg-slate-900">
                </div>
            </header>

            {{-- Apartados: un selector vertical en vez de una tira que obliga a desplazarse de lado --}}
            @if ($indice)
                <div x-show="buscar.trim() === ''" class="relative flex flex-none items-center gap-2 border-b border-slate-200 bg-slate-50 px-3 py-2 dark:border-slate-800 dark:bg-slate-800/40"
                    x-on:click.outside="menu = false"
                    x-on:keydown.escape="if (menu) { menu = false; $event.stopPropagation() }">
                    <button type="button" x-on:click="menu = ! menu" x-bind:aria-expanded="menu" aria-haspopup="true"
                        class="flex h-10 min-w-0 flex-1 items-center gap-2.5 rounded-lg border border-slate-200 bg-white px-3 text-left shadow-sm transition-colors hover:border-slate-300 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:border-slate-700 dark:bg-slate-900 dark:hover:border-slate-600">
                        <i class="text-base text-indigo-600 dark:text-indigo-400" x-bind:class="apartado().icono"></i>
                        <span class="min-w-0 flex-1 truncate text-sm font-medium text-slate-900 dark:text-slate-100" x-text="apartado().titulo"></span>
                        <span class="flex-none text-xs tabular-nums text-slate-400" x-text="(posicion() + 1) + ' de ' + apartados.length"></span>
                        <i class="ri-arrow-down-s-line flex-none text-lg text-slate-400 transition-transform" x-bind:class="menu ? 'rotate-180' : ''"></i>
                    </button>

                    <button type="button" x-on:click="mover(-1)" x-bind:disabled="posicion() === 0" title="Apartado anterior"
                        class="flex h-10 w-10 flex-none items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-600 transition-colors hover:bg-slate-50 hover:text-slate-900 disabled:opacity-40 disabled:hover:bg-white dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300 dark:hover:bg-slate-800">
                        <span class="sr-only">Apartado anterior</span><i class="ri-arrow-left-s-line text-lg"></i>
                    </button>
                    <button type="button" x-on:click="mover(1)" x-bind:disabled="posicion() === apartados.length - 1" title="Apartado siguiente"
                        class="flex h-10 w-10 flex-none items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-600 transition-colors hover:bg-slate-50 hover:text-slate-900 disabled:opacity-40 disabled:hover:bg-white dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300 dark:hover:bg-slate-800">
                        <span class="sr-only">Apartado siguiente</span><i class="ri-arrow-right-s-line text-lg"></i>
                    </button>

                    {{-- La lista completa, de arriba abajo --}}
                    <div x-show="menu" x-cloak x-transition.opacity.duration.100ms
                        class="absolute inset-x-3 top-full z-20 mt-1 max-h-[65vh] overflow-y-auto rounded-lg border border-slate-200 bg-white p-1 shadow-[0_10px_15px_-3px_rgba(15,23,42,0.08),0_4px_6px_-4px_rgba(15,23,42,0.04)] dark:border-slate-700 dark:bg-slate-900"
                        role="menu" aria-label="Apartados de la guía">
                        <template x-for="(a, i) in apartados" :key="a.id">
                            <button type="button" role="menuitem" x-on:click="ir(a.id); menu = false"
                                x-bind:aria-current="actual === a.id"
                                x-bind:class="actual === a.id
                                    ? 'bg-indigo-50 text-indigo-700 dark:bg-indigo-500/15 dark:text-indigo-300'
                                    : 'text-slate-700 hover:bg-slate-50 hover:text-slate-900 dark:text-slate-300 dark:hover:bg-slate-800 dark:hover:text-slate-100'"
                                class="flex w-full items-center gap-3 rounded-md px-2.5 py-2 text-left text-[13px] transition-colors">
                                <span class="w-5 flex-none text-right text-xs tabular-nums text-slate-400" x-text="i + 1"></span>
                                <i class="flex-none text-base" x-bind:class="a.icono"></i>
                                <span class="min-w-0 flex-1 truncate font-medium" x-text="a.titulo"></span>
                                <i x-show="actual === a.id" class="ri-check-line flex-none text-base"></i>
                            </button>
                        </template>
                    </div>
                </div>
            @endif

            <div class="min-h-0 flex-1 overflow-y-auto px-5 py-5" x-ref="cuerpo" tabindex="-1">
                {{-- Sintaxis rápida: clic para copiar --}}
                <section x-show="actual === '__atajos' && buscar.trim() === ''" x-cloak class="space-y-3">
                    <h3 class="text-base font-semibold tracking-tight text-slate-900 dark:text-slate-100">Sintaxis rápida</h3>
                    <div class="flex items-start gap-3 rounded-lg border border-indigo-100 bg-indigo-50/70 px-4 py-3 text-[13px] text-slate-700 dark:border-indigo-500/20 dark:bg-indigo-500/10 dark:text-slate-300">
                        <i class="ri-information-line mt-0.5 text-base text-indigo-600 dark:text-indigo-300"></i>
                        <p><strong class="font-semibold text-slate-900 dark:text-slate-100">Regla de oro:</strong> una página es una tarea. Da clic en un ejemplo para copiarlo y pégalo en el editor.</p>
                    </div>

                    <ul class="space-y-2">
                        @foreach ($atajos as $i => [$codigo, $nombre, $para, $pildora])
                            <li>
                                <button type="button" x-on:click="copiar(@js($codigo), {{ $i }})"
                                    class="group flex w-full items-center justify-between gap-3 rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-left transition-colors hover:border-indigo-300 hover:bg-indigo-50/40 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:border-slate-700 dark:bg-slate-900 dark:hover:border-indigo-500/60 dark:hover:bg-indigo-500/5">
                                    <code class="min-w-0 whitespace-pre-wrap break-words font-mono text-xs text-indigo-700 dark:text-indigo-300">{{ $codigo }}</code>
                                    <span class="flex flex-none items-center gap-2">
                                        <span class="text-right">
                                            @if ($pildora)
                                                <span class="inline-flex h-6 items-center rounded-full px-2.5 text-xs font-semibold {{ $pildora }}">{{ $nombre }}</span>
                                            @else
                                                <span class="block text-xs font-medium text-slate-900 dark:text-slate-100">{{ $nombre }}</span>
                                            @endif
                                            <span class="block text-[11px] text-slate-500 dark:text-slate-400">{{ $para }}</span>
                                        </span>
                                        <i class="text-base transition-colors"
                                            x-bind:class="copiado === {{ $i }} ? 'ri-check-line text-green-600' : 'ri-file-copy-line text-slate-300 group-hover:text-indigo-500'"></i>
                                    </span>
                                </button>
                            </li>
                        @endforeach
                    </ul>
                </section>

                {{-- La guía, con el mismo motor del documento: los ejemplos se ven como quedarán --}}
                <div x-show="actual !== '__atajos' || buscar.trim() !== ''" class="documento [&_pre]:whitespace-pre-wrap [&_pre]:break-words" x-ref="documento">
                    {!! $html !!}
                </div>

                <div x-show="buscar.trim() === '' && posicion() < apartados.length - 1" class="mt-8 border-t border-slate-200 pt-4 dark:border-slate-800">
                    <button type="button" x-on:click="mover(1)"
                        class="group flex w-full items-center justify-between gap-3 rounded-lg border border-slate-200 bg-white px-4 py-3 text-left transition-colors hover:border-indigo-300 hover:bg-indigo-50/40 dark:border-slate-700 dark:bg-slate-900 dark:hover:border-indigo-500/60">
                        <span class="min-w-0">
                            <span class="block text-xs text-slate-500 dark:text-slate-400">Siguiente</span>
                            <span class="block truncate text-sm font-medium text-slate-900 dark:text-slate-100" x-text="apartados[posicion() + 1]?.titulo"></span>
                        </span>
                        <i class="ri-arrow-right-line text-lg text-slate-400 transition-colors group-hover:text-indigo-600"></i>
                    </button>
                </div>

                <div x-show="! hayResultados" x-cloak class="rounded-xl border border-dashed border-slate-300 px-6 py-10 text-center dark:border-slate-700">
                    <i class="ri-search-line text-2xl text-slate-400"></i>
                    <p class="mt-2 text-sm font-medium text-slate-900 dark:text-slate-100">Nada en la guía coincide con la búsqueda.</p>
                    <button type="button" x-on:click="buscar = ''" class="mt-2 text-[13px] font-medium text-indigo-600 hover:text-indigo-700 dark:text-indigo-400">Limpiar búsqueda</button>
                </div>
            </div>

            <footer class="flex flex-none items-center justify-between gap-3 border-t border-slate-200 bg-slate-50 px-5 py-2.5 text-xs text-slate-500 dark:border-slate-800 dark:bg-slate-800/40 dark:text-slate-400">
                <span class="flex items-center gap-1.5">
                    <span class="h-1.5 w-1.5 rounded-full bg-green-600"></span>
                    Atajo para abrirla:
                    <kbd class="rounded border border-slate-200 bg-white px-1.5 py-0.5 font-mono text-[11px] text-slate-700 shadow-sm dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300">Alt + H</kbd>
                </span>
                <a href="{{ route('admin.ayuda.escribir') }}" target="_blank" rel="noopener"
                    class="inline-flex items-center gap-1 font-medium text-indigo-600 hover:text-indigo-700 dark:text-indigo-400 dark:hover:text-indigo-300">
                    Guía completa <i class="ri-arrow-right-up-line"></i>
                </a>
            </footer>
        </aside>
    @endif
</div>
