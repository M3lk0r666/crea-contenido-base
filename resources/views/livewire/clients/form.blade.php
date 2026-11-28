{{--
    Alta y edición de un cliente. Diseño «Creador Studio».

    Va en pestañas, como el de proyectos: los datos de la organización por un
    lado y lo que se ve en sus documentos por otro. Se cambian en el navegador,
    sin ir al servidor, así que no se pierde nada de lo escrito al moverse.
    Al guardar con errores, el componente avisa a qué pestaña saltar.
--}}
<div>
    <x-studio.modal wire:model="abierto"
        :titulo="$clientId ? 'Editar cliente' : 'Nuevo cliente'"
        :subtitulo="$clientId
            ? 'Los cambios de logo y estilo se ven en el siguiente documento que se construya.'
            : 'Registra una organización para asociarle proyectos y el estilo de sus documentos.'">

        <div
            x-data="{
                pestana: 'datos',
                sugerido: '',
                slug(texto) {
                    return texto.normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase()
                        .replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '');
                },
            }"
            x-init="sugerido = slug($wire.name ?? '')"
            x-effect="if (! $wire.abierto) sugerido = ''"
            x-on:ir-a-pestana.window="pestana = $event.detail.pestana">

            {{-- Pestañas. El punto rojo aparece donde hay algo que revisar. --}}
            <nav class="sin-barra -mt-2 mb-6 flex gap-1 overflow-x-auto border-b border-slate-200 dark:border-slate-800" role="tablist">
                @foreach ($pestanas as $id => $pestana)
                    @php($conError = $errors->hasAny($pestana['campos']))
                    <button type="button" role="tab" x-on:click="pestana = '{{ $id }}'"
                        x-bind:aria-selected="pestana === '{{ $id }}'"
                        x-bind:class="pestana === '{{ $id }}'
                            ? 'border-indigo-600 text-indigo-700 dark:border-indigo-400 dark:text-indigo-300'
                            : 'border-transparent text-slate-500 hover:border-slate-300 hover:text-slate-900 dark:text-slate-400 dark:hover:text-slate-100'"
                        class="-mb-px flex flex-none items-center gap-2 whitespace-nowrap border-b-2 px-3 py-2.5 text-[13px] font-medium transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500">
                        <i class="{{ $pestana['icono'] }} text-base"></i>
                        {{ $pestana['nombre'] }}
                        @if ($conError)
                            <span class="h-1.5 w-1.5 rounded-full bg-red-500" title="Hay algo que revisar aquí"></span>
                        @endif
                    </button>
                @endforeach
            </nav>

            <div x-show="pestana === 'datos'" x-cloak>
            <x-studio.seccion letra="A" titulo="Información general">
                <div class="grid gap-x-5 gap-y-5 sm:grid-cols-2">
                    <x-studio.campo etiqueta="Nombre de la organización" modelo="name" requerido
                        placeholder="Ej. Universidad Autónoma de la Ciudad de México"
                        x-on:input="sugerido = slug($event.target.value)" />

                    <x-studio.campo etiqueta="Identificador (slug)" modelo="slug" prefijo="…/clientes/"
                        ayuda="Si lo dejas vacío se genera del nombre. Solo letras, números y guiones."
                        x-bind:placeholder="sugerido || 'se-genera-del-nombre'" />

                    <x-studio.campo etiqueta="Persona o departamento de contacto" modelo="contact_name"
                        icono="ri-user-line" placeholder="Ej. Jefatura de Redes y Telecomunicaciones" />

                    <x-studio.campo etiqueta="Correo electrónico" modelo="contact_email" tipo="email"
                        icono="ri-mail-line" placeholder="contacto@empresa.com" />

                    <x-studio.campo etiqueta="Teléfono" modelo="contact_phone" tipo="tel"
                        icono="ri-phone-line" placeholder="+52 (55) 0000-0000 ext. 000" />

                    {{-- Estado: dos botones en lugar del interruptor --}}
                    <x-studio.campo etiqueta="Estado" modelo="is_active">
                        <div class="grid h-11 grid-cols-2 gap-1 rounded-lg border border-slate-200 bg-slate-50 p-1 dark:border-slate-700 dark:bg-slate-800" role="radiogroup" aria-label="Estado del cliente">
                            @foreach ([true => ['Activo', 'bg-green-600'], false => ['Inactivo', 'bg-slate-400']] as $valor => [$texto, $punto])
                                <button type="button" role="radio" aria-checked="{{ $is_active === (bool) $valor ? 'true' : 'false' }}"
                                    wire:click="$set('is_active', {{ $valor ? 'true' : 'false' }})"
                                    @class([
                                        'flex items-center justify-center gap-2 rounded-md text-sm font-medium transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500',
                                        'bg-white text-slate-900 shadow-sm dark:bg-slate-900 dark:text-slate-100' => $is_active === (bool) $valor,
                                        'text-slate-500 hover:text-slate-900 dark:text-slate-400 dark:hover:text-slate-100' => $is_active !== (bool) $valor,
                                    ])>
                                    <span class="h-1.5 w-1.5 rounded-full {{ $punto }}"></span> {{ $texto }}
                                </button>
                            @endforeach
                        </div>
                    </x-studio.campo>

                    <x-studio.campo etiqueta="Notas internas" modelo="notes" class="sm:col-span-2"
                        ayuda="Solo las ve el equipo; no salen en los documentos.">
                        <textarea id="campo-notas" wire:model="notes" rows="3"
                            placeholder="Datos útiles del cliente, sedes, acuerdos…"
                            class="w-full rounded-lg border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 transition-shadow focus:border-indigo-600 focus:ring-[3px] focus:ring-indigo-600/15 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100"></textarea>
                    </x-studio.campo>
                </div>
            </x-studio.seccion>
            </div>

            <div x-show="pestana === 'identidad'" x-cloak>
            <x-studio.seccion letra="A" titulo="Identidad en sus documentos"
                descripcion="Lo que este cliente aporta a lo que se le entrega: su nombre y su logotipo.">
                <div class="grid gap-5 sm:grid-cols-2">
                    {{-- Logo --}}
                    <x-studio.campo etiqueta="Logo del cliente" modelo="logo">
                        <div class="flex items-center gap-4 rounded-xl border border-dashed border-slate-300 p-4 dark:border-slate-700">
                            <div class="flex h-16 w-24 flex-none items-center justify-center rounded-lg border border-slate-200 bg-white p-2 dark:border-slate-700">
                                @if ($logo && $logo->isPreviewable())
                                    <img src="{{ $logo->temporaryUrl() }}" alt="Logo por guardar" class="max-h-full max-w-full object-contain">
                                @elseif ($urlLogo)
                                    <img src="{{ $urlLogo }}" alt="Logo del cliente" class="max-h-full max-w-full object-contain">
                                @else
                                    <i class="ri-image-line text-2xl text-slate-300"></i>
                                @endif
                            </div>

                            <div class="min-w-0 flex-1 space-y-1.5">
                                <label class="inline-flex h-9 cursor-pointer items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 text-[13px] font-medium text-slate-900 transition-colors hover:border-slate-300 hover:bg-slate-50 focus-within:ring-2 focus-within:ring-indigo-500 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100 dark:hover:bg-slate-800">
                                    <i class="ri-upload-2-line text-slate-500"></i>
                                    {{ $logo || $urlLogo ? 'Cambiar imagen' : 'Elegir imagen' }}
                                    <input type="file" wire:model="logo" accept="image/png,image/jpeg,image/webp" class="sr-only">
                                </label>
                                <p class="text-xs text-slate-500 dark:text-slate-400">PNG, JPG o WEBP, hasta 2 MB.</p>
                                <p wire:loading wire:target="logo" class="text-xs text-indigo-600">Subiendo…</p>
                                @if ($logoActual)
                                    <button type="button" wire:click="quitarLogo"
                                        class="text-xs font-medium text-red-600 hover:text-red-700 dark:text-red-400">Quitar logo</button>
                                @endif
                            </div>
                        </div>
                    </x-studio.campo>

                    {{--
                        El estilo no se elige aquí a propósito: va en cada
                        documento. Una guía de teléfonos y un manual del mismo
                        cliente son cosas distintas y pueden verse distinto.
                    --}}
                    <div class="flex gap-3 rounded-xl border border-slate-200 bg-slate-50 px-4 py-3.5 text-[13px] text-slate-600 sm:col-span-2 dark:border-slate-700 dark:bg-slate-800/50 dark:text-slate-300">
                        <i class="ri-palette-line text-lg leading-5 text-slate-400"></i>
                        <p>
                            El estilo se elige en cada documento, no aquí: una guía de teléfonos y
                            un manual del mismo cliente pueden verse distinto. Lo que este cliente
                            aporta es su nombre y este logotipo.
                        </p>
                    </div>
                </div>
            </x-studio.seccion>
            </div>
        </div>

        <x-slot name="pie">
            <button type="button" x-on:click="close"
                class="inline-flex h-10 items-center rounded-lg border border-slate-200 bg-white px-4 text-sm font-medium text-slate-900 transition-colors hover:border-slate-300 hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100 dark:hover:bg-slate-800">
                Cancelar
            </button>
            <button type="button" wire:click="guardar" wire:loading.attr="disabled" wire:target="guardar,logo"
                class="inline-flex h-10 items-center gap-2 rounded-lg bg-indigo-600 px-4 text-sm font-medium text-white shadow-sm transition-colors hover:bg-indigo-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2 disabled:opacity-60 dark:focus-visible:ring-offset-slate-900">
                <i class="ri-loader-4-line animate-spin" wire:loading wire:target="guardar"></i>
                <i class="ri-check-line" wire:loading.remove wire:target="guardar"></i>
                {{ $clientId ? 'Guardar cambios' : 'Guardar cliente' }}
            </button>
        </x-slot>
    </x-studio.modal>
</div>
