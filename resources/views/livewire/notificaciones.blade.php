{{-- Panel de notificaciones (Editorial Sand, fase 6.4.6). No confundir con los toasts de WireUI. --}}
<div class="relative" wire:poll.60s.visible x-data="{ abierto: false }"
    x-on:click.outside="abierto = false" x-on:keydown.escape="abierto = false">

    <button type="button" x-on:click="abierto = ! abierto"
        class="ui-btn ui-btn-terciario ui-btn-icono relative"
        :aria-expanded="abierto ? 'true' : 'false'"
        data-tip="Notificaciones" data-tip-lado="bottom">
        <span class="sr-only">Notificaciones{{ $sinLeer ? ' ('.$sinLeer.' sin leer)' : '' }}</span>
        <i class="ri-notification-3-line" aria-hidden="true"></i>
        @if ($sinLeer)
            <span class="absolute right-0.5 top-0.5 flex h-4 min-w-4 items-center justify-center rounded-full bg-ui-primary px-1 font-ui-mono text-ui-label-sm leading-none text-ui-on-primary ring-2 ring-ui-surface" aria-hidden="true">
                {{ $sinLeer > 9 ? '9+' : $sinLeer }}
            </span>
        @endif
    </button>

    <div x-show="abierto" x-cloak x-transition.origin.top.right
        class="ui-menu fixed inset-x-4 top-ui-topbar z-50 overflow-hidden p-0 sm:absolute sm:inset-x-auto sm:right-0 sm:top-11 sm:w-96">
        <div class="flex items-center justify-between border-b border-ui-border px-4 py-3">
            <p class="text-ui-title-sm text-ui-on-surface">Notificaciones</p>
            @if ($sinLeer)
                <button type="button" wire:click="marcarTodas"
                    class="inline-flex items-center gap-1 rounded-ui-xs text-ui-label-md text-ui-primary-text hover:underline focus:outline-none focus-visible:ring-2 focus-visible:ring-ui-primary">
                    <i class="ri-check-double-line" aria-hidden="true"></i> Marcar todas como leídas
                </button>
            @endif
        </div>

        @forelse ($avisos as $aviso)
            <button type="button" data-salida wire:click="abrir('{{ $aviso->id }}')" wire:key="aviso-{{ $aviso->id }}"
                class="flex w-full items-start gap-3 border-b border-ui-border px-4 py-3 text-left transition-colors duration-ui-state last:border-0 hover:bg-ui-surface-secondary focus:outline-none focus-visible:bg-ui-surface-secondary focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-ui-primary {{ $aviso->read_at ? '' : 'bg-ui-primary-soft/50' }}">
                <span class="mt-0.5 flex h-8 w-8 flex-none items-center justify-center rounded-ui-sm {{ $aviso->read_at ? 'bg-ui-surface-secondary text-ui-on-surface-muted' : 'bg-ui-primary-soft text-ui-on-primary-soft' }}" aria-hidden="true">
                    <i class="{{ $aviso->data['icono'] ?? 'ri-notification-3-line' }}"></i>
                </span>
                <span class="min-w-0 flex-1">
                    <span class="block text-ui-label-lg text-ui-on-surface">{{ $aviso->data['titulo'] ?? 'Aviso' }}</span>
                    <span class="block truncate text-ui-body-sm text-ui-on-surface-muted">{{ $aviso->data['texto'] ?? '' }}</span>
                    <span class="mt-0.5 block text-ui-label-md text-ui-on-surface-muted">{{ $aviso->created_at->diffForHumans() }}</span>
                </span>
                @unless ($aviso->read_at)
                    <span class="mt-2 h-2 w-2 flex-none rounded-full bg-ui-primary" aria-label="Sin leer"></span>
                @endunless
            </button>
        @empty
            <div class="px-4 py-10 text-center">
                <i class="ri-notification-off-line text-2xl text-ui-on-surface-muted" aria-hidden="true"></i>
                <p class="mt-2 text-ui-body-md text-ui-on-surface">No tienes notificaciones.</p>
                <p class="mt-1 text-ui-body-sm text-ui-on-surface-muted">Aquí llegan las notas de revisión, las construcciones y los proyectos a los que te agregan.</p>
            </div>
        @endforelse
    </div>
</div>
