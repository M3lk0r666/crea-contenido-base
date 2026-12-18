{{--
    Configuración. Editorial Sand (fase 6.7.3): pestañas ui-pestanas (Empresa
    y Correo SMTP, con #correo en la dirección), tarjetas ui-tarjeta,
    secciones x-studio.seccion, controles ui-control / ui-check y botones
    x-button. Solo tokens --ui-*.

    Lo que no cambia: los mismos campos, reglas y botones de guardado (uno por
    pestaña). La contraseña SMTP se guarda cifrada y nunca vuelve a la
    pantalla. Quitar un logotipo guardado pide confirmación (R-39) porque actúa
    en el momento; descartar una imagen recién elegida no la pide.

    T-14 en Configuración: la vista previa del logotipo puede verse sobre
    fondo claro u oscuro (fijos, de la paleta) sin alterar la imagen.
--}}
@php
    use App\Services\Ajustes\AjustesDelSistema;

    $erroresEmpresa = $errors->has('emisores.*') || $errors->hasAny(['emisorActivo', 'logo1', 'logo2']);
    $erroresCorreo = $errors->hasAny(['correo_servidor', 'correo_puerto', 'correo_cifrado', 'correo_usuario', 'correo_clave', 'correo_remitente', 'correo_remitente_nombre']);
    $pestanas = [
        'empresa' => ['Empresa', 'ri-building-line', $erroresEmpresa],
        'correo' => ['Correo (SMTP)', 'ri-mail-settings-line', $erroresCorreo],
    ];

    // Tarjetas de opción (mismo patrón que Usuarios y Roles y permisos).
    $tarjetaOpcion = 'flex cursor-pointer items-start gap-3 rounded-ui border p-3.5 transition-colors duration-ui-state has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-ui-primary';
    $tarjetaElegida = 'border-ui-primary bg-ui-primary-soft';
    $tarjetaLibre = 'border-ui-border bg-ui-surface hover:border-ui-border-strong';
@endphp
<div class="min-w-0 space-y-6"
    x-data="{
        pestana: window.location.hash === '#correo' ? 'correo' : 'empresa',
        orden: ['empresa', 'correo'],
        ir(nombre) {
            this.pestana = nombre;
            history.replaceState(null, '', nombre === 'correo' ? '#correo' : window.location.pathname + window.location.search);
        },
        mover(paso) {
            const i = (this.orden.indexOf(this.pestana) + paso + this.orden.length) % this.orden.length;
            this.ir(this.orden[i]);
            this.$nextTick(() => document.getElementById('pestana-' + this.orden[i])?.focus());
        },
    }">

    {{-- Encabezado de módulo: headline-lg (R-36) --}}
    <header class="space-y-1">
        <h1 class="text-ui-headline-lg text-ui-on-background">Configuración</h1>
        <p class="text-ui-body-md text-ui-on-surface-muted">
            Los datos con los que se firman los documentos entregados y el correo del sistema.
        </p>
    </header>

    {{-- Pestañas: flechas, Inicio y Fin; solo la activa entra en el orden del Tab --}}
    <nav class="ui-pestanas" role="tablist" aria-label="Apartados de configuración">
        @foreach ($pestanas as $clave => [$nombre, $icono, $conError])
            <button type="button" role="tab" id="pestana-{{ $clave }}" aria-controls="panel-{{ $clave }}"
                x-on:click="ir('{{ $clave }}')"
                x-on:keydown.arrow-right.prevent="mover(1)" x-on:keydown.arrow-left.prevent="mover(-1)"
                x-on:keydown.home.prevent="pestana !== 'empresa' && mover(-1)" x-on:keydown.end.prevent="pestana !== 'correo' && mover(1)"
                x-bind:aria-selected="pestana === '{{ $clave }}' ? 'true' : 'false'"
                x-bind:tabindex="pestana === '{{ $clave }}' ? 0 : -1"
                aria-selected="{{ $clave === 'empresa' ? 'true' : 'false' }}" tabindex="{{ $clave === 'empresa' ? 0 : -1 }}">
                <i class="{{ $icono }}" aria-hidden="true"></i>
                {{ $nombre }}
                @if ($conError)
                    <span class="h-1.5 w-1.5 rounded-full bg-ui-error" aria-hidden="true"></span>
                    <span class="sr-only">(hay algo que revisar)</span>
                @endif
            </button>
        @endforeach
    </nav>

    {{-- ───────────── Empresa ───────────── --}}
    <section id="panel-empresa" role="tabpanel" aria-labelledby="pestana-empresa" x-show="pestana === 'empresa'"
        class="ui-tarjeta">
        <div class="space-y-8 p-4 sm:p-6">

            {{--
                Dos empresas, un interruptor. Los datos de las dos se editan
                aquí mismo: cambiar de emisor no obliga a volver a capturar.
            --}}
            <x-studio.seccion letra="A" titulo="Quién emite"
                descripcion="La empresa marcada firma los documentos que se construyan y aparece en la pantalla de acceso.">
                <div class="grid gap-3 sm:grid-cols-2" role="radiogroup" aria-label="Empresa que emite">
                    @foreach (AjustesDelSistema::EMISORES as $n)
                        @php $elegida = $emisorActivo === $n; @endphp
                        <label wire:key="emisor-activo-{{ $n }}" @class([$tarjetaOpcion, $elegida ? $tarjetaElegida : $tarjetaLibre])>
                            <input type="radio" wire:model.live="emisorActivo" value="{{ $n }}" class="sr-only">
                            <span @class([
                                'flex h-9 w-9 flex-none items-center justify-center rounded-ui',
                                'bg-ui-primary text-ui-on-primary' => $elegida,
                                'bg-ui-surface-secondary text-ui-on-surface-muted' => ! $elegida,
                            ]) aria-hidden="true"><i class="ri-building-line text-lg"></i></span>
                            <span class="min-w-0 flex-1 space-y-1">
                                <span class="block truncate text-ui-label-lg text-ui-on-surface">{{ $emisores[$n]['nombre'] ?: 'Empresa '.$n.' (sin nombre)' }}</span>
                                <span class="flex flex-wrap items-center gap-x-3 gap-y-1 text-ui-label-md text-ui-on-surface-muted">
                                    <span class="inline-flex items-center gap-1.5">
                                        {{-- Muestra del color capturado: es un dato del usuario, no un color del portal --}}
                                        <span class="inline-block h-2.5 w-2.5 flex-none rounded-full border border-ui-border-strong" style="background-color: {{ preg_match('/^#[0-9A-Fa-f]{6}$/', $emisores[$n]['color'] ?? '') ? $emisores[$n]['color'] : '#0B57D0' }}" aria-hidden="true"></span>
                                        <span class="font-ui-mono">{{ $emisores[$n]['color'] ?: '#0B57D0' }}</span>
                                    </span>
                                    <span class="inline-flex items-center gap-1">
                                        <i class="{{ $emisores[$n]['logo'] ? 'ri-image-line' : 'ri-image-2-line' }}" aria-hidden="true"></i>
                                        {{ $emisores[$n]['logo'] ? 'Con logotipo' : 'Sin logotipo' }}
                                    </span>
                                </span>
                            </span>
                            @if ($elegida)
                                <span class="inline-flex flex-none items-center gap-1 text-ui-label-md text-ui-primary-text">
                                    <i class="ri-checkbox-circle-fill text-lg" aria-hidden="true"></i> Emite
                                </span>
                            @endif
                        </label>
                    @endforeach
                </div>
                @error('emisorActivo') <p class="ui-error">{{ $message }}</p> @enderror
            </x-studio.seccion>

            @foreach (AjustesDelSistema::EMISORES as $n)
                @php $archivo = ${'logo'.$n}; @endphp
                @php $guardado = $urlLogos[$n] ?? null; @endphp
                <div class="border-t border-ui-border"></div>

                <x-studio.seccion :letra="chr(65 + $n)" wire:key="emisor-{{ $n }}"
                    :titulo="$emisores[$n]['nombre'] ?: 'Empresa '.$n"
                    :descripcion="$emisorActivo === $n
                        ? 'Emite ahora. Nombre, contacto, color, pie y logotipo de los documentos que se construyan.'
                        : 'No emite ahora. Sus datos se conservan para cuando se marque arriba.'">
                    {{-- T-15 (7.0): en pantallas anchas, cuatro columnas en lugar de dos (campos de ~500 px) --}}
                    <div class="grid gap-x-5 gap-y-5 sm:grid-cols-2 3xl:grid-cols-4">
                        <x-studio.campo etiqueta="Nombre" modelo="emisores.{{ $n }}.nombre" id="campo-emisores-{{ $n }}-nombre"
                            :requerido="$emisorActivo === $n" icono="ri-building-line" placeholder="Ej. Netjer Networks México"
                            class="sm:col-span-2"
                            :ayuda="$emisorActivo === $n ? 'Obligatorio en la empresa que emite.' : null" />

                        <x-studio.campo etiqueta="Sitio web" modelo="emisores.{{ $n }}.sitio" id="campo-emisores-{{ $n }}-sitio"
                            icono="ri-global-line" placeholder="netjer.mx" />
                        <x-studio.campo etiqueta="Correo" modelo="emisores.{{ $n }}.correo" id="campo-emisores-{{ $n }}-correo"
                            tipo="email" icono="ri-mail-line" placeholder="contacto@empresa.com" />

                        <x-studio.campo etiqueta="Teléfono" modelo="emisores.{{ $n }}.telefono" id="campo-emisores-{{ $n }}-telefono"
                            icono="ri-phone-line" placeholder="55 0000 0000" />

                        <x-studio.campo etiqueta="Color de marca" modelo="emisores.{{ $n }}.color" id="campo-emisores-{{ $n }}-color"
                            ayuda="Seis dígitos con #, como #0B57D0. Es el color de la banda de los correos; los demás tonos se calculan solos.">
                            <div class="flex items-center gap-2">
                                <input type="color" wire:model.live="emisores.{{ $n }}.color" aria-label="Elegir el color de marca de la empresa {{ $n }}"
                                    class="h-9 w-12 flex-none cursor-pointer rounded-ui-sm border border-ui-border-strong bg-ui-surface p-1 focus:outline-none focus-visible:ring-2 focus-visible:ring-ui-primary">
                                <input type="text" id="campo-emisores-{{ $n }}-color" wire:model="emisores.{{ $n }}.color" placeholder="#0B57D0" spellcheck="false" maxlength="7"
                                    @error('emisores.'.$n.'.color') aria-invalid="true" aria-describedby="campo-emisores-{{ $n }}-color-error" @enderror
                                    class="ui-control font-ui-mono">
                            </div>
                        </x-studio.campo>

                        <x-studio.campo etiqueta="Pie del documento" modelo="emisores.{{ $n }}.pie" id="campo-emisores-{{ $n }}-pie"
                            placeholder="Ej. Netjer · Uso interno" class="sm:col-span-2"
                            ayuda="Última línea de cada página del documento. Si se deja vacío, se usa el nombre de la empresa." />
                    </div>

                    {{-- Logotipo --}}
                    <div class="space-y-2" x-data="{ fondo: 'claro' }">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <p class="ui-label" id="logo-{{ $n }}-etiqueta">Logotipo</p>
                            <div class="flex items-center gap-2">
                                <span class="text-ui-label-md text-ui-on-surface-muted" id="logo-{{ $n }}-fondo">Ver sobre</span>
                                <div class="ui-segmentado" role="group" aria-labelledby="logo-{{ $n }}-fondo">
                                    <button type="button" x-on:click="fondo = 'claro'" x-bind:aria-pressed="fondo === 'claro' ? 'true' : 'false'" aria-pressed="true">Fondo claro</button>
                                    <button type="button" x-on:click="fondo = 'oscuro'" x-bind:aria-pressed="fondo === 'oscuro' ? 'true' : 'false'" aria-pressed="false">Fondo oscuro</button>
                                </div>
                            </div>
                        </div>

                        <div class="flex flex-col gap-4 sm:flex-row sm:items-start">
                            {{-- Vista previa: la imagen tal cual (object-contain, sin filtros ni recorte). Desde la 7.0
                                 (T-14) empieza en la lámina que le dará el portal; el selector sigue igual. --}}
                            <div class="relative flex h-28 w-full flex-none items-center justify-center overflow-hidden rounded-ui border border-ui-border p-3 transition-colors duration-ui-state sm:w-60"
                                x-bind:class="fondo === 'oscuro' ? 'bg-secondary-900' : 'bg-secondary-50'"
                                aria-live="polite">
                                @if ($archivo && $archivo->isPreviewable())
                                    <img src="{{ $archivo->temporaryUrl() }}" alt="Logotipo por guardar de la empresa {{ $n }}" class="max-h-full max-w-full object-contain"
                                        x-init="fondo = window.fondoDeLogo($el)" x-on:load="fondo = window.fondoDeLogo($el)">
                                @elseif ($guardado)
                                    <img src="{{ $guardado }}" alt="Logotipo de la empresa {{ $n }}" class="max-h-full max-w-full object-contain"
                                        x-init="fondo = window.fondoDeLogo($el)" x-on:load="fondo = window.fondoDeLogo($el)">
                                @else
                                    <span class="flex flex-col items-center gap-1 text-ui-label-md"
                                        x-bind:class="fondo === 'oscuro' ? 'text-secondary-400' : 'text-secondary-600'">
                                        <i class="ri-image-2-line text-xl" aria-hidden="true"></i> Sin logotipo
                                    </span>
                                @endif
                                <span wire:loading.flex wire:target="logo{{ $n }}"
                                    class="absolute inset-0 items-center justify-center gap-2 bg-ui-surface/90 text-ui-label-md text-ui-on-surface">
                                    <i class="ri-loader-4-line animate-spin" aria-hidden="true"></i> Subiendo…
                                </span>
                            </div>

                            <div class="min-w-0 flex-1 space-y-3">
                                <div class="flex flex-wrap items-center gap-2">
                                    @if ($archivo)
                                        <span class="ui-insignia ui-insignia-aviso">
                                            <i class="ri-time-line" aria-hidden="true"></i> Sin guardar
                                        </span>
                                        <span class="min-w-0 truncate text-ui-body-sm text-ui-on-surface-muted">{{ $archivo->getClientOriginalName() }}</span>
                                    @elseif ($guardado)
                                        <span class="ui-insignia">
                                            <i class="ri-check-line" aria-hidden="true"></i> Guardado
                                        </span>
                                    @endif
                                </div>

                                <div class="flex flex-wrap items-center gap-2">
                                    <label class="ui-btn ui-btn-secundario cursor-pointer has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-ui-primary">
                                        <i class="ri-upload-2-line" aria-hidden="true"></i>
                                        {{ $guardado || $archivo ? 'Cambiar imagen' : 'Seleccionar imagen' }}
                                        <input type="file" wire:model="logo{{ $n }}" accept="image/png,image/jpeg,image/webp" class="sr-only"
                                            aria-describedby="logo-{{ $n }}-ayuda" @error('logo'.$n) aria-invalid="true" @enderror>
                                    </label>

                                    @if ($archivo)
                                        {{-- Solo deja de usar la imagen elegida: no toca lo guardado --}}
                                        <x-button type="button" variante="terciario" icono="ri-close-line" etiqueta="Descartar selección"
                                            wire:click="$set('logo{{ $n }}', null)" />
                                    @elseif ($guardado)
                                        <button type="button" wire:click="confirmarQuitarLogo({{ $n }})"
                                            class="ui-btn ui-btn-terciario text-ui-error hover:bg-ui-error-soft hover:text-ui-error">
                                            <i class="ri-delete-bin-line" aria-hidden="true"></i> Quitar logotipo
                                        </button>
                                    @endif
                                </div>

                                @error('logo'.$n)
                                    <p class="ui-error" id="logo{{ $n }}-error" role="alert">{{ $message }}</p>
                                @enderror
                                <p class="ui-ayuda" id="logo-{{ $n }}-ayuda">
                                    PNG, JPG o WebP de hasta 2 MB (SVG no). Se guarda como PNG de 96 px de alto, con su proporción y su transparencia.
                                    Va arriba a la izquierda de los documentos y en la pantalla de acceso.
                                    @if ($archivo) La imagen elegida se aplica al pulsar «Guardar cambios». @endif
                                </p>
                            </div>
                        </div>
                    </div>
                </x-studio.seccion>
            @endforeach
        </div>

        <footer class="flex flex-col-reverse items-stretch justify-between gap-3 border-t border-ui-border px-4 py-4 sm:flex-row sm:items-center sm:px-6">
            <p class="flex items-start gap-1.5 text-ui-body-sm text-ui-on-surface-muted">
                <i class="ri-information-line mt-px" aria-hidden="true"></i>
                <span>Los documentos que se construyan desde ahora usan estos datos; los ya construidos no cambian.</span>
            </p>
            <x-button type="button" variante="primario" icono="ri-check-line" etiqueta="Guardar cambios" cargando="guardar"
                wire:click="guardar" wire:loading.attr="disabled" wire:target="guardar,logo1,logo2" class="justify-center" />
        </footer>
    </section>

    {{-- ───────────── Correo (SMTP) ───────────── --}}
    <div id="panel-correo" role="tabpanel" aria-labelledby="pestana-correo" x-show="pestana === 'correo'" x-cloak
        class="space-y-6" x-data="{ verClave: false }">

        <section class="ui-tarjeta" aria-labelledby="correo-titulo">
            <div class="space-y-8 p-4 sm:p-6">
                <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-start">
                    <div class="space-y-1">
                        <h2 id="correo-titulo" class="text-ui-headline-md text-ui-on-surface">Correo saliente</h2>
                        <p class="text-ui-body-sm text-ui-on-surface-muted">
                            Con esto salen las invitaciones de alta, los enlaces para restablecer contraseñas y la prueba de envío.
                        </p>
                    </div>
                    {{-- Estado de lo guardado (no de lo escrito ni de la conexión, que no se comprueba aquí) --}}
                    @if ($correoListo)
                        <span class="ui-insignia ui-insignia-exito self-start"><i class="ri-checkbox-circle-line" aria-hidden="true"></i> Guardado: encendido</span>
                    @elseif ($correoGuardadoActivo)
                        <span class="ui-insignia ui-insignia-aviso self-start"><i class="ri-error-warning-line" aria-hidden="true"></i> Guardado: encendido, incompleto</span>
                    @else
                        <span class="ui-insignia self-start"><i class="ri-pause-circle-line" aria-hidden="true"></i> Guardado: apagado</span>
                    @endif
                </div>

                @if ($claveIlegible)
                    <div class="ui-aviso ui-aviso-error" role="alert">
                        <i class="ri-key-2-line" aria-hidden="true"></i>
                        <p>
                            Hay una contraseña guardada que no se puede descifrar con la clave actual de la aplicación
                            (<code class="font-ui-mono">APP_KEY</code>), así que el portal no la usa. Escribe la contraseña de nuevo y guarda.
                        </p>
                    </div>
                @endif

                <div class="space-y-1.5">
                    <label class="inline-flex cursor-pointer items-center gap-2.5">
                        <input type="checkbox" wire:model.live="correo_activo" class="ui-check" aria-describedby="correo-activo-ayuda">
                        <span class="text-ui-label-lg text-ui-on-surface">Usar este correo</span>
                    </label>
                    <p class="ui-ayuda" id="correo-activo-ayuda">
                        Encendido y completo, todo correo del portal sale con estos datos. Apagado, se guardan pero no se usan:
                        el correo sale con la configuración del servidor (archivo <code class="font-ui-mono">.env</code>), si la tiene.
                    </p>
                </div>

                <x-studio.seccion letra="A" titulo="Servidor y conexión"
                    descripcion="Los datos del servidor de correo saliente (SMTP) que da tu proveedor.">
                    <div class="grid gap-x-5 gap-y-5 sm:grid-cols-[minmax(0,1fr)_8rem] lg:grid-cols-[minmax(0,1fr)_8rem_12rem]">
                        <x-studio.campo etiqueta="Servidor" modelo="correo_servidor" id="correo-servidor" icono="ri-server-line"
                            :requerido="$correo_activo" placeholder="smtp.empresa.com" autocomplete="off"
                            ayuda="El nombre del servidor SMTP, por ejemplo smtp.office365.com." />
                        <x-studio.campo etiqueta="Puerto" modelo="correo_puerto" id="correo-puerto" tipo="number"
                            :requerido="$correo_activo" min="1" max="65535" ayuda="Suele ser 587 o 465." />
                        <x-studio.campo etiqueta="Cifrado" id="correo-cifrado" class="sm:col-span-2 lg:col-span-1"
                            ayuda="Siempre cifrado y con el certificado verificado.">
                            <select id="correo-cifrado" wire:model="correo_cifrado" class="ui-control"
                                @error('correo_cifrado') aria-invalid="true" @enderror>
                                <option value="tls">STARTTLS obligatorio</option>
                                <option value="ssl">TLS implícito</option>
                            </select>
                            @error('correo_cifrado') <p class="ui-error mt-1.5">{{ $message }}</p> @enderror
                        </x-studio.campo>
                    </div>
                    <p class="mt-4 flex items-start gap-2 text-ui-body-sm text-ui-on-surface-muted">
                        <i class="ri-shield-check-line mt-0.5" aria-hidden="true"></i>
                        <span><strong class="font-medium text-ui-on-surface">STARTTLS obligatorio</strong> (habitual: 587): la conexión empieza sin cifrar y el portal exige pasar a cifrado antes de enviar el usuario o la contraseña; si el servidor no lo ofrece, no se envía nada.
                            <strong class="font-medium text-ui-on-surface">TLS implícito</strong> (habitual: 465): cifrado desde el inicio. Vale el puerto que indique tu proveedor.
                            Sin cifrado no se puede elegir aquí: solo se admite en el servidor de desarrollo, desde su configuración, y nunca con contraseña en producción.</span>
                    </p>
                </x-studio.seccion>

                <div class="border-t border-ui-border"></div>

                <x-studio.seccion letra="B" titulo="Autenticación"
                    descripcion="La cuenta con la que el portal entra al servidor para enviar.">
                    <div class="grid gap-x-5 gap-y-5 sm:grid-cols-2">
                        <x-studio.campo etiqueta="Usuario (cuenta)" modelo="correo_usuario" id="correo-usuario" tipo="email"
                            :requerido="$correo_activo" icono="ri-mail-line" placeholder="cuenta@empresa.com" autocomplete="off"
                            ayuda="La dirección completa de la cuenta." />

                        <div>
                            <div class="mb-1.5 flex flex-wrap items-center justify-between gap-2">
                                <label for="correo-clave" class="ui-label">{{ $hayClaveGuardada ? 'Nueva contraseña' : 'Contraseña' }}</label>
                                @if ($hayClaveGuardada)
                                    <span class="ui-insignia"><i class="ri-lock-line" aria-hidden="true"></i> Contraseña configurada</span>
                                @endif
                            </div>
                            <div class="relative">
                                <i class="ri-key-2-line pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-base text-ui-on-surface-muted" aria-hidden="true"></i>
                                <input id="correo-clave" type="password" x-bind:type="verClave ? 'text' : 'password'"
                                    wire:model="correo_clave" autocomplete="new-password" spellcheck="false"
                                    placeholder="{{ $hayClaveGuardada ? 'Escríbela solo si quieres cambiarla' : '' }}"
                                    aria-describedby="correo-clave-ayuda" @error('correo_clave') aria-invalid="true" @enderror
                                    class="ui-control ui-control-con-icono pr-11">
                                <button type="button" x-on:click="verClave = ! verClave" x-bind:aria-pressed="verClave ? 'true' : 'false'" aria-pressed="false"
                                    data-tip="Mostrar lo escrito" x-bind:data-tip="verClave ? 'Ocultar lo escrito' : 'Mostrar lo escrito'"
                                    class="ui-accion absolute right-1 top-1/2 -translate-y-1/2">
                                    <span class="sr-only" x-text="verClave ? 'Ocultar la contraseña escrita' : 'Mostrar la contraseña escrita'">Mostrar la contraseña escrita</span>
                                    <i x-bind:class="verClave ? 'ri-eye-off-line' : 'ri-eye-line'" class="ri-eye-line" aria-hidden="true"></i>
                                </button>
                            </div>
                            @error('correo_clave')
                                <p class="ui-error mt-1.5" id="correo-clave-error">{{ $message }}</p>
                            @enderror
                            <p class="ui-ayuda mt-1.5" id="correo-clave-ayuda">
                                @if ($hayClaveGuardada)
                                    La guardada nunca se muestra. Si dejas este campo vacío, se conserva.
                                @else
                                    Se guarda cifrada. Algunos proveedores, como Office 365, piden una contraseña de aplicación en lugar de la de la cuenta.
                                @endif
                            </p>
                        </div>
                    </div>
                </x-studio.seccion>

                <div class="border-t border-ui-border"></div>

                <x-studio.seccion letra="C" titulo="Remitente"
                    descripcion="Cómo aparece quien envía en la bandeja de quien recibe.">
                    <div class="grid gap-x-5 gap-y-5 sm:grid-cols-2">
                        <x-studio.campo etiqueta="Correo remitente" modelo="correo_remitente" id="correo-remitente" tipo="email"
                            :placeholder="$correo_usuario ?: 'avisos@empresa.com'"
                            ayuda="Si lo dejas vacío se usa la cuenta de autenticación. Muchos servidores solo permiten esa." />
                        <x-studio.campo etiqueta="Nombre del remitente" modelo="correo_remitente_nombre" id="correo-remitente-nombre"
                            :placeholder="$emisores[$emisorActivo]['nombre'] ?: config('app.name')"
                            ayuda="Si lo dejas vacío se usa el nombre de la empresa que emite." />
                    </div>
                </x-studio.seccion>
            </div>

            <footer class="flex flex-col-reverse items-stretch justify-between gap-3 border-t border-ui-border px-4 py-4 sm:flex-row sm:items-center sm:px-6">
                <p class="flex items-start gap-1.5 text-ui-body-sm text-ui-on-surface-muted">
                    <i class="ri-information-line mt-px" aria-hidden="true"></i>
                    <span>Guardar no comprueba la conexión: para eso está la prueba de envío.</span>
                </p>
                <x-button type="button" variante="primario" icono="ri-check-line" etiqueta="Guardar correo" cargando="guardarCorreo"
                    wire:click="guardarCorreo" wire:loading.attr="disabled" wire:target="guardarCorreo" class="justify-center" />
            </footer>
        </section>

        {{-- Prueba de envío: usa lo guardado, no lo escrito sin guardar --}}
        <section class="ui-tarjeta space-y-4 p-4 sm:p-6" aria-labelledby="prueba-titulo">
            <div class="flex items-start gap-3">
                <span class="ui-icono-caja ui-icono-caja-md" aria-hidden="true"><i class="ri-mail-send-line"></i></span>
                <div class="space-y-0.5">
                    <h2 id="prueba-titulo" class="text-ui-title-md text-ui-on-surface">Prueba de envío</h2>
                    <p class="text-ui-body-sm text-ui-on-surface-muted">
                        Manda un correo en el momento con la configuración <strong class="font-medium text-ui-on-surface">guardada</strong>;
                        lo que esté escrito sin guardar no se usa. Cualquier error del servidor se muestra aquí.
                    </p>
                </div>
            </div>

            <div class="flex flex-col gap-3 sm:flex-row sm:items-start">
                <x-studio.campo etiqueta="Enviar una prueba a" modelo="correoDePrueba" id="correo-prueba" tipo="email"
                    icono="ri-at-line" placeholder="tu@correo.com" class="min-w-0 flex-1 sm:max-w-md" />
                <x-button type="button" variante="secundario" icono="ri-send-plane-line" etiqueta="Enviar prueba" cargando="probarCorreo"
                    wire:click="probarCorreo" wire:loading.attr="disabled" wire:target="probarCorreo" class="justify-center sm:mt-[26px]" />
            </div>

            <div aria-live="polite" wire:loading.remove wire:target="probarCorreo">
                @if ($resultadoPrueba)
                    @php
                        $tipo = $resultadoPrueba['tipo'];
                        $diag = $resultadoPrueba['diagnostico'] ?? [];
                        $recomendacion = $diag['recomendacion'] ?? null;
                        [$clase, $icono, $titulo, $texto] = match ($tipo) {
                            'aceptado' => ['ui-aviso-exito', 'ri-checkbox-circle-line', 'El servidor aceptó el mensaje',
                                'Se entregó al servidor de correo para '.$resultadoPrueba['para'].'. Eso no garantiza que llegue: revisa la bandeja de entrada y la de no deseados.'],
                            'sin-configurar' => ['ui-aviso-aviso', 'ri-error-warning-line', 'No se envió: el correo no está listo',
                                'Enciende «Usar este correo» y guarda el servidor, el usuario y la contraseña antes de probar.'],
                            'seguridad' => ['ui-aviso-error', 'ri-shield-cross-line', 'Envío cancelado por seguridad',
                                $recomendacion ?? 'La conexión no quedó cifrada y verificada. No se envió la contraseña.'],
                            'autenticacion' => ['ui-aviso-error', 'ri-lock-unlock-line', 'El servidor rechazó el usuario o la contraseña',
                                'Revisa la cuenta y la contraseña guardadas. Algunos proveedores exigen una contraseña de aplicación.'],
                            'conexion' => ['ui-aviso-error', 'ri-wifi-off-line', 'No se pudo conectar con el servidor',
                                $recomendacion ?? 'Revisa el servidor, el puerto y el cifrado, y que el servidor del portal pueda salir a ese puerto.'],
                            default => ['ui-aviso-error', 'ri-close-circle-line', 'No se pudo enviar',
                                $recomendacion ?? 'El servidor de correo devolvió un error.'],
                        };
                        $etapas = ['configuracion' => 'Configuración', 'conexion' => 'Conexión', 'tls' => 'Cifrado (TLS)',
                            'autenticacion' => 'Autenticación', 'envio' => 'Envío', 'desconocida' => 'Sin identificar'];
                        $modalidad = \App\Services\Correo\DiagnosticoDeCorreo::MODALIDADES[$diag['modalidad'] ?? '-'] ?? '—';
                    @endphp
                    <div class="ui-aviso {{ $clase }}" role="status">
                        <i class="{{ $icono }}" aria-hidden="true"></i>
                        <div class="min-w-0 space-y-1">
                            <p class="font-medium">{{ $titulo }}</p>
                            <p>{{ $texto }}</p>
                            @if ($tipo === 'aceptado')
                                <p class="text-ui-body-sm">Conexión: {{ $modalidad }}, certificado verificado.</p>
                            @elseif (filled($diag['categoria'] ?? null) && $tipo !== 'sin-configurar')
                                {{-- Fase 6.7.3.1 (T-55): solo datos estructurados; nunca el mensaje ni la traza. --}}
                                <details class="pt-1">
                                    <summary class="cursor-pointer text-ui-label-md">Detalle técnico</summary>
                                    <dl class="mt-1 space-y-0.5 text-ui-body-sm">
                                        @foreach (array_filter([
                                            'Categoría' => $diag['etiqueta'],
                                            'Código SMTP' => $diag['codigo'] ?? '—',
                                            'Etapa' => $etapas[$diag['etapa']] ?? '—',
                                            'Seguridad' => $modalidad,
                                            // Si la recomendación ya está arriba, no se repite.
                                            'Qué hacer' => $diag['recomendacion'] === $texto ? null : $diag['recomendacion'],
                                        ]) as $nombre => $valor)
                                            <div class="flex flex-wrap gap-x-2"><dt class="font-medium">{{ $nombre }}:</dt><dd>{{ $valor }}</dd></div>
                                        @endforeach
                                    </dl>
                                </details>
                            @endif
                        </div>
                    </div>
                @else
                    <p class="text-ui-body-sm text-ui-on-surface-muted">Todavía no se ha hecho ninguna prueba en esta visita.</p>
                @endif
            </div>
            <p class="items-center gap-2 text-ui-body-sm text-ui-on-surface-muted" wire:loading.flex wire:target="probarCorreo">
                <i class="ri-loader-4-line animate-spin" aria-hidden="true"></i> Enviando la prueba…
            </p>
        </section>

        {{--
            Informativo, no configurable: sin esta nota alguien configura el
            SMTP esperando que le lleguen las alertas al buzón.
        --}}
        <div class="ui-aviso ui-aviso-info" role="note">
            <i class="ri-notification-3-line" aria-hidden="true"></i>
            <div class="space-y-1.5">
                <h3 class="font-medium">Destinatarios de alertas</h3>
                <p>
                    Las alertas de asignación, notas de revisión y construcciones terminadas <strong class="font-medium">no salen por correo</strong>:
                    aparecen en la campana de la aplicación. Llegan a los creadores del proyecto y a los administradores, nunca a quien hizo la acción,
                    y no hay lista que configurar.
                </p>
                <p>Por correo salen solo tres cosas: la invitación al dar de alta un usuario, el restablecimiento de contraseña y la prueba de envío.</p>
            </div>
        </div>
    </div>
</div>
