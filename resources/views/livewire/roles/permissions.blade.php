{{--
    Roles y permisos (diseño «Creador Studio»). La lógica no cambia: cada
    casilla es un permiso que consultan las políticas.
--}}
@php
    $soloLectura = $this->soloLectura();
    $hayCambios = $this->hayCambios();
    $total = count(App\Support\PermisosDelSistema::todos());
    $nombresRol = ['admin' => ['Administrador', 'ri-shield-user-line', 'Puede todo, siempre.'], 'creador' => ['Creador de contenido', 'ri-quill-pen-line', 'Lo que marques aquí, en sus proyectos asignados.']];
    $iconosModulo = ['clientes' => 'ri-building-line', 'proyectos' => 'ri-folder-2-line', 'contenido' => 'ri-file-text-line', 'usuarios' => 'ri-team-line'];
    $iconosEspecial = [
        'documentos.previsualizar' => 'ri-eye-line',
        'construcciones.generar' => 'ri-rocket-line',
        'construcciones.descargar' => 'ri-download-2-line',
        'proyectos.importar' => 'ri-folder-upload-line',
        'configuracion.gestionar' => 'ri-settings-3-line',
        'roles.gestionar' => 'ri-shield-keyhole-line',
    ];
    $casilla = 'h-4 w-4 rounded border-[1.5px] border-slate-300 text-indigo-600 transition-colors focus:ring-indigo-500 disabled:cursor-not-allowed disabled:opacity-60 dark:border-slate-600';
@endphp
<div class="min-w-0 space-y-6">
    {{-- Encabezado --}}
    <header class="flex flex-col justify-between gap-4 md:flex-row md:items-center">
        <div class="space-y-1">
            <div class="flex flex-wrap items-center gap-2">
                <h1 class="text-[22px] font-semibold leading-7 tracking-tight text-slate-900 sm:text-[26px] sm:leading-[34px] dark:text-slate-50">Roles y permisos</h1>
                <span class="rounded-full bg-indigo-50 px-2.5 py-0.5 text-xs font-medium text-indigo-700 dark:bg-indigo-500/10 dark:text-indigo-300">{{ count($roles) }} {{ count($roles) === 1 ? 'rol' : 'roles' }}</span>
            </div>
            <p class="max-w-2xl text-sm text-slate-500 dark:text-slate-400">Define qué puede ver y hacer cada rol en cada módulo.</p>
        </div>

        <div class="flex flex-wrap items-center gap-2 self-start md:self-auto">
            @if ($hayCambios)
                <span class="inline-flex h-7 items-center gap-1.5 rounded-full bg-amber-50 px-2.5 text-xs font-semibold text-amber-700 dark:bg-amber-500/10 dark:text-amber-300">
                    <span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span> Cambios sin guardar
                </span>
            @endif
            @unless ($soloLectura)
                <button type="button" wire:click="restablecer"
                    class="inline-flex h-10 items-center gap-1.5 rounded-lg px-3 text-sm font-medium text-indigo-600 transition-colors hover:bg-indigo-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:text-indigo-400 dark:hover:bg-indigo-500/10">
                    <i class="ri-magic-line text-base"></i> Valores sugeridos
                </button>
            @endunless
            @if ($this->sePuedeBorrar())
                <button type="button" wire:click="confirmarEliminacion"
                    class="inline-flex h-10 items-center gap-1.5 rounded-lg px-3 text-sm font-medium text-red-600 transition-colors hover:bg-red-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-red-500 dark:text-red-400 dark:hover:bg-red-500/10">
                    <i class="ri-delete-bin-line text-base"></i> Eliminar rol
                </button>
            @endif
            <button type="button" wire:click="guardar" wire:loading.attr="disabled" wire:target="guardar" @disabled($soloLectura)
                class="inline-flex h-10 items-center gap-2 rounded-lg bg-indigo-600 px-4 text-sm font-medium text-white shadow-sm transition-colors hover:bg-indigo-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50 dark:focus-visible:ring-offset-slate-950">
                <i class="ri-loader-4-line animate-spin" wire:loading wire:target="guardar"></i>
                <i class="ri-check-line text-base" wire:loading.remove wire:target="guardar"></i>
                Guardar permisos
            </button>
        </div>
    </header>

    {{-- Rol: tarjetas en vez de lista desplegable --}}
    <section aria-label="Rol" class="grid gap-3 sm:grid-cols-2 lg:max-w-3xl">
        @foreach ($roles as $nombre)
            @php
                [$etiqueta, $icono, $resumen] = $nombresRol[$nombre] ?? [ucfirst($nombre), 'ri-user-line', ''];
                $elegido = $rol === $nombre;
                $personas = (int) ($personasPorRol[$nombre] ?? 0);
            @endphp
            <label wire:key="rol-{{ $nombre }}" @class([
                'flex cursor-pointer items-start gap-3 rounded-xl border p-4 transition-colors has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-indigo-500',
                'border-indigo-500 bg-indigo-50 dark:border-indigo-400 dark:bg-indigo-500/10' => $elegido,
                'border-slate-200 bg-white hover:border-slate-300 dark:border-slate-700 dark:bg-slate-900 dark:hover:border-slate-600' => ! $elegido,
            ])>
                <input type="radio" value="{{ $nombre }}" wire:model.live="rol" class="sr-only">
                <span @class([
                    'flex h-10 w-10 flex-none items-center justify-center rounded-lg',
                    'bg-indigo-600 text-white' => $elegido,
                    'bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-400' => ! $elegido,
                ])><i class="{{ $icono }} text-lg"></i></span>
                <span class="min-w-0 flex-1">
                    <span class="flex flex-wrap items-center gap-2">
                        <span class="text-sm font-semibold text-slate-900 dark:text-slate-100">{{ $etiqueta }}</span>
                        <span class="inline-flex h-5 items-center rounded-full bg-white/70 px-2 text-[11px] font-medium text-slate-600 ring-1 ring-inset ring-slate-200 dark:bg-slate-800 dark:text-slate-400 dark:ring-slate-700">
                            {{ $personas }} {{ $personas === 1 ? 'persona' : 'personas' }}
                        </span>
                    </span>
                    <span class="mt-0.5 block text-xs text-slate-500 dark:text-slate-400">{{ $resumen }}</span>
                </span>
            </label>
        @endforeach

        {{-- La misma tarjeta, en hueco --}}
        <button type="button" wire:click="abrirNuevo"
            class="flex items-center gap-3 rounded-xl border border-dashed border-slate-300 p-4 text-left transition-colors hover:border-indigo-400 hover:bg-indigo-50/40 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:border-slate-700 dark:hover:border-indigo-500 dark:hover:bg-indigo-500/5">
            <span class="flex h-10 w-10 flex-none items-center justify-center rounded-lg bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-400">
                <i class="ri-add-line text-lg"></i>
            </span>
            <span class="min-w-0">
                <span class="block text-sm font-semibold text-slate-900 dark:text-slate-100">Nuevo rol</span>
                <span class="mt-0.5 block text-xs text-slate-500 dark:text-slate-400">Para quien no encaja en los de arriba.</span>
            </span>
        </button>
    </section>

    @if ($creando)
        <section class="rounded-xl border border-indigo-200 bg-indigo-50/50 p-4 lg:max-w-3xl dark:border-indigo-500/30 dark:bg-indigo-500/5">
            <p class="mb-3 text-sm font-semibold text-slate-900 dark:text-slate-100">Un rol nuevo</p>

            <div class="grid gap-3 sm:grid-cols-2">
                <label class="block">
                    <span class="mb-1 block text-[13px] font-medium text-slate-700 dark:text-slate-300">Cómo se llama</span>
                    <input type="text" wire:model="nombreNuevo" maxlength="40" placeholder="Revisor"
                        class="h-10 w-full rounded-lg border border-slate-200 bg-white px-3 text-sm text-slate-900 transition-shadow focus:border-indigo-600 focus:ring-[3px] focus:ring-indigo-600/15 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
                    @error('nombreNuevo')
                        <span class="mt-1 block text-xs text-red-600 dark:text-red-400">{{ $message }}</span>
                    @enderror
                </label>

                <label class="block">
                    <span class="mb-1 block text-[13px] font-medium text-slate-700 dark:text-slate-300">Empieza con</span>
                    <select wire:model="partirDe"
                        class="h-10 w-full rounded-lg border border-slate-200 bg-white px-3 text-sm text-slate-900 transition-shadow focus:border-indigo-600 focus:ring-[3px] focus:ring-indigo-600/15 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
                        <option value="_consulta">Solo lectura: ver sin poder cambiar nada</option>
                        <option value="_blanco">En blanco: sin ningún permiso</option>
                        @foreach ($rolesCopiables as $copiable)
                            <option value="{{ $copiable }}">Una copia de «{{ $copiable }}»</option>
                        @endforeach
                    </select>
                </label>
            </div>

            <p class="mt-2 text-xs text-slate-500 dark:text-slate-400">
                El nombre se guarda en minúsculas y sin espacios, como «admin» y «creador». Lo que elijas
                aquí es solo el punto de partida: después ajustas las casillas una por una.
            </p>

            <div class="mt-3 flex flex-wrap gap-2">
                <button type="button" wire:click="crear" wire:loading.attr="disabled" wire:target="crear"
                    class="inline-flex h-10 items-center gap-2 rounded-lg bg-indigo-600 px-4 text-sm font-medium text-white shadow-sm transition-colors hover:bg-indigo-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 disabled:cursor-not-allowed disabled:opacity-50">
                    <i class="ri-loader-4-line animate-spin" wire:loading wire:target="crear"></i>
                    <i class="ri-add-line text-base" wire:loading.remove wire:target="crear"></i>
                    Crear rol
                </button>
                <button type="button" wire:click="cancelarNuevo"
                    class="inline-flex h-10 items-center rounded-lg border border-slate-200 bg-white px-4 text-sm font-medium text-slate-900 transition-colors hover:border-slate-300 hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100 dark:hover:bg-slate-800">
                    Cancelar
                </button>
            </div>
        </section>
    @endif

    @if ($soloLectura)
        <div class="flex gap-3 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3.5 text-[13px] text-amber-900 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-200">
            <i class="ri-lock-line text-lg leading-5 text-amber-600"></i>
            <p>
                El administrador puede todo y no se edita desde aquí: si se le pudiera quitar algo,
                un administrador podría dejarse fuera del sistema sin manera de volver a entrar.
                Para limitar a alguien, dale otro rol y ajusta ese; si ninguno encaja, crea uno nuevo.
            </p>
        </div>
    @endif

    {{-- Permisos por módulo --}}
    <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-[0_1px_2px_0_rgba(15,23,42,0.05)] dark:border-slate-800 dark:bg-slate-900">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 px-5 py-4 dark:border-slate-800">
            <div>
                <h2 class="text-base font-semibold tracking-tight text-slate-900 dark:text-slate-100">Permisos por módulo</h2>
                @unless ($soloLectura)
                    <p class="text-xs text-slate-500 dark:text-slate-400">Da clic en el nombre de un módulo para marcar o desmarcar toda la fila.</p>
                @endunless
            </div>
            <span class="inline-flex h-6 items-center rounded-full bg-slate-100 px-2.5 text-xs font-medium tabular-nums text-slate-600 dark:bg-slate-800 dark:text-slate-400">
                {{ count(array_intersect($permisos, App\Support\PermisosDelSistema::todos())) }} de {{ $total }} permisos
            </span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[40rem] text-sm">
                <thead>
                    <tr class="bg-slate-50 dark:bg-slate-800/60">
                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Módulo</th>
                        @foreach ($acciones as $etiqueta)
                            <th class="w-24 px-3 py-3 text-center text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">{{ $etiqueta }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    @foreach ($modulos as $modulo => $datos)
                        @php
                            $marcados = count(array_filter(array_keys($acciones), fn ($a) => in_array("{$modulo}.{$a}", $permisos, true)));
                        @endphp
                        <tr wire:key="modulo-{{ $modulo }}" class="transition-colors hover:bg-slate-50 dark:hover:bg-slate-800/40">
                            <td class="px-5 py-3.5">
                                <button type="button" wire:click="alternarModulo('{{ $modulo }}')" @disabled($soloLectura)
                                    class="group flex items-start gap-3 text-left disabled:cursor-default"
                                    title="{{ $soloLectura ? '' : 'Marcar o desmarcar toda la fila' }}">
                                    <span class="mt-0.5 flex h-8 w-8 flex-none items-center justify-center rounded-lg bg-slate-100 text-slate-500 transition-colors group-enabled:group-hover:bg-indigo-50 group-enabled:group-hover:text-indigo-600 dark:bg-slate-800 dark:text-slate-400">
                                        <i class="{{ $iconosModulo[$modulo] ?? 'ri-apps-line' }} text-base"></i>
                                    </span>
                                    <span class="min-w-0">
                                        <span class="flex items-center gap-2">
                                            <span class="font-medium text-slate-900 transition-colors group-enabled:group-hover:text-indigo-700 dark:text-slate-100 dark:group-enabled:group-hover:text-indigo-300">{{ $datos['etiqueta'] }}</span>
                                            <span @class([
                                                'text-[11px] font-medium tabular-nums',
                                                'text-green-600 dark:text-green-400' => $marcados === count($acciones),
                                                'text-slate-400' => $marcados < count($acciones),
                                            ])>{{ $marcados }}/{{ count($acciones) }}</span>
                                        </span>
                                        <span class="block text-xs text-slate-500 dark:text-slate-400">{{ $datos['ayuda'] }}</span>
                                    </span>
                                </button>
                            </td>

                            @foreach ($acciones as $accion => $etiqueta)
                                <td class="px-3 py-3.5 text-center">
                                    <input type="checkbox" value="{{ $modulo }}.{{ $accion }}" wire:model.live="permisos" @disabled($soloLectura)
                                        aria-label="{{ $etiqueta }} {{ mb_strtolower($datos['etiqueta']) }}" class="{{ $casilla }}">
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    {{-- Permisos especiales --}}
    <section class="space-y-3">
        <h2 class="text-base font-semibold tracking-tight text-slate-900 dark:text-slate-100">Permisos especiales</h2>

        <div class="grid gap-2.5 md:grid-cols-2">
            @foreach ($especiales as $permiso => $etiqueta)
                @php $activo = in_array($permiso, $permisos, true); @endphp
                <label wire:key="especial-{{ $permiso }}" @class([
                    'flex items-center gap-3 rounded-lg border px-4 py-3 transition-colors has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-indigo-500',
                    'cursor-pointer' => ! $soloLectura,
                    'border-indigo-200 bg-indigo-50/60 dark:border-indigo-500/30 dark:bg-indigo-500/10' => $activo,
                    'border-slate-200 bg-white hover:border-slate-300 dark:border-slate-700 dark:bg-slate-900 dark:hover:border-slate-600' => ! $activo,
                ])>
                    <input type="checkbox" value="{{ $permiso }}" wire:model.live="permisos" @disabled($soloLectura) class="{{ $casilla }}">
                    <i @class([
                        ($iconosEspecial[$permiso] ?? 'ri-checkbox-line').' text-base',
                        'text-indigo-600 dark:text-indigo-400' => $activo,
                        'text-slate-400' => ! $activo,
                    ])></i>
                    <span class="text-[13px] font-medium text-slate-800 dark:text-slate-200">{{ $etiqueta }}</span>
                </label>
            @endforeach
        </div>
    </section>

    <p class="flex items-start gap-2 text-xs text-slate-500 dark:text-slate-400">
        <i class="ri-information-line text-sm"></i>
        Un creador necesita además tener el proyecto asignado: el permiso dice qué puede hacer,
        la asignación dice sobre cuáles proyectos.
    </p>
</div>
