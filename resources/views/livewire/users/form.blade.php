{{--
    Nuevo / editar usuario. Editorial Sand (fase 6.7.1): el mismo marco que
    los modales de clientes y proyectos (x-studio.modal, x-studio.seccion,
    x-studio.campo), controles ui-control / ui-check, tarjetas de opción en
    primary-soft y avisos ui-aviso. Campos, valores, validaciones, métodos de
    Livewire, invitación y contraseñas, sin cambios.

    Sin selectores de WireUI dentro del modal: el rol va en tarjetas y los
    proyectos en una lista de casillas (ver REDISENO-RESTRICCIONES.md).
--}}
@php
    $iconosRol = ['admin' => 'ri-shield-user-line', 'creador' => 'ri-quill-pen-line'];
    // Tarjeta de opción (rol, invitación): la elegida en primary-soft, como en Proyectos.
    $tarjetaOpcion = 'flex cursor-pointer items-start gap-3 rounded-ui border p-3.5 transition-colors duration-ui-state has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-ui-primary';
    $tarjetaElegida = 'border-ui-primary bg-ui-primary-soft';
    $tarjetaLibre = 'border-ui-border bg-ui-surface hover:border-ui-border-strong';
@endphp
<div>
    <x-studio.modal wire:model="abierto" ancho="3xl"
        :titulo="$userId ? 'Editar usuario' : 'Nuevo usuario'"
        :subtitulo="$protegida
            ? 'Cuenta protegida: aquí solo cambian el nombre y el correo.'
            : ($userId
            ? 'Los cambios de rol y de proyectos se aplican de inmediato.'
            : 'Quién entra al portal y qué puede ver. El registro público está cerrado: las cuentas se crean aquí.')">

        <div class="space-y-8">
            <x-studio.seccion letra="A" titulo="La cuenta" descripcion="Con estos datos inicia sesión.">
                <div class="grid gap-5 sm:grid-cols-2">
                    <x-studio.campo etiqueta="Nombre" modelo="name" requerido icono="ri-user-line" placeholder="Ej. Ana López" autocomplete="off" />

                    <x-studio.campo etiqueta="Correo" modelo="email" requerido tipo="email" icono="ri-mail-line" placeholder="nombre@empresa.com" autocomplete="off" />
                </div>

                {{-- Al dar de alta, lo normal es invitar: la persona elige su propia contraseña. --}}
                @if (! $userId)
                    <label @class([$tarjetaOpcion, $invitar ? $tarjetaElegida : $tarjetaLibre])>
                        <input type="checkbox" wire:model.live="invitar" class="ui-check mt-0.5">
                        <span class="min-w-0">
                            <span class="block text-ui-label-lg text-ui-on-surface">Enviar invitación por correo</span>
                            <span class="block text-ui-body-sm text-ui-on-surface-muted">
                                Recibe un enlace para elegir su contraseña. Nadie más la conoce, ni siquiera tú.
                            </span>
                        </span>
                    </label>
                @endif

                {{-- La cuenta Super Admin cambia su contraseña en Perfil, no aquí (fase 6.7.1.1). --}}
                @if (! $protegida)
                <div @if (! $userId && $invitar) class="hidden" @endif>
                <x-studio.campo etiqueta="Contraseña" modelo="password" id="campo-password" :requerido="! $userId && ! $invitar"
                    :ayuda="match (true) {
                        ! $userId => 'Mínimo 8 caracteres. Es provisional: al entrar se le pedirá elegir la suya.',
                        $userId === auth()->id() => 'Escríbela solo si quieres cambiar la tuya.',
                        default => 'Escríbela solo si quieres asignarle una nueva. Será provisional: al entrar se le pedirá elegir la suya.',
                    }">
                    <div class="relative" x-data="{ ver: false }">
                        <i class="ri-lock-line pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-base text-ui-on-surface-muted" aria-hidden="true"></i>
                        <input x-bind:type="ver ? 'text' : 'password'" type="password" wire:model="password" autocomplete="new-password"
                            id="campo-password"
                            placeholder="{{ $userId ? 'Dejar vacío para no cambiarla' : 'Mínimo 8 caracteres' }}"
                            @error('password') aria-invalid="true" aria-describedby="campo-password-error" @enderror
                            class="ui-control ui-control-con-icono pr-11">
                        <button type="button" x-on:click="ver = ! ver" aria-controls="campo-password"
                            x-bind:aria-pressed="ver ? 'true' : 'false'"
                            data-tip="Mostrar contraseña" x-bind:data-tip="ver ? 'Ocultar contraseña' : 'Mostrar contraseña'"
                            class="ui-accion absolute right-1 top-1/2 -translate-y-1/2">
                            <span class="sr-only" x-text="ver ? 'Ocultar contraseña' : 'Mostrar contraseña'">Mostrar contraseña</span>
                            <i class="text-base" aria-hidden="true" x-bind:class="ver ? 'ri-eye-off-line' : 'ri-eye-line'"></i>
                        </button>
                    </div>
                </x-studio.campo>
                </div>
                @endif
            </x-studio.seccion>

            @if ($protegida)
            <x-studio.seccion letra="B" titulo="Qué puede hacer"
                descripcion="El rol decide qué partes del portal ve y qué puede cambiar.">
                <div class="ui-aviso ui-aviso-info" role="note">
                    <i class="ri-shield-star-line" aria-hidden="true"></i>
                    <div class="space-y-1">
                        <p class="font-medium">Cuenta protegida del sistema.</p>
                        <p>El rol {{ App\Support\CuentaProtegida::NOMBRE }} no puede modificarse ni eliminarse desde el portal. Tiene acceso a toda la administración.</p>
                        <p>La contraseña se cambia desde Perfil.</p>
                    </div>
                </div>
            </x-studio.seccion>
            @else
            <x-studio.seccion letra="B" titulo="Qué puede hacer"
                descripcion="El rol decide qué partes del portal ve y qué puede cambiar.">
                <div class="grid gap-3 sm:grid-cols-2" role="radiogroup" aria-label="Rol">
                    @foreach ($roles as $opcion)
                        <label wire:key="rol-{{ $opcion['id'] }}" @class([$tarjetaOpcion, $rol === $opcion['id'] ? $tarjetaElegida : $tarjetaLibre])>
                            <input type="radio" value="{{ $opcion['id'] }}" wire:model.live="rol" class="sr-only">
                            <span @class([
                                'flex h-9 w-9 flex-none items-center justify-center rounded-ui',
                                'bg-ui-primary text-ui-on-primary' => $rol === $opcion['id'],
                                'bg-ui-surface-secondary text-ui-on-surface-muted' => $rol !== $opcion['id'],
                            ]) aria-hidden="true">
                                <i class="{{ $iconosRol[$opcion['id']] ?? 'ri-user-settings-line' }} text-lg"></i>
                            </span>
                            <span class="min-w-0 flex-1">
                                <span class="block text-ui-label-lg text-ui-on-surface">{{ $opcion['name'] }}</span>
                                <span class="block text-ui-body-sm text-ui-on-surface-muted">{{ $opcion['description'] }}</span>
                            </span>
                            @if ($rol === $opcion['id'])
                                <i class="ri-checkbox-circle-fill flex-none text-lg text-ui-primary-text" aria-hidden="true"></i>
                            @endif
                        </label>
                    @endforeach
                </div>
                @error('rol') <p class="ui-error">{{ $message }}</p> @enderror
            </x-studio.seccion>

            <x-studio.seccion letra="C" titulo="Proyectos asignados"
                :descripcion="$rol === 'admin' ? null : 'Marca los proyectos de los que está a cargo: recibirá sus avisos. No limita lo que ve; eso lo deciden los permisos de su rol.'">
                @if ($rol === 'admin')
                    <div class="ui-aviso ui-aviso-info">
                        <i class="ri-information-line" aria-hidden="true"></i>
                        <p>Un administrador tiene acceso a todos los clientes y proyectos y recibe los avisos de todos. No hace falta asignarle ninguno.</p>
                    </div>
                @else
                    <div x-data="{ filtro: '' }" class="space-y-2">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            @if (count($listaProyectos) > 6)
                                <div class="relative min-w-0 flex-1 sm:max-w-xs">
                                    <i class="ri-search-line pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-base text-ui-on-surface-muted" aria-hidden="true"></i>
                                    <input type="search" x-model="filtro" placeholder="Buscar proyecto o cliente…" aria-label="Buscar proyecto"
                                        class="ui-control ui-control-con-icono ui-control-buscador">
                                </div>
                            @endif
                            <span class="ui-insignia tabular-nums" role="status">
                                {{ count($proyectos) }} de {{ count($listaProyectos) }} {{ count($proyectos) === 1 ? 'elegido' : 'elegidos' }}
                            </span>
                        </div>

                        <div class="barra-discreta max-h-64 divide-y divide-ui-border overflow-y-auto rounded-ui border border-ui-border"
                            role="group" aria-label="Proyectos asignados">
                            @forelse ($listaProyectos as $proyecto)
                                <label wire:key="proyecto-{{ $proyecto['id'] }}"
                                    x-show="filtro === '' || @js(Str::lower(Str::ascii($proyecto['name'].' '.$proyecto['description']))).includes(filtro.toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, ''))"
                                    @class([
                                        'flex cursor-pointer items-center gap-3 px-3.5 py-2.5 transition-colors duration-ui-state hover:bg-ui-surface-secondary',
                                        'bg-ui-primary-soft/60' => in_array($proyecto['id'], $proyectos),
                                    ])>
                                    <input type="checkbox" wire:model.live="proyectos" value="{{ $proyecto['id'] }}" class="ui-check">
                                    <span class="min-w-0">
                                        <span class="block truncate text-ui-label-lg text-ui-on-surface">{{ $proyecto['name'] }}</span>
                                        <span class="block truncate text-ui-body-sm text-ui-on-surface-muted">{{ $proyecto['description'] }}</span>
                                    </span>
                                </label>
                            @empty
                                <p class="ui-vacio">Todavía no hay proyectos para asignar.</p>
                            @endforelse
                        </div>
                        @error('proyectos') <p class="ui-error">{{ $message }}</p> @enderror
                    </div>
                @endif
            </x-studio.seccion>
            @endif
        </div>

        <x-slot name="pie">
            <p class="ui-error mr-auto" role="status">
                @if ($errors->any())
                    <i class="ri-error-warning-line" aria-hidden="true"></i> Revisa lo marcado en rojo.
                @endif
            </p>
            <x-button type="button" variante="secundario" etiqueta="Cancelar" x-on:click="close" />
            <x-button type="button" variante="primario" icono="ri-check-line" cargando="guardar"
                :etiqueta="$userId ? 'Guardar cambios' : 'Crear usuario'"
                wire:click="guardar" wire:loading.attr="disabled" wire:target="guardar" />
        </x-slot>
    </x-studio.modal>
</div>
