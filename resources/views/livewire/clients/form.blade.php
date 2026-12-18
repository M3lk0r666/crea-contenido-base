{{--
    Alta y edición de un cliente. Editorial Sand (fase 6.5.2): pestañas
    ui-pestanas y controles ui-control dentro de x-studio.campo.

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
            <nav class="ui-pestanas -mt-2 mb-6" role="tablist">
                @foreach ($pestanas as $id => $pestana)
                    @php($conError = $errors->hasAny($pestana['campos']))
                    <button type="button" role="tab" x-on:click="pestana = '{{ $id }}'"
                        x-bind:aria-selected="pestana === '{{ $id }}'">
                        <i class="{{ $pestana['icono'] }}" aria-hidden="true"></i>
                        {{ $pestana['nombre'] }}
                        @if ($conError)
                            <span class="h-1.5 w-1.5 rounded-full bg-ui-error" data-tip="Hay algo que revisar aquí" role="img" aria-label="Hay algo que revisar aquí"></span>
                            <span class="sr-only">(hay algo que revisar)</span>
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

                    {{-- Estado: dos botones en lugar del interruptor (ui-segmentado a todo lo ancho) --}}
                    <x-studio.campo etiqueta="Estado" modelo="is_active">
                        <div class="ui-segmentado grid h-ui-control w-full grid-cols-2" role="radiogroup" aria-label="Estado del cliente">
                            @foreach ([true => ['Activo', 'bg-ui-success'], false => ['Inactivo', 'bg-ui-on-surface-muted']] as $valor => [$texto, $punto])
                                <button type="button" role="radio" aria-checked="{{ $is_active === (bool) $valor ? 'true' : 'false' }}"
                                    wire:click="$set('is_active', {{ $valor ? 'true' : 'false' }})"
                                    class="flex h-full items-center justify-center gap-2 text-ui-label-lg">
                                    <span class="h-1.5 w-1.5 rounded-full {{ $punto }}" aria-hidden="true"></span> {{ $texto }}
                                </button>
                            @endforeach
                        </div>
                    </x-studio.campo>

                    <x-studio.campo etiqueta="Notas internas" modelo="notes" class="sm:col-span-2"
                        ayuda="Solo las ve el equipo; no salen en los documentos.">
                        <textarea id="campo-notas" wire:model="notes" rows="3"
                            placeholder="Datos útiles del cliente, sedes, acuerdos…"
                            @error('notes') aria-invalid="true" @enderror
                            class="ui-control"></textarea>
                    </x-studio.campo>
                </div>
            </x-studio.seccion>
            </div>

            <div x-show="pestana === 'identidad'" x-cloak>
            <x-studio.seccion letra="A" titulo="Identidad en sus documentos"
                descripcion="Lo que este cliente aporta a lo que se le entrega: su nombre y su logotipo.">
                <div class="grid gap-5 sm:grid-cols-2">
                    {{-- Logo --}}
                    <x-studio.campo etiqueta="Logo del cliente" modelo="logo" class="sm:col-span-2">
                        <div class="flex items-center gap-4 rounded-ui border border-dashed border-ui-border-strong bg-ui-background p-4">
                            {{-- La imagen se muestra tal cual: sin filtros ni recoloreado --}}
                            <div class="flex h-16 w-24 flex-none items-center justify-center rounded-ui-sm border border-ui-border bg-ui-surface p-2">
                                @if ($logo && $logo->isPreviewable())
                                    <img src="{{ $logo->temporaryUrl() }}" alt="Logo por guardar" class="max-h-full max-w-full object-contain">
                                @elseif ($urlLogo)
                                    <img src="{{ $urlLogo }}" alt="Logo del cliente" class="max-h-full max-w-full object-contain">
                                @else
                                    <i class="ri-image-line text-2xl text-ui-on-surface-muted" aria-hidden="true"></i>
                                @endif
                            </div>

                            <div class="min-w-0 flex-1 space-y-1.5">
                                <label class="ui-btn ui-btn-secundario ui-btn-compacto cursor-pointer focus-within:ring-2 focus-within:ring-ui-primary">
                                    <i class="ri-upload-2-line" aria-hidden="true"></i>
                                    {{ $logo || $urlLogo ? 'Cambiar imagen' : 'Elegir imagen' }}
                                    <input type="file" wire:model="logo" accept="image/png,image/jpeg,image/webp" class="sr-only">
                                </label>
                                <p class="ui-ayuda">PNG, JPG o WEBP, hasta 2 MB.</p>
                                <p wire:loading wire:target="logo" class="flex items-center gap-1 text-ui-label-md text-ui-primary-text">
                                    <i class="ri-loader-4-line animate-spin" aria-hidden="true"></i> Subiendo…
                                </p>
                                @if ($logoActual)
                                    <button type="button" wire:click="quitarLogo"
                                        class="rounded-ui-xs text-ui-label-md text-ui-error hover:underline focus:outline-none focus-visible:ring-2 focus-visible:ring-ui-primary">Quitar logo</button>
                                @endif
                            </div>
                        </div>
                    </x-studio.campo>

                    {{--
                        El estilo no se elige aquí a propósito: va en cada
                        documento. Una guía de teléfonos y un manual del mismo
                        cliente son cosas distintas y pueden verse distinto.
                    --}}
                    <div class="ui-aviso ui-aviso-info sm:col-span-2">
                        <i class="ri-palette-line" aria-hidden="true"></i>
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
            <x-button type="button" variante="secundario" etiqueta="Cancelar" x-on:click="close" />
            <x-button type="button" variante="primario" icono="ri-check-line" cargando="guardar"
                :etiqueta="$clientId ? 'Guardar cambios' : 'Guardar cliente'"
                wire:click="guardar" wire:loading.attr="disabled" wire:target="guardar,logo" />
        </x-slot>
    </x-studio.modal>
</div>
