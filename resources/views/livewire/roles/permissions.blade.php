{{--
    Roles y permisos. Editorial Sand (fase 6.7.2): solo tokens --ui-*, tarjetas
    de opción como el formulario de Usuarios, casillas .ui-check, avisos
    .ui-aviso y tooltips data-tip (R-58). La lógica no cambia: cada casilla es
    un permiso que consultan las políticas, y los 16 permisos son los de
    PermisosDelSistema.

    La cuenta Super Admin se muestra aparte, como cuenta protegida y de solo
    lectura: no es un rol elegible, no entra en la matriz y no tiene controles.
--}}
@php
    $soloLectura = $this->soloLectura();
    $hayCambios = $this->hayCambios();
    $total = count(App\Support\PermisosDelSistema::todos());
    $marcadosTotal = count(array_intersect($permisos, App\Support\PermisosDelSistema::todos()));
    $nombreVisible = fn (string $nombre) => Str::ucfirst(str_replace('-', ' ', $nombre));

    // Roles del sistema: nombre, icono y qué significan (T-53: todos los que
    // entran al panel ven todos los clientes y proyectos; las casillas deciden
    // qué pueden hacer).
    $rolesDelSistema = [
        'admin' => ['Administrador', 'ri-shield-user-line', 'Acceso total a la administración. Sus permisos no se editan.'],
        'creador' => ['Creador de contenido', 'ri-quill-pen-line', 'Trabaja en todos los proyectos con lo que marques aquí.'],
    ];
    $iconosModulo = ['clientes' => 'ri-building-line', 'proyectos' => 'ri-folder-2-line', 'contenido' => 'ri-file-text-line'];
    $iconosEspecial = [
        'documentos.previsualizar' => 'ri-eye-line',
        'construcciones.generar' => 'ri-rocket-line',
        'construcciones.descargar' => 'ri-download-2-line',
        'proyectos.importar' => 'ri-folder-upload-line',
    ];

    // Tarjetas de opción (mismo patrón que el formulario de Usuarios, 6.7.1).
    $tarjetaOpcion = 'flex items-start gap-3 rounded-ui border p-4 transition-colors duration-ui-state has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-ui-primary';
    $tarjetaElegida = 'border-ui-primary bg-ui-primary-soft';
    $tarjetaLibre = 'border-ui-border bg-ui-surface hover:border-ui-border-strong';
@endphp
<div class="min-w-0 space-y-6">
    {{-- Encabezado de módulo: headline-lg (R-36) y acciones --}}
    <header class="flex flex-col justify-between gap-4 md:flex-row md:items-end">
        <div class="space-y-1">
            <div class="flex flex-wrap items-center gap-2">
                <h1 class="text-ui-headline-lg text-ui-on-background">Roles y permisos</h1>
                <span class="ui-insignia tabular-nums">{{ count($roles) }} {{ count($roles) === 1 ? 'rol' : 'roles' }}</span>
            </div>
            <p class="text-ui-body-md text-ui-on-surface-muted">Define qué puede ver y hacer cada rol en cada módulo.</p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            @if ($hayCambios)
                <span class="ui-insignia ui-insignia-aviso" role="status">
                    <i class="ri-edit-circle-line" aria-hidden="true"></i>
                    Cambios sin guardar
                </span>
            @endif
            @unless ($soloLectura)
                <x-button type="button" variante="terciario" icono="ri-magic-line" etiqueta="Valores sugeridos"
                    wire:click="restablecer" />
            @endunless
            @if ($this->sePuedeBorrar())
                <x-button type="button" variante="secundario" icono="ri-delete-bin-line" etiqueta="Eliminar rol"
                    wire:click="confirmarEliminacion" />
            @endif
            <x-button type="button" variante="primario" icono="ri-check-line" etiqueta="Guardar permisos"
                cargando="guardar" wire:click="guardar" :disabled="$soloLectura" />
        </div>
    </header>

    {{-- Rol que se edita: tarjetas de opción --}}
    <section aria-labelledby="roles-titulo" class="space-y-3">
        <h2 id="roles-titulo" class="sr-only">Rol que se edita</h2>
        <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3" role="radiogroup" aria-labelledby="roles-titulo">
            @foreach ($roles as $nombre)
                @php
                    [$etiqueta, $icono, $resumen] = $rolesDelSistema[$nombre] ?? [$nombreVisible($nombre), 'ri-user-settings-line', 'Rol personalizado: lo que marques aquí.'];
                    $delSistema = isset($rolesDelSistema[$nombre]);
                    $elegido = $rol === $nombre;
                    $personas = (int) ($personasPorRol[$nombre] ?? 0);
                @endphp
                <label wire:key="rol-{{ $nombre }}" @class([$tarjetaOpcion, 'cursor-pointer', $elegido ? $tarjetaElegida : $tarjetaLibre])>
                    <input type="radio" value="{{ $nombre }}" wire:model.live="rol" class="sr-only">
                    <span @class([
                        'flex h-9 w-9 flex-none items-center justify-center rounded-ui',
                        'bg-ui-primary text-ui-on-primary' => $elegido,
                        'bg-ui-surface-secondary text-ui-on-surface-muted' => ! $elegido,
                    ]) aria-hidden="true">
                        <i class="{{ $icono }} text-lg"></i>
                    </span>
                    <span class="min-w-0 flex-1 space-y-1">
                        <span class="flex flex-wrap items-center gap-x-2 gap-y-1">
                            <span class="text-ui-label-lg text-ui-on-surface">{{ $etiqueta }}</span>
                            <span class="ui-etiqueta">{{ $delSistema ? 'Del sistema' : 'Personalizado' }}</span>
                        </span>
                        <span class="block text-ui-body-sm text-ui-on-surface-muted">{{ $resumen }}</span>
                        <span class="flex items-center gap-1 text-ui-label-md text-ui-on-surface-muted">
                            <i class="ri-user-line" aria-hidden="true"></i>
                            {{ $personas }} {{ $personas === 1 ? 'persona' : 'personas' }}
                        </span>
                    </span>
                    @if ($elegido)
                        <i class="ri-checkbox-circle-fill flex-none text-lg text-ui-primary-text" aria-hidden="true"></i>
                    @endif
                </label>
            @endforeach

            {{-- La misma tarjeta, en hueco --}}
            <button type="button" wire:click="abrirNuevo" @class([
                'flex items-center gap-3 rounded-ui border border-dashed p-4 text-left transition-colors duration-ui-state focus:outline-none focus-visible:ring-2 focus-visible:ring-ui-primary',
                'border-ui-primary bg-ui-primary-soft' => $creando,
                'border-ui-border-strong hover:bg-ui-surface-secondary' => ! $creando,
            ]) aria-expanded="{{ $creando ? 'true' : 'false' }}" aria-controls="nuevo-rol">
                <span class="flex h-9 w-9 flex-none items-center justify-center rounded-ui bg-ui-surface-secondary text-ui-on-surface-muted" aria-hidden="true">
                    <i class="ri-add-line text-lg"></i>
                </span>
                <span class="min-w-0">
                    <span class="block text-ui-label-lg text-ui-on-surface">Nuevo rol</span>
                    <span class="block text-ui-body-sm text-ui-on-surface-muted">Para quien no encaja en los de arriba.</span>
                </span>
            </button>
        </div>

        {{-- Super Admin: cuenta protegida, informativa y sin controles --}}
        <div class="flex items-start gap-3 rounded-ui border border-ui-border bg-ui-surface-secondary p-4" aria-labelledby="super-admin-titulo" role="group">
            <span class="ui-icono-caja ui-icono-caja-md" aria-hidden="true"><i class="ri-shield-star-line"></i></span>
            <div class="min-w-0 flex-1 space-y-1">
                <div class="flex flex-wrap items-center gap-2">
                    <h3 id="super-admin-titulo" class="font-ui-display text-ui-title-md text-ui-on-surface">{{ App\Support\CuentaProtegida::NOMBRE }}</h3>
                    <span class="ui-insignia ui-insignia-marca">
                        <i class="ri-lock-line" aria-hidden="true"></i>
                        Cuenta protegida del sistema
                    </span>
                    <span tabindex="0" role="img" aria-label="Cuenta protegida del sistema" data-tip="Cuenta protegida del sistema"
                        class="inline-flex h-6 w-6 items-center justify-center rounded-ui-sm text-ui-primary-text focus:outline-none focus-visible:ring-2 focus-visible:ring-ui-primary">
                        <i class="ri-information-line text-sm" aria-hidden="true"></i>
                    </span>
                </div>
                <p class="text-ui-body-sm text-ui-on-surface-muted">
                    Es una cuenta, no un rol que se asigne. Tiene acceso a toda la administración, cuenta también como administrador
                    y no aparece en la matriz: sus permisos no se editan desde aquí. Se crea y se recupera desde la consola del servidor.
                </p>
                <p class="flex flex-wrap items-center gap-1.5 text-ui-label-md text-ui-on-surface">
                    <i class="ri-user-star-line text-ui-on-surface-muted" aria-hidden="true"></i>
                    @if ($cuentaProtegida)
                        <span>{{ $cuentaProtegida->name }}</span>
                        <span class="text-ui-on-surface-muted">· {{ $cuentaProtegida->email }}</span>
                    @else
                        <span class="text-ui-on-surface-muted">Todavía no hay una cuenta Super Admin.</span>
                    @endif
                </p>
            </div>
        </div>
    </section>

    @if ($creando)
        <section id="nuevo-rol" class="ui-tarjeta space-y-4 p-4 sm:p-5" aria-labelledby="nuevo-rol-titulo">
            <div class="flex items-center gap-2">
                <span class="ui-icono-caja" aria-hidden="true"><i class="ri-user-add-line"></i></span>
                <h2 id="nuevo-rol-titulo" class="text-ui-title-md text-ui-on-surface">Un rol nuevo</h2>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <x-studio.campo etiqueta="Cómo se llama" modelo="nombreNuevo" id="nuevo-rol-nombre" requerido
                    maxlength="40" placeholder="Revisor" autocomplete="off"
                    ayuda="Se guarda en minúsculas y sin espacios, como «admin» y «creador»." />

                <x-studio.campo etiqueta="Empieza con" id="nuevo-rol-partida" ayuda="Es solo el punto de partida: después ajustas las casillas una por una.">
                    <select id="nuevo-rol-partida" wire:model="partirDe" class="ui-control">
                        <option value="_consulta">Solo lectura: ver sin poder cambiar nada</option>
                        <option value="_blanco">En blanco: sin ningún permiso</option>
                        @foreach ($rolesCopiables as $copiable)
                            <option value="{{ $copiable }}">Una copia de «{{ $nombreVisible($copiable) }}»</option>
                        @endforeach
                    </select>
                </x-studio.campo>
            </div>

            <div class="flex flex-wrap gap-2">
                <x-button type="button" variante="primario" icono="ri-add-line" etiqueta="Crear rol"
                    cargando="crear" wire:click="crear" />
                <x-button type="button" variante="secundario" etiqueta="Cancelar" wire:click="cancelarNuevo" />
            </div>
        </section>
    @endif

    @if ($soloLectura)
        <div class="ui-aviso ui-aviso-info" role="note">
            <i class="ri-lock-line" aria-hidden="true"></i>
            <p>
                El administrador puede todo y no se edita desde aquí: si se le pudiera quitar algo,
                un administrador podría dejarse fuera del sistema sin manera de volver a entrar.
                Para limitar a alguien, dale otro rol y ajusta ese; si ninguno encaja, crea uno nuevo.
            </p>
        </div>
    @endif

    {{-- Permisos por módulo --}}
    <section class="ui-tarjeta overflow-hidden" aria-labelledby="matriz-titulo">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-ui-border px-4 py-4 sm:px-5">
            <div class="space-y-0.5">
                <h2 id="matriz-titulo" class="text-ui-headline-md text-ui-on-surface">Permisos por módulo</h2>
                <p class="text-ui-body-sm text-ui-on-surface-muted">
                    {{ $soloLectura ? 'Solo lectura: el administrador tiene todos los permisos.' : 'Da clic en el nombre de un módulo para marcar o desmarcar toda la fila.' }}
                </p>
            </div>
            <span class="ui-insignia font-ui-mono tabular-nums" role="status">
                <i class="ri-checkbox-multiple-line" aria-hidden="true"></i>
                {{ $marcadosTotal }} de {{ $total }} permisos
            </span>
        </div>

        <div class="barra-discreta sm:overflow-x-auto">
            <table class="w-full max-sm:block sm:min-w-[36rem]">
                <caption class="sr-only">Permisos del rol por módulo y acción</caption>
                <thead class="max-sm:hidden">
                    <tr class="bg-ui-surface-secondary">
                        <th scope="col" class="px-4 py-2.5 text-left text-ui-label-sm uppercase text-ui-on-surface-muted sm:px-5">Módulo</th>
                        @foreach ($acciones as $etiqueta)
                            <th scope="col" class="w-20 px-2 py-2.5 text-center text-ui-label-sm uppercase text-ui-on-surface-muted">{{ $etiqueta }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-ui-border max-sm:block">
                    @foreach ($modulos as $modulo => $datos)
                        @php
                            $marcados = count(array_filter(array_keys($acciones), fn ($a) => in_array("{$modulo}.{$a}", $permisos, true)));
                            $completo = $marcados === count($acciones);
                        @endphp
                        <tr wire:key="modulo-{{ $modulo }}" class="transition-colors duration-ui-state hover:bg-ui-surface-secondary/50 max-sm:grid max-sm:grid-cols-4 max-sm:pb-3">
                            <th scope="row" class="px-4 py-3 text-left font-normal max-sm:col-span-4 sm:px-5">
                                <button type="button" wire:click="alternarModulo('{{ $modulo }}')" @disabled($soloLectura)
                                    @unless ($soloLectura) data-tip="Marcar o desmarcar toda la fila" @endunless
                                    class="group flex items-start gap-3 rounded-ui-sm text-left focus:outline-none focus-visible:ring-2 focus-visible:ring-ui-primary focus-visible:ring-offset-2 focus-visible:ring-offset-ui-surface disabled:cursor-default">
                                    <span class="ui-icono-caja ui-icono-caja-md transition-colors duration-ui-state group-enabled:group-hover:bg-ui-primary-soft" aria-hidden="true">
                                        <i class="{{ $iconosModulo[$modulo] ?? 'ri-apps-line' }}"></i>
                                    </span>
                                    <span class="min-w-0 space-y-0.5">
                                        <span class="flex flex-wrap items-center gap-2">
                                            <span class="text-ui-title-sm text-ui-on-surface group-enabled:group-hover:text-ui-primary-text">{{ $datos['etiqueta'] }}</span>
                                            <span @class(['ui-insignia tabular-nums', 'ui-insignia-marca' => $completo])>
                                                <i class="{{ $completo ? 'ri-checkbox-circle-line' : ($marcados === 0 ? 'ri-checkbox-blank-circle-line' : 'ri-indeterminate-circle-line') }}" aria-hidden="true"></i>
                                                {{ $marcados }} de {{ count($acciones) }}
                                            </span>
                                        </span>
                                        <span class="block text-ui-body-sm text-ui-on-surface-muted">{{ $datos['ayuda'] }}</span>
                                        @unless ($soloLectura)
                                            <span class="sr-only">Marcar o desmarcar toda la fila</span>
                                        @endunless
                                    </span>
                                </button>
                            </th>

                            @foreach ($acciones as $accion => $etiqueta)
                                <td class="px-2 py-3 text-center max-sm:py-1">
                                    <span class="mb-1.5 block text-ui-label-sm uppercase text-ui-on-surface-muted sm:hidden" aria-hidden="true">{{ $etiqueta }}</span>
                                    <input type="checkbox" value="{{ $modulo }}.{{ $accion }}" wire:model.live="permisos" @disabled($soloLectura)
                                        aria-label="{{ $etiqueta }} {{ mb_strtolower($datos['etiqueta']) }}" class="ui-check">
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    {{-- Permisos especiales --}}
    <section class="space-y-3" aria-labelledby="especiales-titulo">
        <h2 id="especiales-titulo" class="text-ui-headline-md text-ui-on-surface">Permisos especiales</h2>

        <div class="grid gap-3 md:grid-cols-2">
            @foreach ($especiales as $permiso => $etiqueta)
                @php $activo = in_array($permiso, $permisos, true); @endphp
                <label wire:key="especial-{{ $permiso }}" @class([
                    $tarjetaOpcion, 'items-center py-3',
                    'cursor-pointer' => ! $soloLectura,
                    $activo ? $tarjetaElegida : 'border-ui-border bg-ui-surface',
                    'hover:border-ui-border-strong' => ! $activo && ! $soloLectura,
                ])>
                    <input type="checkbox" value="{{ $permiso }}" wire:model.live="permisos" @disabled($soloLectura) class="ui-check">
                    <i @class([
                        ($iconosEspecial[$permiso] ?? 'ri-checkbox-line').' text-base',
                        'text-ui-primary-text' => $activo,
                        'text-ui-on-surface-muted' => ! $activo,
                    ]) aria-hidden="true"></i>
                    <span class="text-ui-label-lg text-ui-on-surface">{{ $etiqueta }}</span>
                </label>
            @endforeach
        </div>
    </section>

    {{-- T-53: la asignación de proyectos no limita el acceso --}}
    <p class="flex items-start gap-2 text-ui-body-sm text-ui-on-surface-muted">
        <i class="ri-information-line mt-px text-base" aria-hidden="true"></i>
        <span>
            Quien entra al panel ve todos los clientes y proyectos; estas casillas deciden qué puede hacer con ellos.
            Asignar un proyecto a un creador indica quién está a cargo y quién recibe sus avisos (notas de revisión y construcciones).
        </span>
    </p>
</div>
