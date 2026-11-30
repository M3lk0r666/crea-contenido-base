{{--
    Configuración (diseño «Creador Studio»).

    «Empresa» es la de siempre: mismos campos y la misma forma de guardar.
    «Correo (SMTP)» guarda en la tabla de ajustes y la aplica antes de cada
    envío, así que el buzón se cambia desde aquí sin tocar el servidor. La
    contraseña se guarda cifrada y nunca se devuelve a la pantalla.
--}}
@php
    $control = 'h-11 w-full rounded-lg border border-slate-200 bg-white px-3.5 text-sm text-slate-900 placeholder:text-slate-400 transition-shadow focus:border-indigo-600 focus:ring-[3px] focus:ring-indigo-600/15 disabled:cursor-not-allowed disabled:bg-slate-50 disabled:text-slate-400 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100 dark:disabled:bg-slate-800/60';
    $etiqueta = 'mb-1.5 block text-[13px] font-medium text-slate-900 dark:text-slate-200';
    $ayuda = 'mt-1.5 text-xs text-slate-500 dark:text-slate-400';
    $tarjeta = 'rounded-xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900';
    $primario = 'inline-flex h-10 items-center gap-2 rounded-lg bg-indigo-600 px-4 text-sm font-medium text-white shadow-sm transition-colors hover:bg-indigo-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50 dark:focus-visible:ring-offset-slate-950';
    $secundario = 'inline-flex h-10 items-center gap-2 rounded-lg border border-slate-200 bg-white px-4 text-sm font-medium text-slate-700 transition-colors hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 disabled:cursor-not-allowed disabled:opacity-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200 dark:hover:bg-slate-800';
    $pestanas = [
        'empresa' => ['Empresa', 'ri-building-line', 'Datos y logo'],
        'correo' => ['Correo (SMTP)', 'ri-mail-settings-line', 'Envío de avisos'],
    ];
@endphp
<div class="min-w-0 space-y-6"
    x-data="{
        pestana: window.location.hash === '#correo' ? 'correo' : 'empresa',
        ir(nombre) {
            this.pestana = nombre;
            history.replaceState(null, '', nombre === 'correo' ? '#correo' : window.location.pathname + window.location.search);
        },
    }">

    {{-- Encabezado --}}
    <header class="space-y-1">
        <h1 class="text-[22px] font-semibold leading-7 tracking-tight text-slate-900 sm:text-[26px] sm:leading-[34px] dark:text-slate-50">Configuración</h1>
        <p class="max-w-2xl text-sm text-slate-500 dark:text-slate-400">Los datos con los que se firman los documentos entregados y el correo del sistema.</p>
    </header>

    <div class="grid items-start gap-6 lg:grid-cols-[240px_minmax(0,1fr)]">
        {{-- Navegación de apartados --}}
        <nav aria-label="Apartados de configuración" class="{{ $tarjeta }} p-2 lg:sticky lg:top-[calc(theme(spacing.ui-topbar)+1.5rem)]">
            <ul class="flex gap-1 overflow-x-auto lg:flex-col" role="tablist">
                @foreach ($pestanas as $clave => [$nombre, $icono, $resumen])
                    <li class="flex-1 lg:flex-none">
                        <button type="button" role="tab" x-on:click="ir('{{ $clave }}')"
                            x-bind:aria-selected="pestana === '{{ $clave }}'"
                            x-bind:class="pestana === '{{ $clave }}'
                                ? 'bg-indigo-50 text-indigo-700 dark:bg-indigo-500/10 dark:text-indigo-300'
                                : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900 dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-slate-100'"
                            class="flex w-full items-center gap-3 whitespace-nowrap rounded-lg px-3 py-2.5 text-left transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500">
                            <i class="{{ $icono }} text-lg"></i>
                            <span class="min-w-0">
                                <span class="block text-sm font-medium">{{ $nombre }}</span>
                                <span class="hidden text-xs text-slate-400 lg:block dark:text-slate-500">{{ $resumen }}</span>
                            </span>
                        </button>
                    </li>
                @endforeach
            </ul>
        </nav>

        <div class="min-w-0">
            {{-- ───────────── Empresa ───────────── --}}
            <section x-show="pestana === 'empresa'" role="tabpanel" aria-label="Empresa" class="{{ $tarjeta }}">
                <div class="space-y-8 p-5 sm:p-7">

                    {{--
                        Dos empresas, un interruptor. Los datos de las dos se
                        editan aquí mismo a propósito: si cambiar de emisor
                        obligara a volver a capturar nombre, correo y color,
                        nadie lo haría bien dos veces seguidas.
                    --}}
                    <x-studio.seccion letra="A" titulo="Quién emite"
                        descripcion="La empresa marcada es la que se ve en el portal y la que firma los documentos que se construyan.">
                        <div class="grid gap-3 sm:grid-cols-2" role="radiogroup">
                            @foreach (\App\Services\Ajustes\AjustesDelSistema::EMISORES as $n)
                                <label wire:key="emisor-activo-{{ $n }}"
                                    @class(['flex cursor-pointer items-start gap-3 rounded-lg border p-3 transition-colors', 'border-indigo-500 bg-indigo-50 dark:border-indigo-400 dark:bg-indigo-500/10' => $emisorActivo === $n, 'border-slate-200 bg-white hover:border-slate-300 dark:border-slate-700 dark:bg-slate-900 dark:hover:border-slate-600' => $emisorActivo !== $n])>
                                    <input type="radio" wire:model.live="emisorActivo" value="{{ $n }}"
                                        class="mt-0.5 h-4 w-4 flex-none border-slate-300 text-indigo-600 focus:ring-indigo-500">
                                    <span class="min-w-0">
                                        <span class="block truncate text-[13px] font-medium text-slate-900 dark:text-slate-100">{{ $emisores[$n]['nombre'] ?: 'Empresa '.$n.' (sin nombre)' }}</span>
                                        <span class="mt-0.5 flex items-center gap-1.5 text-xs text-slate-500 dark:text-slate-400">
                                            <span class="inline-block h-2.5 w-2.5 flex-none rounded-full" style="background-color: {{ $emisores[$n]['color'] ?: '#0B57D0' }}"></span>
                                            {{ $emisores[$n]['logo'] ? 'Con logo' : 'Sin logo' }}
                                        </span>
                                    </span>
                                </label>
                            @endforeach
                        </div>
                    </x-studio.seccion>

                    @foreach (\App\Services\Ajustes\AjustesDelSistema::EMISORES as $n)
                        @php($archivo = ${'logo'.$n})
                        <div class="border-t border-slate-100 dark:border-slate-800"></div>

                        <x-studio.seccion :letra="chr(65 + $n)" wire:key="emisor-{{ $n }}"
                            :titulo="($emisores[$n]['nombre'] ?: 'Empresa '.$n).($emisorActivo === $n ? ' · emite' : '')"
                            descripcion="Nombre, contacto, color y logo. Aparecen en el pie de los documentos que firme esta empresa.">
                            <div class="space-y-4">
                                <x-studio.campo etiqueta="Nombre" modelo="emisores.{{ $n }}.nombre" :requerido="$emisorActivo === $n" icono="ri-building-line" placeholder="Ej. Netjer Networks México" />

                                <div class="grid gap-4 sm:grid-cols-2">
                                    <x-studio.campo etiqueta="Sitio web" modelo="emisores.{{ $n }}.sitio" icono="ri-global-line" placeholder="netjer.mx" />
                                    <x-studio.campo etiqueta="Correo" modelo="emisores.{{ $n }}.correo" tipo="email" icono="ri-mail-line" placeholder="contacto@empresa.com" />
                                </div>

                                <div class="grid gap-4 sm:grid-cols-2">
                                    <x-studio.campo etiqueta="Teléfono" modelo="emisores.{{ $n }}.telefono" icono="ri-phone-line" placeholder="55 0000 0000" />

                                    <x-studio.campo etiqueta="Color de marca" modelo="emisores.{{ $n }}.color"
                                        ayuda="El color de la banda de los correos. Los demás tonos se calculan solos.">
                                        <div class="flex items-center gap-2">
                                            <input type="color" wire:model.live="emisores.{{ $n }}.color" aria-label="Elegir el color"
                                                class="h-11 w-14 flex-none cursor-pointer rounded-lg border border-slate-200 bg-white p-1 dark:border-slate-700 dark:bg-slate-900">
                                            <input type="text" wire:model="emisores.{{ $n }}.color" placeholder="#0B57D0" spellcheck="false"
                                                class="{{ $control }} h-11 px-3.5 font-mono @error('emisores.'.$n.'.color') !border-red-500 @enderror">
                                        </div>
                                    </x-studio.campo>
                                </div>

                                <x-studio.campo etiqueta="Pie del documento" modelo="emisores.{{ $n }}.pie" placeholder="Ej. Netjer · Uso interno"
                                    ayuda="Última línea de cada página del documento. Si se deja vacío, se usa el nombre de la empresa." />

                                <x-studio.campo etiqueta="Logo" modelo="logo{{ $n }}"
                                    ayuda="PNG, JPG o WebP. Va arriba a la izquierda del documento y en la barra del portal.">
                                    <div class="flex flex-col gap-4 sm:flex-row sm:items-start">
                                        <div class="flex h-24 w-40 flex-none items-center justify-center rounded-lg border border-slate-200 bg-slate-50 p-2 dark:border-slate-700 dark:bg-slate-800">
                                            @if ($archivo && $archivo->isPreviewable())
                                                <img src="{{ $archivo->temporaryUrl() }}" alt="Logo por guardar" class="max-h-full max-w-full object-contain">
                                            @elseif ($urlLogos[$n] ?? null)
                                                <img src="{{ $urlLogos[$n] }}" alt="Logo de la empresa {{ $n }}" class="max-h-full max-w-full object-contain">
                                            @else
                                                <span class="flex flex-col items-center gap-1 text-xs text-slate-400">
                                                    <i class="ri-image-line text-2xl"></i> Sin logo
                                                </span>
                                            @endif
                                        </div>

                                        <div class="min-w-0 flex-1 space-y-2">
                                            <div class="flex flex-wrap items-center gap-2">
                                                <label class="inline-flex h-10 cursor-pointer items-center gap-2 rounded-lg border border-slate-200 bg-white px-3.5 text-[13px] font-medium text-slate-900 transition-colors hover:border-slate-300 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100 dark:hover:bg-slate-800">
                                                    <i class="ri-upload-2-line"></i> {{ ($urlLogos[$n] ?? null) || $archivo ? 'Cambiar archivo' : 'Seleccionar archivo' }}
                                                    <input type="file" wire:model="logo{{ $n }}" accept="image/png,image/jpeg,image/webp" class="sr-only">
                                                </label>
                                                <span class="min-w-0 truncate text-xs text-slate-500 dark:text-slate-400">
                                                    <span wire:loading.remove wire:target="logo{{ $n }}">{{ $archivo ? $archivo->getClientOriginalName().' · sin guardar' : 'Sin archivos seleccionados' }}</span>
                                                    <span wire:loading wire:target="logo{{ $n }}"><i class="ri-loader-4-line animate-spin"></i> Subiendo…</span>
                                                </span>
                                            </div>

                                            @error('logo'.$n)
                                                <p class="text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                                            @enderror

                                            @if ($urlLogos[$n] ?? null)
                                                <button type="button" wire:click="quitarLogo({{ $n }})"
                                                    class="inline-flex items-center gap-1.5 text-xs font-medium text-red-600 transition-colors hover:text-red-700 dark:text-red-400">
                                                    <i class="ri-delete-bin-line"></i> Quitar logo
                                                </button>
                                            @endif
                                        </div>
                                    </div>
                                </x-studio.campo>
                            </div>
                        </x-studio.seccion>
                    @endforeach
                </div>

                <footer class="flex flex-col-reverse items-stretch justify-between gap-3 rounded-b-xl border-t border-slate-100 bg-slate-50/60 px-5 py-4 sm:flex-row sm:items-center sm:px-7 dark:border-slate-800 dark:bg-slate-900/60">
                    <p class="flex items-center gap-1.5 text-xs text-slate-500 dark:text-slate-400">
                        <i class="ri-information-line"></i> Los documentos nuevos usan estos datos al construirse.
                    </p>
                    <button type="button" wire:click="guardar" wire:loading.attr="disabled" wire:target="guardar,logo1,logo2" class="{{ $primario }} justify-center">
                        <i class="ri-loader-4-line animate-spin" wire:loading wire:target="guardar"></i>
                        <i class="ri-check-line text-base" wire:loading.remove wire:target="guardar"></i>
                        Guardar cambios
                    </button>
                </footer>
            </section>

            {{-- ───────────── Correo (SMTP) ───────────── --}}
            <section x-show="pestana === 'correo'" x-cloak role="tabpanel" aria-label="Correo (SMTP)" class="{{ $tarjeta }}"
                x-data="{ verClave: false }">
                <div class="space-y-6 p-5 sm:p-7">
                    <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-start">
                        <div class="space-y-1">
                            <h2 class="text-lg font-semibold tracking-tight text-slate-900 dark:text-slate-50">Correo saliente</h2>
                            <p class="max-w-xl text-sm text-slate-500 dark:text-slate-400">
                                Con esto salen las invitaciones de alta y los enlaces para restablecer contraseñas.
                            </p>
                        </div>
                        @if ($correo_activo)
                            <span class="inline-flex h-6 flex-none items-center gap-1.5 self-start rounded-full bg-emerald-50 px-2.5 text-xs font-semibold text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300">
                                <i class="ri-check-line"></i> Encendido
                            </span>
                        @else
                            <span class="inline-flex h-6 flex-none items-center gap-1.5 self-start rounded-full bg-slate-100 px-2.5 text-xs font-semibold text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                                <i class="ri-pause-line"></i> Apagado
                            </span>
                        @endif
                    </div>

                    <label class="inline-flex cursor-pointer items-center gap-2.5">
                        <input type="checkbox" wire:model.live="correo_activo"
                            class="h-4 w-4 rounded border-[1.5px] border-slate-300 text-indigo-600 focus:ring-indigo-500 dark:border-slate-600">
                        <span class="text-sm font-medium text-slate-900 dark:text-slate-100">Correo encendido</span>
                    </label>

                    <fieldset class="space-y-4" @if (! $correo_activo) class="space-y-4 opacity-60" @endif>
                        <div class="grid gap-4 sm:grid-cols-[minmax(0,1fr)_140px_160px]">
                            <div>
                                <label for="correo-servidor" class="{{ $etiqueta }}">Servidor</label>
                                <div class="relative">
                                    <i class="ri-server-line pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400"></i>
                                    <input id="correo-servidor" type="text" wire:model="correo_servidor"
                                        class="{{ $control }} pl-10 @error('correo_servidor') !border-red-500 @enderror">
                                </div>
                                @error('correo_servidor') <p class="mt-1.5 text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label for="correo-puerto" class="{{ $etiqueta }}">Puerto</label>
                                <input id="correo-puerto" type="number" wire:model="correo_puerto" min="1" max="65535"
                                    class="{{ $control }} @error('correo_puerto') !border-red-500 @enderror">
                                @error('correo_puerto') <p class="mt-1.5 text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label for="correo-cifrado" class="{{ $etiqueta }}">Cifrado</label>
                                <select id="correo-cifrado" wire:model="correo_cifrado" class="{{ $control }} pr-9">
                                    <option value="tls">STARTTLS (587)</option>
                                    <option value="ssl">SSL/TLS (465)</option>
                                </select>
                            </div>
                        </div>

                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label for="correo-usuario" class="{{ $etiqueta }}">Usuario (cuenta)</label>
                                <div class="relative">
                                    <i class="ri-mail-line pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400"></i>
                                    <input id="correo-usuario" type="email" wire:model="correo_usuario" autocomplete="off"
                                        placeholder="cuenta@empresa.com"
                                        class="{{ $control }} pl-10 @error('correo_usuario') !border-red-500 @enderror">
                                </div>
                                @error('correo_usuario') <p class="mt-1.5 text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                            </div>

                            <div>
                                <label for="correo-clave" class="{{ $etiqueta }}">Contraseña de aplicación</label>
                                <div class="relative">
                                    <i class="ri-key-2-line pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400"></i>
                                    <input id="correo-clave" x-bind:type="verClave ? 'text' : 'password'" type="password"
                                        wire:model="correo_clave" autocomplete="new-password"
                                        placeholder="{{ $hayClaveGuardada ? 'Dejar vacío para conservar la actual' : '••••••••••••' }}"
                                        class="{{ $control }} pl-10 pr-11 @error('correo_clave') !border-red-500 @enderror">
                                    <button type="button" x-on:click="verClave = ! verClave"
                                        class="absolute right-1.5 top-1/2 flex h-8 w-8 -translate-y-1/2 items-center justify-center rounded-md text-slate-400 transition-colors hover:bg-slate-100 hover:text-slate-700 dark:hover:bg-slate-800 dark:hover:text-slate-200">
                                        <span class="sr-only">Mostrar u ocultar la contraseña</span>
                                        <i class="text-base" x-bind:class="verClave ? 'ri-eye-off-line' : 'ri-eye-line'"></i>
                                    </button>
                                </div>
                                @error('correo_clave')
                                    <p class="mt-1.5 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                                @else
                                    <p class="{{ $ayuda }}">
                                        {{ $hayClaveGuardada
                                            ? 'Ya hay una guardada. Escribe solo si quieres cambiarla.'
                                            : 'En Office 365 es una contraseña de aplicación, no la de la cuenta.' }}
                                    </p>
                                @enderror
                            </div>
                        </div>

                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label for="correo-remitente" class="{{ $etiqueta }}">Correo remitente</label>
                                <input id="correo-remitente" type="email" wire:model="correo_remitente"
                                    placeholder="{{ $correo_usuario ?: 'avisos@empresa.com' }}"
                                    class="{{ $control }} @error('correo_remitente') !border-red-500 @enderror">
                                <p class="{{ $ayuda }}">Si lo dejas vacío se usa la cuenta de arriba.</p>
                                @error('correo_remitente') <p class="mt-1.5 text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label for="correo-remitente-nombre" class="{{ $etiqueta }}">Nombre del remitente</label>
                                <input id="correo-remitente-nombre" type="text" wire:model="correo_remitente_nombre"
                                    placeholder="{{ $emisores[$emisorActivo]['nombre'] ?: config('app.name') }}"
                                    class="{{ $control }} @error('correo_remitente_nombre') !border-red-500 @enderror">
                                <p class="{{ $ayuda }}">Si lo dejas vacío se usa el nombre de la empresa.</p>
                                @error('correo_remitente_nombre') <p class="mt-1.5 text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                            </div>
                        </div>
                    </fieldset>
                    {{--
                        Informativo, no configurable. Sin esta nota alguien
                        configura el SMTP esperando que le lleguen las alertas
                        al buzón, y no le llega ninguna: las alertas son de la
                        aplicación, no del correo.
                    --}}
                    <div class="mt-6 rounded-lg border border-slate-200 bg-slate-50/60 p-4 dark:border-slate-800 dark:bg-slate-900/40">
                        <div class="flex items-center gap-2">
                            <i class="ri-notification-3-line text-base text-slate-400"></i>
                            <h3 class="text-sm font-semibold text-slate-900 dark:text-slate-100">Destinatarios de alertas</h3>
                        </div>
                        <p class="mt-2 text-xs leading-relaxed text-slate-600 dark:text-slate-400">
                            Las alertas de asignación, notas de revisión y construcciones terminadas
                            <strong class="font-medium text-slate-700 dark:text-slate-300">no salen por correo</strong>:
                            aparecen en la campana de la aplicación. Llegan a los creadores del proyecto y a
                            los administradores, nunca a quien hizo la acción, y no hay lista que configurar.
                        </p>
                        <p class="mt-2 text-xs leading-relaxed text-slate-600 dark:text-slate-400">
                            Por correo salen solo tres cosas: la invitación al dar de alta un usuario, el
                            restablecimiento de contraseña y la prueba de aquí abajo.
                        </p>
                    </div>
                </div>

                <footer class="flex flex-col gap-4 rounded-b-xl border-t border-slate-100 bg-slate-50/60 px-5 py-4 sm:flex-row sm:items-end sm:justify-between sm:px-7 dark:border-slate-800 dark:bg-slate-900/60">
                    <div class="min-w-0 flex-1 sm:max-w-md">
                        <label for="correo-prueba" class="{{ $etiqueta }}">Enviar una prueba a</label>
                        <div class="flex gap-2">
                            <input id="correo-prueba" type="email" wire:model="correoDePrueba" placeholder="tu@correo.com"
                                class="{{ $control }} @error('correoDePrueba') !border-red-500 @enderror">
                            <button type="button" wire:click="probarCorreo" wire:loading.attr="disabled" wire:target="probarCorreo"
                                class="{{ $secundario }} flex-none">
                                <i class="ri-mail-send-line text-base" wire:loading.remove wire:target="probarCorreo"></i>
                                <i class="ri-loader-4-line animate-spin text-base" wire:loading wire:target="probarCorreo"></i>
                                Probar
                            </button>
                        </div>
                        @error('correoDePrueba')
                            <p class="mt-1.5 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                        @else
                            <p class="{{ $ayuda }}">Se manda en el momento, para que cualquier error del servidor se lea aquí.</p>
                        @enderror
                    </div>
                    <button type="button" wire:click="guardarCorreo" wire:loading.attr="disabled" wire:target="guardarCorreo"
                        class="{{ $primario }} justify-center">
                        <i class="ri-check-line text-base" wire:loading.remove wire:target="guardarCorreo"></i>
                        <i class="ri-loader-4-line animate-spin text-base" wire:loading wire:target="guardarCorreo"></i>
                        Guardar correo
                    </button>
                </footer>
            </section>
        </div>
    </div>
</div>
