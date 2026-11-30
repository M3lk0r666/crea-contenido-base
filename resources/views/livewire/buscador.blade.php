{{--
    Buscador de la barra superior. Ctrl+K (⌘K en Mac) lo enfoca desde cualquier parte.
    Editorial Sand (fase 6.4.5): campo ui-control y resultados con ui-menu. El
    motor de búsqueda (App\Livewire\Buscador) no cambió.
--}}
<div class="relative"
    x-data="{
        abierto: false,
        mac: /Mac|iPhone|iPad/.test(navigator.platform),
        enfocar() { this.abierto = true; this.$nextTick(() => this.$refs.campo.focus()); },
        mover(paso) {
            const enlaces = [...this.$refs.lista?.querySelectorAll('a') ?? []];
            if (! enlaces.length) return;
            const i = enlaces.indexOf(document.activeElement);
            enlaces[(i + paso + enlaces.length) % enlaces.length].focus();
        },
    }"
    x-on:keydown.window.ctrl.k.prevent="enfocar()"
    x-on:keydown.window.meta.k.prevent="enfocar()"
    x-on:click.outside="abierto = false"
    x-on:keydown.escape="abierto = false; $refs.campo.blur()">

    {{-- En pantallas chicas, solo el icono --}}
    <button type="button" x-on:click="enfocar()"
        class="ui-btn ui-btn-terciario ui-btn-icono md:hidden">
        <span class="sr-only">Buscar</span>
        <i class="ri-search-line" aria-hidden="true"></i>
    </button>

    {{-- En celular el campo se abre sobre la barra, centrado en sus 52 px --}}
    {{-- «relative» solo desde md: en celular, si estuviera siempre, le ganaría a «fixed» y el campo no se abriría sobre la barra --}}
    <div class="items-center md:relative md:flex md:w-64 lg:w-72"
        x-bind:class="abierto ? 'fixed inset-x-4 top-2 z-50 flex md:inset-auto' : 'hidden'">
        <i class="ri-search-line pointer-events-none absolute left-3 top-1/2 z-10 -translate-y-1/2 text-base text-ui-on-surface-muted" aria-hidden="true"></i>
        <input type="search" x-ref="campo" wire:model.live.debounce.250ms="q"
            x-on:focus="abierto = true"
            x-on:keydown.down.prevent="mover(1)"
            placeholder="Buscar clientes, proyectos o páginas…" autocomplete="off" aria-label="Buscar clientes, proyectos o páginas"
            class="ui-control ui-control-buscador ui-control-con-icono ui-control-con-atajo [&::-webkit-search-cancel-button]:hidden">
        <kbd x-show="! $wire.q" class="pointer-events-none absolute right-2 hidden rounded-ui-xs border border-ui-border bg-ui-surface px-1.5 py-0.5 font-ui-mono text-ui-mono-sm text-ui-on-surface-muted md:block"
            x-text="mac ? '⌘K' : 'Ctrl K'">Ctrl K</kbd>
    </div>

    {{-- Resultados --}}
    <div x-show="abierto && $wire.q.trim().length >= 2" x-cloak x-ref="lista"
        x-on:keydown.down.prevent="mover(1)" x-on:keydown.up.prevent="mover(-1)"
        class="ui-menu barra-discreta fixed inset-x-4 top-ui-topbar z-50 max-h-[70vh] overflow-y-auto md:absolute md:inset-x-auto md:right-0 md:top-11 md:w-[26rem]">

        <div wire:loading.delay class="flex items-center gap-2 px-2.5 py-2 text-ui-body-sm text-ui-on-surface-muted">
            <i class="ri-loader-4-line animate-spin" aria-hidden="true"></i> Buscando…
        </div>

        <div wire:loading.remove.delay>
            @forelse ($grupos as $grupo => $items)
                <p class="px-2.5 pb-1 pt-2 text-ui-label-sm uppercase text-ui-on-surface-muted">{{ $grupo }}</p>
                @foreach ($items as $item)
                    <a href="{{ $item['url'] }}" wire:key="r-{{ $grupo }}-{{ $loop->index }}"
                        class="ui-menu-item gap-3 py-2 focus:bg-ui-surface-secondary">
                        <span class="flex h-8 w-8 flex-none items-center justify-center rounded-ui-sm bg-ui-surface-secondary text-ui-on-surface-muted" aria-hidden="true">
                            <i class="{{ $item['icono'] }}"></i>
                        </span>
                        <span class="min-w-0">
                            <span class="block truncate text-ui-label-lg text-ui-on-surface">{{ $item['titulo'] }}</span>
                            @if ($item['detalle'])
                                <span class="block truncate text-ui-body-sm text-ui-on-surface-muted">{{ $item['detalle'] }}</span>
                            @endif
                        </span>
                    </a>
                @endforeach
            @empty
                <p class="px-3 py-6 text-center text-ui-body-sm text-ui-on-surface-muted">
                    Nada coincide con «{{ $q }}».
                </p>
            @endforelse
        </div>
    </div>
</div>
