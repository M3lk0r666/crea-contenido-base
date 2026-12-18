{{--
    «Cómo escribir contenido», en página completa (Editorial Sand, fase 6.5.6).

    El contenido sigue saliendo de resources/ayuda/escribir-contenido.md con el
    mismo motor del documento. Aquí solo cambia el marco: índice que marca el
    apartado que se está leyendo, selector en el celular y acciones arriba.
    La guía (.documento) conserva el aspecto del entregable: ninguna clase
    del portal la alcanza.
--}}
@php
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
            <nav class="ui-tarjeta p-3" aria-label="En esta guía">
                <p class="mb-2 flex items-center justify-between px-2 text-ui-label-sm uppercase text-ui-on-surface-muted">
                    En esta guía
                    <span class="tabular-nums">{{ count($indice) }}</span>
                </p>
                <ul class="space-y-0.5">
                    @foreach ($indice as $punto)
                        <li>
                            <a href="#{{ $punto['id'] }}" x-on:click.prevent="ir(@js($punto['id']))"
                                x-bind:aria-current="actual === @js($punto['id']) ? 'location' : null"
                                x-bind:class="actual === @js($punto['id'])
                                    ? 'bg-ui-primary-soft font-medium text-ui-on-primary-soft'
                                    : 'text-ui-on-surface-muted hover:bg-ui-surface-secondary hover:text-ui-on-surface'"
                                class="relative flex items-center gap-2.5 rounded-ui-sm py-1.5 pl-3 pr-2 text-ui-body-sm transition-colors duration-ui-state focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-ui-primary">
                                <span x-show="actual === @js($punto['id'])" class="absolute inset-y-1 left-0 w-1 rounded-full bg-ui-primary"></span>
                                <i class="{{ \App\Services\Ayuda\GuiaDeEscritura::icono($punto['id']) }} flex-none text-sm" aria-hidden="true"></i>
                                <span class="min-w-0">{{ $punto['titulo'] }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </nav>

            <div class="ui-tarjeta p-4">
                <p class="flex items-center gap-1.5 text-ui-title-sm text-ui-on-surface">
                    <i class="ri-lightbulb-line text-base text-ui-primary-text" aria-hidden="true"></i> Tip de redacción
                </p>
                <p class="mt-1 text-ui-body-sm text-ui-on-surface-muted">
                    Una página es una tarea. Empieza el título con un verbo y acompaña cada grupo de pasos con su captura.
                </p>
            </div>
        </aside>

        <article class="ui-tarjeta min-w-0 overflow-hidden">
            <header class="flex flex-col gap-4 border-b border-ui-border px-6 py-6 sm:flex-row sm:items-start sm:justify-between lg:px-10 lg:py-8">
                <div class="min-w-0">
                    <span class="ui-etiqueta gap-1.5">
                        <i class="ri-book-open-line" aria-hidden="true"></i> Guía para quien redacta
                    </span>
                    <h1 class="mt-3 text-ui-headline-lg text-ui-on-background">
                        Cómo escribir contenido
                    </h1>
                    <p class="mt-1.5 max-w-2xl text-ui-body-md text-ui-on-surface-muted">
                        Todo lo que se puede usar al redactar una página, con ejemplos.
                        Déjala abierta en otra pestaña mientras escribes.
                    </p>
                </div>

                <div class="flex flex-none flex-wrap items-center gap-2">
                    <button type="button" x-on:click="copiar()" class="ui-btn ui-btn-secundario" data-tip="Copia el enlace al apartado que estás leyendo">
                        <i aria-hidden="true" x-bind:class="copiado ? 'ri-check-line text-ui-success' : 'ri-link'"></i>
                        <span x-text="copiado ? 'Copiado' : 'Copiar enlace'">Copiar enlace</span>
                    </button>
                    <button type="button" x-on:click="$dispatch('ayuda-abrir')" data-tip="La misma guía en un panel, sin salir de la pantalla (Alt + H)"
                        class="ui-btn ui-btn-primario">
                        <i class="ri-layout-left-line" aria-hidden="true"></i> Abrir como panel
                    </button>
                </div>
            </header>

            {{-- En pantallas chicas el índice es un selector --}}
            @if ($indice)
                <div class="sticky top-ui-topbar z-10 border-b border-ui-border bg-ui-surface px-6 py-3 lg:hidden">
                    <label for="guia-apartado" class="sr-only">Ir al apartado</label>
                    <div class="relative">
                        <i class="ri-list-check pointer-events-none absolute left-3 top-1/2 z-10 -translate-y-1/2 text-ui-on-surface-muted" aria-hidden="true"></i>
                        <select id="guia-apartado" x-model="actual" x-on:change="ir($event.target.value)"
                            class="ui-control ui-control-con-icono">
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
                    class="documento guia-escritura mx-auto max-w-3xl [&_h2]:scroll-mt-36 lg:[&_h2]:scroll-mt-28 [&_pre]:whitespace-pre-wrap [&_pre]:break-words">
                    {!! $html !!}
                </div>
            </div>

            <footer class="flex flex-col items-center justify-between gap-3 border-t border-ui-border bg-ui-surface-secondary px-6 py-5 text-ui-body-sm text-ui-on-surface-muted sm:flex-row lg:px-10">
                <span class="flex flex-wrap items-center gap-2">
                    <span class="h-1.5 w-1.5 rounded-full bg-ui-success" aria-hidden="true"></span>
                    También se abre como panel con
                    <kbd class="rounded-ui-xs border border-ui-border bg-ui-surface px-1.5 py-0.5 font-ui-mono text-ui-mono-sm text-ui-on-surface">Alt + H</kbd>
                </span>
                <div class="flex flex-wrap items-center justify-center gap-2">
                    <button type="button" x-on:click="window.scrollTo({ top: 0, behavior: 'smooth' })" class="ui-btn ui-btn-secundario">
                        <i class="ri-arrow-up-line" aria-hidden="true"></i> Volver arriba
                    </button>
                    <a href="{{ route('admin.projects.index') }}" class="ui-btn ui-btn-primario">
                        Entendido, ir a mis proyectos <i class="ri-arrow-right-line" aria-hidden="true"></i>
                    </a>
                </div>
            </footer>
        </article>
    </div>
</x-admin-layout>
