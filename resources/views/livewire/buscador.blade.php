{{-- Buscador de la barra superior. Ctrl+K (⌘K en Mac) lo enfoca desde cualquier parte. --}}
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
        class="flex h-9 w-9 items-center justify-center rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-900 md:hidden dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-slate-100">
        <span class="sr-only">Buscar</span>
        <i class="ri-search-line text-lg"></i>
    </button>

    <div class="relative items-center md:flex"
        x-bind:class="abierto ? 'fixed inset-x-4 top-3 z-50 flex md:static' : 'hidden'">
        <i class="ri-search-line pointer-events-none absolute left-3 text-slate-400"></i>
        <input type="search" x-ref="campo" wire:model.live.debounce.250ms="q"
            x-on:focus="abierto = true"
            x-on:keydown.down.prevent="mover(1)"
            placeholder="Buscar clientes, proyectos o páginas…" autocomplete="off"
            class="h-10 w-full rounded-lg border border-slate-200 bg-slate-50 pl-9 pr-14 [&::-webkit-search-cancel-button]:hidden text-sm text-slate-900 placeholder:text-slate-400 transition-colors focus:border-indigo-600 focus:bg-white focus:ring-[3px] focus:ring-indigo-600/15 md:w-64 lg:w-72 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100 dark:focus:bg-slate-900">
        <kbd x-show="! $wire.q" class="pointer-events-none absolute right-3 hidden rounded border border-slate-200 bg-white px-1.5 py-0.5 text-[11px] text-slate-500 md:block dark:border-slate-700 dark:bg-slate-900 dark:text-slate-400"
            x-text="mac ? '⌘K' : 'Ctrl K'">Ctrl K</kbd>
    </div>

    {{-- Resultados --}}
    <div x-show="abierto && $wire.q.trim().length >= 2" x-cloak x-ref="lista"
        x-on:keydown.down.prevent="mover(1)" x-on:keydown.up.prevent="mover(-1)"
        class="fixed inset-x-4 top-16 z-50 max-h-[70vh] overflow-y-auto rounded-lg border border-slate-200 bg-white p-1.5 shadow-[0_10px_15px_-3px_rgba(15,23,42,0.08),0_4px_6px_-4px_rgba(15,23,42,0.04)] md:absolute md:inset-x-auto md:right-0 md:top-12 md:w-[26rem] dark:border-slate-700 dark:bg-slate-800">

        <div wire:loading.delay class="px-3 py-2 text-xs text-slate-400">Buscando…</div>

        <div wire:loading.remove.delay>
            @forelse ($grupos as $grupo => $items)
                <p class="px-2.5 pb-1 pt-2 text-xs font-medium uppercase tracking-wider text-slate-400">{{ $grupo }}</p>
                @foreach ($items as $item)
                    <a href="{{ $item['url'] }}" wire:key="r-{{ $grupo }}-{{ $loop->index }}"
                        class="flex items-center gap-3 rounded-md px-2.5 py-2 text-sm outline-none hover:bg-slate-50 focus:bg-indigo-50 dark:hover:bg-slate-700 dark:focus:bg-indigo-500/10">
                        <span class="flex h-8 w-8 flex-none items-center justify-center rounded-md bg-slate-100 text-slate-500 dark:bg-slate-700 dark:text-slate-300">
                            <i class="{{ $item['icono'] }}"></i>
                        </span>
                        <span class="min-w-0">
                            <span class="block truncate font-medium text-slate-900 dark:text-slate-100">{{ $item['titulo'] }}</span>
                            @if ($item['detalle'])
                                <span class="block truncate text-xs text-slate-500 dark:text-slate-400">{{ $item['detalle'] }}</span>
                            @endif
                        </span>
                    </a>
                @endforeach
            @empty
                <p class="px-3 py-6 text-center text-sm text-slate-500 dark:text-slate-400">
                    Nada coincide con «{{ $q }}».
                </p>
            @endforelse
        </div>
    </div>
</div>
