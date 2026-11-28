<div class="relative" wire:poll.60s.visible x-data="{ abierto: false }"
    x-on:click.outside="abierto = false" x-on:keydown.escape="abierto = false">

    <button type="button" x-on:click="abierto = ! abierto"
        class="relative flex h-9 w-9 items-center justify-center rounded-lg text-slate-500 transition-colors hover:bg-slate-100 hover:text-slate-900 dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-slate-100"
        title="Notificaciones">
        <span class="sr-only">Notificaciones{{ $sinLeer ? ' ('.$sinLeer.' sin leer)' : '' }}</span>
        <i class="ri-notification-3-line text-lg"></i>
        @if ($sinLeer)
            <span class="absolute right-1 top-1 flex h-4 min-w-4 items-center justify-center rounded-full bg-indigo-600 px-1 text-[10px] font-semibold leading-none text-white ring-2 ring-white dark:ring-slate-900">
                {{ $sinLeer > 9 ? '9+' : $sinLeer }}
            </span>
        @endif
    </button>

    <div x-show="abierto" x-cloak x-transition.origin.top.right
        class="fixed inset-x-4 top-16 z-50 overflow-hidden rounded-lg border border-slate-200 bg-white shadow-[0_10px_15px_-3px_rgba(15,23,42,0.08),0_4px_6px_-4px_rgba(15,23,42,0.04)] sm:absolute sm:inset-x-auto sm:right-0 sm:top-11 sm:w-96 dark:border-slate-700 dark:bg-slate-800">
        <div class="flex items-center justify-between border-b border-slate-100 px-4 py-3 dark:border-slate-700">
            <p class="text-sm font-semibold text-slate-900 dark:text-slate-100">Notificaciones</p>
            @if ($sinLeer)
                <button type="button" wire:click="marcarTodas"
                    class="inline-flex items-center gap-1 text-xs font-medium text-indigo-600 hover:text-indigo-700 dark:text-indigo-400">
                    <i class="ri-check-double-line"></i> Marcar todas como leídas
                </button>
            @endif
        </div>

        @forelse ($avisos as $aviso)
            <button type="button" wire:click="abrir('{{ $aviso->id }}')" wire:key="aviso-{{ $aviso->id }}"
                class="flex w-full items-start gap-3 border-b border-slate-100 px-4 py-3 text-left transition-colors last:border-0 hover:bg-slate-50 dark:border-slate-700 dark:hover:bg-slate-700/50 {{ $aviso->read_at ? '' : 'bg-indigo-50/50 dark:bg-indigo-500/5' }}">
                <span class="mt-0.5 flex h-8 w-8 flex-none items-center justify-center rounded-lg {{ $aviso->read_at ? 'bg-slate-100 text-slate-500 dark:bg-slate-700 dark:text-slate-300' : 'bg-indigo-100 text-indigo-600 dark:bg-indigo-500/20 dark:text-indigo-300' }}">
                    <i class="{{ $aviso->data['icono'] ?? 'ri-notification-3-line' }}"></i>
                </span>
                <span class="min-w-0 flex-1">
                    <span class="block text-[13px] font-medium text-slate-900 dark:text-slate-100">{{ $aviso->data['titulo'] ?? 'Aviso' }}</span>
                    <span class="block truncate text-xs text-slate-500 dark:text-slate-400">{{ $aviso->data['texto'] ?? '' }}</span>
                    <span class="mt-0.5 block text-[11px] text-slate-400">{{ $aviso->created_at->diffForHumans() }}</span>
                </span>
                @unless ($aviso->read_at)
                    <span class="mt-2 h-2 w-2 flex-none rounded-full bg-indigo-600" aria-label="Sin leer"></span>
                @endunless
            </button>
        @empty
            <div class="px-4 py-10 text-center">
                <i class="ri-notification-off-line text-2xl text-slate-300 dark:text-slate-600"></i>
                <p class="mt-2 text-sm text-slate-500 dark:text-slate-400">No tienes notificaciones.</p>
                <p class="mt-1 text-xs text-slate-400">Aquí llegan las notas de revisión, las construcciones y los proyectos a los que te agregan.</p>
            </div>
        @endforelse
    </div>
</div>
