{{--
    Importar una guía de Word.

    El árbol que se muestra aquí es el mismo que imprime contenido:validar-word,
    porque sale de la misma clase: si enseñara una estructura distinta de la que
    se va a escribir, el repaso no serviría de nada.

    Editorial Sand (fase 6.5.3): solo cambia el aspecto (tokens ui-*,
    ui-control, ui-check, ui-aviso, x-button). El importador no se toca.
--}}
@php
    // Hallazgos de la revisión: la etiqueta dice el nivel; el color lo refuerza.
    $niveles = [
        'error' => ['ERROR', 'ui-aviso ui-aviso-error', 'ri-error-warning-line'],
        'aviso' => ['AVISO', 'ui-aviso ui-aviso-aviso', 'ri-alert-line'],
        'sugerencia' => ['MEJORA', 'ui-aviso', 'ri-lightbulb-line'],
    ];
@endphp
<div>
    <x-studio.modal wire:model="abierto" ancho="4xl"
        titulo="Importar una guía de Word"
        subtitulo="Se revisa el documento, se te muestra cómo quedaría y solo entonces se importa.">

        @if ($resultado)
            {{-- Ya importado: lo único que importa es el enlace al proyecto --}}
            <div class="space-y-4">
                <div class="ui-aviso ui-aviso-exito">
                    <i class="ri-check-line" aria-hidden="true"></i>
                    <div class="min-w-0">
                        <p class="text-ui-title-sm">
                            {{ $resultado['nombre'] }}
                        </p>
                        <p class="mt-0.5 text-ui-body-sm">
                            {{ $resultado['secciones'] }} {{ $resultado['secciones'] === 1 ? 'sección' : 'secciones' }},
                            {{ $resultado['paginas'] }} {{ $resultado['paginas'] === 1 ? 'página' : 'páginas' }}
                            y {{ $resultado['medios'] }} archivos.
                        </p>
                    </div>
                </div>

                @if ($resultado['avisos'])
                    <ul class="space-y-1.5">
                        @foreach ($resultado['avisos'] as $aviso)
                            <li class="flex gap-2 text-ui-body-sm text-ui-on-surface">
                                <i class="ri-information-line mt-px text-ui-warning" aria-hidden="true"></i><span>{{ $aviso }}</span>
                            </li>
                        @endforeach
                    </ul>
                @endif

                <p class="text-ui-body-sm text-ui-on-surface-muted">
                    La carpeta intermedia quedó en <code class="font-ui-mono text-ui-mono-sm text-ui-on-surface">{{ $resultado['carpeta'] }}</code>,
                    por si hace falta revisarla o volver a importarla con ajustes.
                </p>
            </div>
        @else
            <div class="space-y-7">
                <x-studio.seccion letra="A" titulo="De quién es"
                    descripcion="La guía entra como un proyecto nuevo de ese cliente.">
                    <x-studio.campo etiqueta="Cliente" modelo="clientId" requerido>
                        <select wire:model="clientId" @error('clientId') aria-invalid="true" @enderror class="ui-control">
                            <option value="">Elegir cliente…</option>
                            @foreach ($clientes as $cliente)
                                <option value="{{ $cliente->id }}">{{ $cliente->name }}</option>
                            @endforeach
                        </select>
                    </x-studio.campo>

                    <x-studio.campo etiqueta="Creadores asignados" modelo="creadores"
                        ayuda="Sin creadores, el proyecto solo lo verán los administradores.">
                        <div class="barra-discreta max-h-36 divide-y divide-ui-border overflow-y-auto rounded-ui border border-ui-border">
                            @foreach ($usuarios as $usuario)
                                <label class="flex cursor-pointer items-center gap-2.5 px-3 py-2 transition-colors duration-ui-state hover:bg-ui-surface-secondary">
                                    <input type="checkbox" wire:model="creadores" value="{{ $usuario['id'] }}" class="ui-check">
                                    <span class="text-ui-label-lg text-ui-on-surface">{{ $usuario['name'] }}</span>
                                    <span class="truncate text-ui-body-sm text-ui-on-surface-muted">{{ $usuario['email'] }}</span>
                                </label>
                            @endforeach
                        </div>
                    </x-studio.campo>
                </x-studio.seccion>

                <x-studio.seccion letra="B" titulo="El documento"
                    descripcion="Solo .docx. Se revisa en cuanto lo subas; puedes corregir el Word y volver a subirlo las veces que haga falta.">
                    <input type="file" wire:model="archivo" accept=".docx" aria-label="Documento de Word (.docx)"
                        x-on:livewire-upload-error="$wire.subidaRechazada()"
                        @error('archivo') aria-invalid="true" @enderror
                        class="ui-control cursor-pointer text-ui-on-surface-muted file:mr-3 file:cursor-pointer file:rounded-ui-xs file:border-0 file:bg-ui-primary-soft file:px-3 file:py-1 file:text-ui-label-lg file:text-ui-on-primary-soft">

                    <p wire:loading wire:target="archivo" class="mt-2 flex items-center gap-2 text-ui-body-sm text-ui-on-surface-muted">
                        <i class="ri-loader-4-line animate-spin" aria-hidden="true"></i> Subiendo y revisando…
                    </p>

                    @error('archivo')
                        <p class="ui-error mt-1.5">{{ $message }}</p>
                    @enderror

                    @if ($error)
                        <div class="ui-aviso ui-aviso-error mt-3" role="alert">
                            <i class="ri-error-warning-line" aria-hidden="true"></i>
                            <p>{{ $error }}</p>
                        </div>
                    @endif
                </x-studio.seccion>

                @if ($revision)
                    <x-studio.seccion letra="C" titulo="Así quedaría"
                        descripcion="Revisa que el reparto en secciones y páginas sea el que esperas.">
                        <div class="ui-tarjeta-interior p-4">
                            <p class="mb-3 text-ui-title-sm text-ui-on-surface">
                                {{ $revision['titulo'] }}
                                @unless ($revision['tituloPropio'])
                                    <span class="ml-1 text-ui-body-sm font-normal text-ui-on-surface-muted">(del nombre del archivo)</span>
                                @endunless
                            </p>

                            @forelse ($revision['arbol'] as $seccion)
                                <div class="mb-3 last:mb-0">
                                    <p class="text-ui-label-lg text-ui-primary-text">{{ $seccion['nombre'] }}</p>
                                    <ul class="mt-1 space-y-0.5">
                                        @forelse ($seccion['paginas'] as $pagina)
                                            <li class="flex flex-wrap items-baseline gap-x-2 pl-3 text-ui-body-sm text-ui-on-surface">
                                                <span>· {{ $pagina['titulo'] }}</span>
                                                <span class="text-ui-label-md font-normal text-ui-on-surface-muted">
                                                    @php
                                                        $partes = [];
                                                        foreach (['parrafos' => 'párrafos', 'pasos' => 'pasos', 'notas' => 'notas', 'capturas' => 'capturas', 'tablas' => 'tablas'] as $k => $e) {
                                                            if (($pagina[$k] ?? 0) > 0) $partes[] = $pagina[$k].' '.$e;
                                                        }
                                                    @endphp
                                                    {{ $partes ? implode(', ', $partes) : 'vacía' }}
                                                </span>
                                            </li>
                                        @empty
                                            <li class="pl-3 text-ui-body-sm text-ui-warning">· sin páginas dentro</li>
                                        @endforelse
                                    </ul>
                                </div>
                            @empty
                                <p class="text-ui-body-sm text-ui-warning">No se pudo armar ninguna sección.</p>
                            @endforelse

                            <p class="mt-3 border-t border-ui-border pt-2 text-ui-body-sm text-ui-on-surface-muted">
                                {{ $revision['imagenes']['aprovechables'] }} capturas de
                                {{ $revision['imagenes']['total'] }} imágenes en el archivo.
                            </p>
                        </div>

                        @if ($revision['hallazgos'])
                            <div class="space-y-2">
                                @foreach ($revision['hallazgos'] as $hallazgo)
                                    @php([$etiqueta, $claseAviso, $iconoAviso] = $niveles[$hallazgo['nivel']] ?? $niveles['sugerencia'])
                                    <div class="{{ $claseAviso }}">
                                        <i class="{{ $iconoAviso }}" aria-hidden="true"></i>
                                        <div class="min-w-0">
                                            <p>
                                                <span class="mr-1.5 text-ui-label-sm uppercase">{{ $etiqueta }}</span>
                                                {{ $hallazgo['mensaje'] }}
                                            </p>
                                            @if ($hallazgo['ubicacion'] || $hallazgo['donde'])
                                                <p class="mt-1 text-ui-label-md font-normal opacity-90">
                                                    {{ collect([$hallazgo['ubicacion'], $hallazgo['donde']])->filter()->implode('  ·  ') }}
                                                </p>
                                            @endif
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </x-studio.seccion>
                @endif
            </div>
        @endif

        <x-slot name="pie">
            <p class="mr-auto text-ui-body-sm" role="status">
                @if ($revision && ! $revision['sirve'])
                    <span class="ui-error">
                        <i class="ri-error-warning-line" aria-hidden="true"></i> Corrige los errores en Word y vuelve a subirlo.
                    </span>
                @elseif ($revision && ! $resultado)
                    <span class="font-medium text-ui-success">
                        <i class="ri-check-line" aria-hidden="true"></i> {{ $revision['paginas'] }} páginas listas para importar.
                    </span>
                @endif
            </p>

            @if ($resultado)
                <x-button type="button" variante="secundario" etiqueta="Importar otra" wire:click="limpiar" />
                <x-button variante="primario" icono="ri-arrow-right-line" etiqueta="Abrir el proyecto"
                    href="{{ route('admin.projects.content', $resultado['id']) }}" />
            @else
                <x-button type="button" variante="secundario" etiqueta="Cancelar" x-on:click="close" />
                <x-button type="button" variante="primario" icono="ri-download-2-line" etiqueta="Importar" cargando="importar"
                    wire:click="importar" wire:loading.attr="disabled" wire:target="importar,archivo"
                    :disabled="! ($revision['sirve'] ?? false)" />
            @endif
        </x-slot>
    </x-studio.modal>
</div>
