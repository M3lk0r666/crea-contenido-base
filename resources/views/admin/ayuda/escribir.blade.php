{{--
    «Cómo escribir contenido», en página completa (diseño «Creador Studio»).

    El contenido sigue saliendo de resources/ayuda/escribir-contenido.md con el
    mismo motor del documento. Aquí solo cambia el marco: índice que marca el
    apartado que se está leyendo, selector en el celular y acciones arriba.
--}}
@php
    $btnSecundario = 'inline-flex h-9 items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 text-[13px] font-medium text-slate-700 shadow-sm transition-colors hover:border-slate-300 hover:bg-slate-50 hover:text-slate-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200 dark:hover:bg-slate-800';
    $primero = $indice[0]['id'] ?? '';
@endphp

<x-admin-layout title="Cómo escribir contenido" :breadcrumbs="[['name' => 'Cómo escribir']]">
    <div x-data="{
            actual: @js($primero),
            copiado: false,
            ir(id) {
                const destino = document.getElementById(id);
                if (! destino) return;
                destino.scrollIntoView({ behavior: 'smooth', block: 'start' });
                history.replaceState(null, '', '#' + id);
                this.actual = id;
            },
            // Marca en el índice el apartado que se está leyendo.
            iniciar() {
                const titulos = [...this.$refs.documento.querySelectorAll('h2[id]')];
                // El apartado actual es el último título que ya pasó bajo la barra de arriba.
                let pendiente = false;
                const revisar = () => {
                    pendiente = false;
                    let ultimo = titulos[0];
                    titulos.forEach((t) => { if (t.getBoundingClientRect().top <= 170) ultimo = t; });
                    if (ultimo) this.actual = ultimo.id;
                };
                window.addEventListener('scroll', () => {
                    if (! pendiente) { pendiente = true; requestAnimationFrame(revisar); }
                }, { passive: true });
                if (location.hash) this.actual = decodeURIComponent(location.hash.slice(1));
            },
            copiar() {
                navigator.clipboard?.writeText(location.href.split('#')[0] + (this.actual ? '#' + this.actual : ''));
                this.copiado = true;
                setTimeout(() => this.copiado = false, 1600);
            },
        }"
        x-init="iniciar()"
        class="grid items-start gap-6 lg:grid-cols-[16rem_minmax(0,1fr)]">

        {{-- Índice, fijo al desplazarse --}}
        <aside class="sticky top-[calc(theme(spacing.ui-topbar)+2rem)] hidden space-y-4 lg:block">
            <nav class="rounded-xl border border-slate-200 bg-white p-3 shadow-[0_1px_2px_0_rgba(15,23,42,0.05)] dark:border-slate-800 dark:bg-slate-900"
                aria-label="En esta guía">
                <p class="mb-2 flex items-center justify-between px-2 text-xs font-medium uppercase tracking-wider text-slate-500 dark:text-slate-400">
                    En esta guía
                    <span class="tabular-nums normal-case tracking-normal text-slate-400">{{ count($indice) }}</span>
                </p>
                <ul class="space-y-0.5">
                    @foreach ($indice as $punto)
                        <li>
                            <a href="#{{ $punto['id'] }}" x-on:click.prevent="ir(@js($punto['id']))"
                                x-bind:aria-current="actual === @js($punto['id']) ? 'location' : null"
                                x-bind:class="actual === @js($punto['id'])
                                    ? 'bg-indigo-50 font-medium text-indigo-700 dark:bg-indigo-500/15 dark:text-indigo-300'
                                    : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900 dark:text-slate-400 dark:hover:bg-slate-800/60 dark:hover:text-slate-100'"
                                class="relative flex items-center gap-2.5 rounded-md py-1.5 pl-3 pr-2 text-[13px] transition-colors">
                                <span x-show="actual === @js($punto['id'])" class="absolute inset-y-1 left-0 w-1 rounded-full bg-indigo-600 dark:bg-indigo-400"></span>
                                <i class="{{ \App\Services\Ayuda\GuiaDeEscritura::icono($punto['id']) }} flex-none text-sm opacity-70"></i>
                                <span class="min-w-0">{{ $punto['titulo'] }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </nav>

            <div class="rounded-xl border border-slate-200 bg-slate-50 p-4 dark:border-slate-800 dark:bg-slate-900/60">
                <p class="flex items-center gap-1.5 text-[13px] font-semibold text-slate-900 dark:text-slate-100">
                    <i class="ri-lightbulb-line text-base text-indigo-600 dark:text-indigo-400"></i> Tip de redacción
                </p>
                <p class="mt-1 text-xs leading-relaxed text-slate-500 dark:text-slate-400">
                    Una página es una tarea. Empieza el título con un verbo y acompaña cada grupo de pasos con su captura.
                </p>
            </div>
        </aside>

        <article class="min-w-0 rounded-xl border border-slate-200 bg-white shadow-[0_1px_2px_0_rgba(15,23,42,0.05)] dark:border-slate-800 dark:bg-slate-900">
            <header class="flex flex-col gap-4 border-b border-slate-200 px-6 py-6 sm:flex-row sm:items-start sm:justify-between lg:px-10 lg:py-8 dark:border-slate-800">
                <div class="min-w-0">
                    <span class="inline-flex h-6 items-center gap-1.5 rounded-full bg-indigo-50 px-2.5 text-xs font-medium text-indigo-700 dark:bg-indigo-500/10 dark:text-indigo-300">
                        <i class="ri-book-open-line"></i> Guía para quien redacta
                    </span>
                    <h1 class="mt-3 text-[22px] font-semibold leading-7 tracking-tight text-slate-900 sm:text-[26px] sm:leading-[34px] dark:text-slate-50">
                        Cómo escribir contenido
                    </h1>
                    <p class="mt-1.5 max-w-2xl text-sm leading-relaxed text-slate-500 dark:text-slate-400">
                        Todo lo que se puede usar al redactar una página, con ejemplos.
                        Déjala abierta en otra pestaña mientras escribes.
                    </p>
                </div>

                <div class="flex flex-none flex-wrap items-center gap-2">
                    <button type="button" x-on:click="copiar()" class="{{ $btnSecundario }}" title="Copia el enlace al apartado que estás leyendo">
                        <i class="text-base" x-bind:class="copiado ? 'ri-check-line text-green-600' : 'ri-link'"></i>
                        <span x-text="copiado ? 'Copiado' : 'Copiar enlace'">Copiar enlace</span>
                    </button>
                    <button type="button" x-on:click="$dispatch('ayuda-abrir')" title="La misma guía en un panel, sin salir de la pantalla (Alt + H)"
                        class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-indigo-200 bg-indigo-50 px-3 text-[13px] font-medium text-indigo-700 transition-colors hover:bg-indigo-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:border-indigo-500/30 dark:bg-indigo-500/10 dark:text-indigo-300 dark:hover:bg-indigo-500/20">
                        <i class="ri-layout-left-line text-base"></i> Abrir como panel
                    </button>
                </div>
            </header>

            {{-- En pantallas chicas el índice es un selector --}}
            @if ($indice)
                <div class="sticky top-ui-topbar z-10 border-b border-slate-200 bg-white/95 px-6 py-3 backdrop-blur lg:hidden dark:border-slate-800 dark:bg-slate-900/95">
                    <label for="guia-apartado" class="sr-only">Ir al apartado</label>
                    <div class="relative">
                        <i class="ri-list-check pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-slate-400"></i>
                        <select id="guia-apartado" x-model="actual" x-on:change="ir($event.target.value)"
                            class="h-10 w-full rounded-lg border border-slate-200 bg-white pl-9 pr-9 text-sm text-slate-900 focus:border-indigo-600 focus:ring-[3px] focus:ring-indigo-600/15 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
                            @foreach ($indice as $i => $punto)
                                <option value="{{ $punto['id'] }}">{{ $i + 1 }}. {{ $punto['titulo'] }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            @endif

            <div class="px-6 py-8 lg:px-10">
                {{-- Se muestra con el mismo motor del documento: los ejemplos se ven como quedarán --}}
                <div x-ref="documento"
                    class="documento mx-auto max-w-3xl [&_h2]:scroll-mt-36 lg:[&_h2]:scroll-mt-28 [&_pre]:whitespace-pre-wrap [&_pre]:break-words">
                    {!! $html !!}
                </div>
            </div>

            <footer class="flex flex-col items-center justify-between gap-3 border-t border-slate-200 bg-slate-50 px-6 py-5 text-[13px] text-slate-500 sm:flex-row lg:px-10 dark:border-slate-800 dark:bg-slate-900/60 dark:text-slate-400">
                <span class="flex items-center gap-2">
                    <span class="h-1.5 w-1.5 rounded-full bg-green-600"></span>
                    También se abre como panel con
                    <kbd class="rounded border border-slate-200 bg-white px-1.5 py-0.5 font-mono text-[11px] text-slate-700 shadow-sm dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300">Alt + H</kbd>
                </span>
                <div class="flex items-center gap-2">
                    <button type="button" x-on:click="window.scrollTo({ top: 0, behavior: 'smooth' })" class="{{ $btnSecundario }}">
                        <i class="ri-arrow-up-line text-base"></i> Volver arriba
                    </button>
                    <a href="{{ route('admin.projects.index') }}"
                        class="inline-flex h-9 items-center gap-1.5 rounded-lg bg-indigo-600 px-3.5 text-[13px] font-medium text-white shadow-sm transition-colors hover:bg-indigo-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-slate-900">
                        Entendido, ir a mis proyectos <i class="ri-arrow-right-line text-base"></i>
                    </a>
                </div>
            </footer>
        </article>
    </div>
</x-admin-layout>
