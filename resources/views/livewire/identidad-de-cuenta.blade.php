{{--
    Identidad de quien está dentro (fase 7.0, T-63). El marcado de cada lugar
    es el mismo que tenían el menú lateral (6.6.7), la barra superior (6.4) y
    Perfil (6.7.6); solo se movió aquí para poder redibujarlo al guardar.
    Livewire necesita una sola raíz: es un «display: contents», no cambia nada
    del diseño; es <span> en el botón de la cuenta para no meter un <div> ahí.
--}}
<{{ $lugar === 'boton' ? 'span' : 'div' }} class="contents" data-identidad-raiz="{{ $lugar }}">
@if ($lugar === 'lateral')
    <div data-identidad-cuenta="lateral">
        @if ($usuario)
            <a href="{{ route('profile.show') }}" data-tip="{{ $usuario->name }} · Perfil" data-tip-lado="right" data-tip-plegado
                class="flex items-center gap-3 rounded-ui-sm p-1.5 transition-colors duration-ui-state hover:bg-ui-surface-secondary focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-ui-primary lg:[.menu-plegado_&]:mx-auto lg:[.menu-plegado_&]:w-10 lg:[.menu-plegado_&]:justify-center lg:[.menu-plegado_&]:p-1">
                <x-avatar :usuario="$usuario" tamano="sm" />
                <span class="flex min-w-0 flex-col lg:[.menu-plegado_&]:sr-only">
                    <span class="flex items-center gap-1.5">
                        <span class="truncate text-ui-title-sm text-ui-on-surface" data-cuenta-nombre>{{ $usuario->name }}</span>
                        @if ($rol)
                            <span class="flex-none rounded-ui-xs bg-ui-primary-soft px-1.5 py-0.5 text-ui-label-sm uppercase text-ui-on-primary-soft">{{ $rol }}</span>
                        @endif
                    </span>
                    <span class="truncate text-ui-body-sm text-ui-on-surface-muted">{{ $usuario->email }}</span>
                </span>
            </a>
        @endif
    </div>
@elseif ($lugar === 'boton')
    {{-- Dentro del botón de la cuenta: el nombre va como texto oculto, así se actualiza con el resto --}}
    <span class="flex items-center gap-1" data-identidad-cuenta="boton">
        <span class="sr-only">Tu cuenta: <span data-cuenta-nombre>{{ $usuario?->name }}</span></span>
        <x-avatar :usuario="$usuario" tamano="xs" />
    </span>
@elseif ($lugar === 'menu')
    <div class="px-2.5 py-2" data-identidad-cuenta="menu">
        <p class="truncate text-ui-title-sm text-ui-on-surface" data-cuenta-nombre>{{ $usuario?->name }}</p>
        <p class="truncate text-ui-body-sm text-ui-on-surface-muted">{{ $usuario?->email }}</p>
    </div>
@else
    <div class="ui-tarjeta-interior flex items-center gap-3 p-3" data-identidad-cuenta="perfil">
        <x-avatar :usuario="$usuario" tamano="md" />
        <div class="min-w-0 flex-1">
            <div class="flex min-w-0 items-center gap-1.5">
                <span class="truncate text-ui-title-sm text-ui-on-surface" data-cuenta-nombre>{{ $usuario?->name }}</span>
                @if ($rol)
                    <span class="flex-none rounded-ui-xs bg-ui-primary-soft px-1.5 py-0.5 text-ui-label-sm uppercase text-ui-on-primary-soft">{{ $rol }}</span>
                @endif
            </div>
            <span class="block truncate text-ui-body-sm text-ui-on-surface-muted">{{ $usuario?->email }}</span>
        </div>
    </div>
@endif
</{{ $lugar === 'boton' ? 'span' : 'div' }}>
