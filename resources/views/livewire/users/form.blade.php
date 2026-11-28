{{--
    Nuevo / editar usuario (diseño «Creador Studio», como el modal de proyecto).
    Sin selectores de WireUI dentro del modal: el rol va en tarjetas y los
    proyectos en una lista de casillas (ver REDISENO-RESTRICCIONES.md).
--}}
@php
    $control = 'w-full rounded-lg border border-slate-200 bg-white text-sm text-slate-900 placeholder:text-slate-400 transition-shadow focus:border-indigo-600 focus:ring-[3px] focus:ring-indigo-600/15 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100';
    $iconosRol = ['admin' => 'ri-shield-user-line', 'creador' => 'ri-quill-pen-line'];
@endphp
<div>
    <x-studio.modal wire:model="abierto" ancho="3xl"
        :titulo="$userId ? 'Editar usuario' : 'Nuevo usuario'"
        :subtitulo="$userId
            ? 'Los cambios de rol y de proyectos se aplican de inmediato.'
            : 'Quién entra al portal y qué puede ver. El registro público está cerrado: las cuentas se crean aquí.'">

        <div class="space-y-8">
            <x-studio.seccion letra="A" titulo="La cuenta" descripcion="Con estos datos inicia sesión.">
                <div class="grid gap-5 sm:grid-cols-2">
                    <x-studio.campo etiqueta="Nombre" modelo="name" requerido icono="ri-user-line" placeholder="Ej. Ana López" autocomplete="off" />

                    <x-studio.campo etiqueta="Correo" modelo="email" requerido tipo="email" icono="ri-mail-line" placeholder="nombre@empresa.com" autocomplete="off" />
                </div>

                {{-- Al dar de alta, lo normal es invitar: la persona elige su propia contraseña. --}}
                @if (! $userId)
                    <label class="flex cursor-pointer items-start gap-3 rounded-lg border-[1.5px] border-slate-200 p-3.5 transition-colors hover:bg-slate-50 dark:border-slate-700 dark:hover:bg-slate-800/60">
                        <input type="checkbox" wire:model.live="invitar"
                            class="mt-0.5 h-4 w-4 rounded border-[1.5px] border-slate-300 text-indigo-600 focus:ring-indigo-500">
                        <span class="min-w-0">
                            <span class="block text-[13px] font-medium text-slate-900 dark:text-slate-100">Enviar invitación por correo</span>
                            <span class="block text-xs text-slate-500 dark:text-slate-400">
                                Recibe un enlace para elegir su contraseña. Nadie más la conoce, ni siquiera tú.
                            </span>
                        </span>
                    </label>
                @endif

                <div @if (! $userId && $invitar) class="hidden" @endif>
                <x-studio.campo etiqueta="Contraseña" modelo="password" :requerido="! $userId && ! $invitar"
                    :ayuda="$userId ? 'Escríbela solo si quieres asignarle una nueva.' : 'Mínimo 8 caracteres. Compártela por un medio seguro.'">
                    <div class="relative" x-data="{ ver: false }">
                        <i class="ri-lock-line pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400"></i>
                        <input x-bind:type="ver ? 'text' : 'password'" type="password" wire:model="password" autocomplete="new-password"
                            placeholder="{{ $userId ? 'Dejar vacío para no cambiarla' : 'Mínimo 8 caracteres' }}"
                            class="{{ $control }} h-11 pl-10 pr-11 @error('password') !border-red-500 @enderror">
                        <button type="button" x-on:click="ver = ! ver" x-bind:title="ver ? 'Ocultar contraseña' : 'Mostrar contraseña'"
                            class="absolute right-1.5 top-1/2 flex h-8 w-8 -translate-y-1/2 items-center justify-center rounded-md text-slate-400 transition-colors hover:bg-slate-100 hover:text-slate-700 dark:hover:bg-slate-800 dark:hover:text-slate-200">
                            <span class="sr-only">Mostrar u ocultar contraseña</span>
                            <i class="text-base" x-bind:class="ver ? 'ri-eye-off-line' : 'ri-eye-line'"></i>
                        </button>
                    </div>
                </x-studio.campo>
                </div>
            </x-studio.seccion>

            <x-studio.seccion letra="B" titulo="Qué puede hacer">
                <div class="grid gap-3 sm:grid-cols-2" role="radiogroup" aria-label="Rol">
                    @foreach ($roles as $opcion)
                        <label wire:key="rol-{{ $opcion['id'] }}" @class([
                            'flex cursor-pointer items-start gap-3 rounded-lg border p-3.5 transition-colors has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-indigo-500',
                            'border-indigo-500 bg-indigo-50 dark:border-indigo-400 dark:bg-indigo-500/10' => $rol === $opcion['id'],
                            'border-slate-200 bg-white hover:border-slate-300 dark:border-slate-700 dark:bg-slate-900 dark:hover:border-slate-600' => $rol !== $opcion['id'],
                        ])>
                            <input type="radio" value="{{ $opcion['id'] }}" wire:model.live="rol" class="sr-only">
                            <span @class([
                                'flex h-9 w-9 flex-none items-center justify-center rounded-lg',
                                'bg-indigo-600 text-white' => $rol === $opcion['id'],
                                'bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-400' => $rol !== $opcion['id'],
                            ])>
                                <i class="{{ $iconosRol[$opcion['id']] ?? 'ri-user-line' }} text-lg"></i>
                            </span>
                            <span class="min-w-0">
                                <span class="block text-[13px] font-semibold text-slate-900 dark:text-slate-100">{{ $opcion['name'] }}</span>
                                <span class="block text-xs text-slate-500 dark:text-slate-400">{{ $opcion['description'] }}</span>
                            </span>
                        </label>
                    @endforeach
                </div>
                @error('rol') <p class="text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
            </x-studio.seccion>

            <x-studio.seccion letra="C" titulo="Proyectos asignados"
                :descripcion="$rol === 'admin' ? null : 'Solo verá y editará el contenido de los proyectos que marques.'">
                @if ($rol === 'admin')
                    <div class="flex items-start gap-3 rounded-lg border border-indigo-100 bg-indigo-50/70 px-4 py-3 text-[13px] text-slate-700 dark:border-indigo-500/20 dark:bg-indigo-500/10 dark:text-slate-300">
                        <i class="ri-information-line mt-0.5 text-base text-indigo-600 dark:text-indigo-300"></i>
                        <p>Un administrador tiene acceso a todos los clientes y proyectos. No hace falta asignarle ninguno.</p>
                    </div>
                @else
                    <div x-data="{ filtro: '' }" class="space-y-2">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            @if (count($listaProyectos) > 6)
                                <div class="relative min-w-0 flex-1 sm:max-w-xs">
                                    <i class="ri-search-line pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-slate-400"></i>
                                    <input type="search" x-model="filtro" placeholder="Buscar proyecto o cliente…" aria-label="Buscar proyecto"
                                        class="{{ $control }} h-9 pl-9 pr-3">
                                </div>
                            @endif
                            <span class="inline-flex h-6 items-center rounded-full bg-slate-100 px-2.5 text-xs font-medium tabular-nums text-slate-600 dark:bg-slate-800 dark:text-slate-400">
                                {{ count($proyectos) }} de {{ count($listaProyectos) }} {{ count($proyectos) === 1 ? 'elegido' : 'elegidos' }}
                            </span>
                        </div>

                        <div class="max-h-64 divide-y divide-slate-100 overflow-y-auto rounded-lg border border-slate-200 dark:divide-slate-800 dark:border-slate-700">
                            @forelse ($listaProyectos as $proyecto)
                                <label wire:key="proyecto-{{ $proyecto['id'] }}"
                                    x-show="filtro === '' || @js(Str::lower(Str::ascii($proyecto['name'].' '.$proyecto['description']))).includes(filtro.toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, ''))"
                                    class="flex cursor-pointer items-center gap-3 px-3.5 py-2.5 hover:bg-slate-50 dark:hover:bg-slate-800/60">
                                    <input type="checkbox" wire:model.live="proyectos" value="{{ $proyecto['id'] }}"
                                        class="h-4 w-4 rounded border-[1.5px] border-slate-300 text-indigo-600 focus:ring-indigo-500">
                                    <span class="min-w-0">
                                        <span class="block truncate text-[13px] font-medium text-slate-900 dark:text-slate-100">{{ $proyecto['name'] }}</span>
                                        <span class="block truncate text-xs text-slate-500 dark:text-slate-400">{{ $proyecto['description'] }}</span>
                                    </span>
                                </label>
                            @empty
                                <p class="px-3.5 py-6 text-center text-xs text-slate-500">Todavía no hay proyectos para asignar.</p>
                            @endforelse
                        </div>
                        @error('proyectos') <p class="text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                    </div>
                @endif
            </x-studio.seccion>
        </div>

        <x-slot name="pie">
            <p class="mr-auto text-[13px] text-red-600 dark:text-red-400">
                @if ($errors->any())
                    <i class="ri-error-warning-line"></i> Revisa lo marcado en rojo.
                @endif
            </p>
            <button type="button" x-on:click="close"
                class="inline-flex h-10 items-center rounded-lg border border-slate-200 bg-white px-4 text-sm font-medium text-slate-900 transition-colors hover:border-slate-300 hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100 dark:hover:bg-slate-800">
                Cancelar
            </button>
            <button type="button" wire:click="guardar" wire:loading.attr="disabled" wire:target="guardar"
                class="inline-flex h-10 items-center gap-2 rounded-lg bg-indigo-600 px-4 text-sm font-medium text-white shadow-sm transition-colors hover:bg-indigo-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2 disabled:opacity-60 dark:focus-visible:ring-offset-slate-900">
                <i class="ri-loader-4-line animate-spin" wire:loading wire:target="guardar"></i>
                <i class="ri-check-line" wire:loading.remove wire:target="guardar"></i>
                {{ $userId ? 'Guardar cambios' : 'Crear usuario' }}
            </button>
        </x-slot>
    </x-studio.modal>
</div>
