{{--
    «Cómo escribir contenido»: la guía en un panel a la izquierda (Editorial Sand, fase 6.5.6).

    El contenido sigue saliendo de resources/ayuda/escribir-contenido.md, con
    el mismo motor del documento. Aquí cada apartado (##) se vuelve una
    pestaña; buscar y cambiar de pestaña se hace en el navegador, sin ir al
    servidor. Alt + H lo abre desde cualquier pantalla del portal.
--}}
@php
    $iconos = \App\Services\Ayuda\GuiaDeEscritura::ICONOS;

    /*
     * Insignia de cada nota dentro del panel. Vive aquí y no en TiposDeNota
     * porque son clases del portal, no del entregable. Rampas de estado del
     * sistema, como en la referencia de Stitch (fase 6.5.6).
     */
    $colorDeNota = [
        'consejo' => 'ui-insignia ui-insignia-exito',
        'recuerda' => 'ui-insignia ui-insignia-info',
        'advertencia' => 'ui-insignia ui-insignia-aviso',
        'tecnico' => 'ui-insignia',
        'pendiente' => 'ui-insignia ui-insignia-aviso',
        'comprobacion' => 'ui-insignia ui-insignia-exito',
        'profundizar' => 'ui-insignia ui-insignia-marca',
        'paso-importante' => 'ui-insignia ui-insignia-error',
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
            $colorDeNota[$id] ?? 'ui-insignia',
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
        {{-- Velo: cierra al hacer clic fuera, sin tapar del todo lo que se escribía.
             Color del velo del sistema a la mitad de su opacidad y sin desenfoque. --}}
        <div class="fixed inset-0 z-40 bg-ui-overlay/20" wire:click="cerrar" aria-hidden="true"></div>

        {{-- T-26 (7.0): tiene velo y aria-modal, así que el foco se queda dentro (x-trap
             de Alpine, incluido en Livewire). Al cerrar vuelve a donde estaba. --}}
        <aside role="dialog" aria-modal="true" aria-labelledby="guia-titulo" x-trap="true"
            class="fixed inset-y-0 left-0 z-50 flex w-full max-w-[520px] flex-col border-r border-ui-border bg-ui-surface text-ui-on-surface shadow-ui-overlay"
            x-data="{
                {{-- T-26: al cerrarse (Livewire lo quita) el foco vuelve a quien lo abrió --}}
                origen: document.activeElement,
                destroy() { const o = this.origen; if (o && document.contains(o)) setTimeout(() => o.focus({ preventScroll: true }), 0) },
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
                fallo: null,
                aviso: '',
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
                // Copia al portapapeles (no inserta en el editor). «Copiado» solo
                // si de verdad se copió; si no, un aviso para copiarlo a mano
                // (fase 6.6.8.3, resources/js/portapapeles.js).
                async copiar(texto, i, nombre) {
                    const listo = await window.copiarTexto(texto);
                    this.copiado = listo ? i : null;
                    this.fallo = listo ? null : i;
                    this.aviso = listo ? `Ejemplo de ${nombre} copiado.` : `No se pudo copiar el ejemplo de ${nombre}. Selecciona el texto y usa Ctrl + C.`;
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

            <header class="flex-none space-y-3 border-b border-ui-border px-5 py-4">
                <div class="flex items-start justify-between gap-3">
                    <div class="flex min-w-0 items-center gap-3">
                        <span class="ui-icono-caja ui-icono-caja-md">
                            <i class="ri-book-open-line" aria-hidden="true"></i>
                        </span>
                        <div class="min-w-0">
                            <h2 id="guia-titulo" class="truncate text-ui-headline-md text-ui-on-surface">Cómo escribir contenido</h2>
                            <p class="truncate text-ui-body-sm text-ui-on-surface-muted">Consulta rápida, sin salir de la página.</p>
                        </div>
                    </div>

                    <div class="flex flex-none items-center gap-1">
                        <a href="{{ route('admin.ayuda.escribir') }}" target="_blank" rel="noopener" data-tip="Abrir en una pestaña"
                            class="ui-btn ui-btn-terciario ui-btn-icono">
                            <span class="sr-only">Abrir en una pestaña</span><i class="ri-external-link-line" aria-hidden="true"></i>
                        </a>
                        <button type="button" wire:click="cerrar" data-tip="Cerrar (Esc)"
                            class="ui-btn ui-btn-terciario ui-btn-icono">
                            <span class="sr-only">Cerrar</span><i class="ri-close-line" aria-hidden="true"></i>
                        </button>
                    </div>
                </div>

                <div class="relative">
                    <i class="ri-search-line pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-ui-on-surface-muted" aria-hidden="true"></i>
                    <input type="search" x-ref="buscador" x-model.debounce.200ms="buscar" placeholder="Buscar en la guía: capturas, tabla, enlace…" aria-label="Buscar en la guía"
                        class="ui-control ui-control-buscador ui-control-con-icono">
                </div>
            </header>

            {{-- Apartados: un selector vertical en vez de una tira que obliga a desplazarse de lado --}}
            @if ($indice)
                <div x-show="buscar.trim() === ''" class="relative flex flex-none items-center gap-2 border-b border-ui-border bg-ui-surface-secondary px-3 py-2"
                    x-on:click.outside="menu = false"
                    x-on:keydown.escape="if (menu) { menu = false; $event.stopPropagation() }">
                    <button type="button" x-on:click="menu = ! menu" x-bind:aria-expanded="menu" aria-haspopup="true"
                        class="flex h-9 min-w-0 flex-1 items-center gap-2.5 rounded-ui-sm border border-ui-border bg-ui-surface px-3 text-left transition-colors duration-ui-state hover:border-ui-border-strong focus:outline-none focus-visible:ring-2 focus-visible:ring-ui-primary">
                        <i class="text-base text-ui-primary-text" aria-hidden="true" x-bind:class="apartado().icono"></i>
                        <span class="min-w-0 flex-1 truncate text-ui-label-lg text-ui-on-surface" x-text="apartado().titulo"></span>
                        <span class="flex-none font-ui-mono text-ui-mono-sm tabular-nums text-ui-on-surface-muted" x-text="(posicion() + 1) + ' de ' + apartados.length"></span>
                        <i class="ri-arrow-down-s-line flex-none text-lg text-ui-on-surface-muted transition-transform" aria-hidden="true" x-bind:class="menu ? 'rotate-180' : ''"></i>
                    </button>

                    <button type="button" x-on:click="mover(-1)" x-bind:disabled="posicion() === 0" data-tip="Apartado anterior"
                        class="ui-btn ui-btn-secundario ui-btn-icono">
                        <span class="sr-only">Apartado anterior</span><i class="ri-arrow-left-s-line" aria-hidden="true"></i>
                    </button>
                    <button type="button" x-on:click="mover(1)" x-bind:disabled="posicion() === apartados.length - 1" data-tip="Apartado siguiente"
                        class="ui-btn ui-btn-secundario ui-btn-icono">
                        <span class="sr-only">Apartado siguiente</span><i class="ri-arrow-right-s-line" aria-hidden="true"></i>
                    </button>

                    {{-- La lista completa, de arriba abajo --}}
                    <div x-show="menu" x-cloak x-transition.opacity.duration.100ms
                        class="ui-menu barra-discreta absolute inset-x-3 top-full z-20 mt-1 max-h-[65vh] overflow-y-auto"
                        role="menu" aria-label="Apartados de la guía">
                        <template x-for="(a, i) in apartados" :key="a.id">
                            <button type="button" role="menuitem" x-on:click="ir(a.id); menu = false"
                                x-bind:aria-current="actual === a.id"
                                x-bind:class="actual === a.id ? 'bg-ui-primary-soft text-ui-on-primary-soft [&>i]:text-ui-on-primary-soft' : ''"
                                class="ui-menu-item gap-3 py-2">
                                <span class="w-5 flex-none text-right font-ui-mono text-ui-mono-sm tabular-nums text-ui-on-surface-muted" x-text="i + 1"></span>
                                <i class="flex-none" aria-hidden="true" x-bind:class="a.icono"></i>
                                <span class="min-w-0 flex-1 truncate" x-text="a.titulo"></span>
                                <i x-show="actual === a.id" class="ri-check-line flex-none" aria-hidden="true"></i>
                            </button>
                        </template>
                    </div>
                </div>
            @endif

            <div class="barra-discreta min-h-0 flex-1 overflow-y-auto px-5 py-5 focus:outline-none" x-ref="cuerpo" tabindex="-1">
                {{-- Sintaxis rápida: clic para copiar --}}
                <section x-show="actual === '__atajos' && buscar.trim() === ''" x-cloak class="space-y-3">
                    <h3 class="text-ui-title-md text-ui-on-surface">Sintaxis rápida</h3>
                    <div class="ui-aviso ui-aviso-info">
                        <i class="ri-information-line" aria-hidden="true"></i>
                        <p><strong class="font-semibold">Regla de oro:</strong> una página es una tarea. Da clic en un ejemplo para copiarlo y pégalo en el editor.</p>
                    </div>

                    {{-- Resultado de copiar, para lectores de pantalla --}}
                    <p class="sr-only" role="status" aria-live="polite" x-text="aviso"></p>

                    <ul class="space-y-2">
                        @foreach ($atajos as $i => [$codigo, $nombre, $para, $pildora])
                            <li>
                                <button type="button" x-on:click="copiar(@js($codigo), {{ $i }}, @js($nombre))"
                                    data-tip="Copiar al portapapeles" data-tip-lado="left"
                                    aria-describedby="atajo-{{ $i }}-estado"
                                    class="group flex w-full items-start justify-between gap-3 rounded-ui border border-ui-border bg-ui-surface px-3 py-2.5 text-left transition-colors duration-ui-state hover:border-ui-primary hover:bg-ui-surface-secondary focus:outline-none focus-visible:ring-2 focus-visible:ring-ui-primary">
                                    <span class="min-w-0 flex-1 space-y-1.5">
                                        {{-- Qué es y para qué se usa --}}
                                        <span class="flex flex-wrap items-center gap-x-2 gap-y-1">
                                            @if ($pildora)
                                                <span class="{{ $pildora }}">{{ $nombre }}</span>
                                            @else
                                                <span class="text-ui-title-sm text-ui-on-surface">{{ $nombre }}</span>
                                            @endif
                                            <span class="text-ui-body-sm text-ui-on-surface-muted">{{ $para }}</span>
                                        </span>
                                        {{-- Lo que se escribe: fuente mono en su caja --}}
                                        <code class="block w-fit max-w-full whitespace-pre-wrap break-words rounded-ui-xs border border-ui-border bg-ui-background px-2 py-1 font-ui-mono text-ui-mono-sm text-ui-on-surface">{{ $codigo }}</code>
                                    </span>
                                    <span class="flex flex-none items-center gap-1 self-start">
                                        <span x-show="copiado === {{ $i }}" x-cloak class="text-ui-label-md text-ui-on-success-soft">Copiado</span>
                                        <i class="text-base transition-colors duration-ui-state" aria-hidden="true"
                                            x-bind:class="copiado === {{ $i }} ? 'ri-check-line text-ui-success' : (fallo === {{ $i }} ? 'ri-error-warning-line text-ui-error' : 'ri-file-copy-line text-ui-on-surface-muted group-hover:text-ui-primary-text')"></i>
                                    </span>
                                    <span id="atajo-{{ $i }}-estado" class="sr-only">Copiar al portapapeles</span>
                                </button>
                                <p x-show="fallo === {{ $i }}" x-cloak class="mt-1 flex items-start gap-1.5 text-ui-body-sm text-ui-error">
                                    <i class="ri-error-warning-line mt-0.5" aria-hidden="true"></i>
                                    No se pudo copiar. Selecciona el texto del ejemplo y usa Ctrl + C.
                                </p>
                            </li>
                        @endforeach
                    </ul>
                </section>

                {{-- La guía, con el mismo motor del documento: los ejemplos se ven como quedarán --}}
                <div x-show="actual !== '__atajos' || buscar.trim() !== ''" class="documento guia-escritura [&_pre]:whitespace-pre-wrap [&_pre]:break-words" x-ref="documento">
                    {!! $html !!}
                </div>

                <div x-show="buscar.trim() === '' && posicion() < apartados.length - 1" class="mt-8 border-t border-ui-border pt-4">
                    <button type="button" x-on:click="mover(1)"
                        class="group flex w-full items-center justify-between gap-3 rounded-ui border border-ui-border bg-ui-surface px-4 py-3 text-left transition-colors duration-ui-state hover:border-ui-primary hover:bg-ui-surface-secondary focus:outline-none focus-visible:ring-2 focus-visible:ring-ui-primary">
                        <span class="min-w-0">
                            <span class="block text-ui-label-md font-normal text-ui-on-surface-muted">Siguiente</span>
                            <span class="block truncate text-ui-title-sm text-ui-on-surface" x-text="apartados[posicion() + 1]?.titulo"></span>
                        </span>
                        <i class="ri-arrow-right-line text-lg text-ui-on-surface-muted transition-colors duration-ui-state group-hover:text-ui-primary-text" aria-hidden="true"></i>
                    </button>
                </div>

                <div x-show="! hayResultados" x-cloak class="ui-vacio rounded-ui border border-dashed border-ui-border-strong">
                    <i class="ri-search-line text-2xl" aria-hidden="true"></i>
                    <p class="mt-2 text-ui-title-sm text-ui-on-surface">Nada en la guía coincide con la búsqueda.</p>
                    <button type="button" x-on:click="buscar = ''" class="ui-enlace mt-2">Limpiar búsqueda</button>
                </div>
            </div>

            <footer class="flex flex-none items-center justify-between gap-3 border-t border-ui-border bg-ui-surface-secondary px-5 py-2.5 text-ui-label-md font-normal text-ui-on-surface-muted">
                <span class="flex items-center gap-1.5">
                    <span class="h-1.5 w-1.5 rounded-full bg-ui-success" aria-hidden="true"></span>
                    Atajo para abrirla:
                    <kbd class="rounded-ui-xs border border-ui-border bg-ui-surface px-1.5 py-0.5 font-ui-mono text-ui-mono-sm text-ui-on-surface">Alt + H</kbd>
                </span>
                <a href="{{ route('admin.ayuda.escribir') }}" target="_blank" rel="noopener"
                    class="ui-enlace inline-flex items-center gap-1">
                    Guía completa <i class="ri-arrow-right-up-line" aria-hidden="true"></i>
                </a>
            </footer>
        </aside>
    @endif
</div>
