{{--
    Importar una guía de Word.

    El árbol que se muestra aquí es el mismo que imprime contenido:validar-word,
    porque sale de la misma clase: si enseñara una estructura distinta de la que
    se va a escribir, el repaso no serviría de nada.
--}}
@php
    $control = 'w-full rounded-lg border border-slate-200 bg-white text-sm text-slate-900 transition-shadow focus:border-indigo-600 focus:ring-[3px] focus:ring-indigo-600/15 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100';
    $niveles = [
        'error' => ['ERROR', 'text-red-700 dark:text-red-400', 'border-red-200 bg-red-50 dark:border-red-500/30 dark:bg-red-500/10'],
        'aviso' => ['AVISO', 'text-amber-700 dark:text-amber-400', 'border-amber-200 bg-amber-50 dark:border-amber-500/30 dark:bg-amber-500/10'],
        'sugerencia' => ['MEJORA', 'text-slate-500 dark:text-slate-400', 'border-slate-200 bg-slate-50 dark:border-slate-700 dark:bg-slate-800/50'],
    ];
@endphp
<div>
    <x-studio.modal wire:model="abierto" ancho="4xl"
        titulo="Importar una guía de Word"
        subtitulo="Se revisa el documento, se te muestra cómo quedaría y solo entonces se importa.">

        @if ($resultado)
            {{-- Ya importado: lo único que importa es el enlace al proyecto --}}
            <div class="space-y-4">
                <div class="flex items-start gap-3 rounded-lg border border-emerald-200 bg-emerald-50 p-4 dark:border-emerald-500/30 dark:bg-emerald-500/10">
                    <i class="ri-check-line mt-0.5 text-lg text-emerald-600 dark:text-emerald-400"></i>
                    <div class="min-w-0">
                        <p class="text-sm font-medium text-emerald-900 dark:text-emerald-200">
                            {{ $resultado['nombre'] }}
                        </p>
                        <p class="mt-0.5 text-[13px] text-emerald-800 dark:text-emerald-300">
                            {{ $resultado['secciones'] }} {{ $resultado['secciones'] === 1 ? 'sección' : 'secciones' }},
                            {{ $resultado['paginas'] }} {{ $resultado['paginas'] === 1 ? 'página' : 'páginas' }}
                            y {{ $resultado['medios'] }} archivos.
                        </p>
                    </div>
                </div>

                @if ($resultado['avisos'])
                    <ul class="space-y-1.5">
                        @foreach ($resultado['avisos'] as $aviso)
                            <li class="flex gap-2 text-[13px] text-amber-800 dark:text-amber-300">
                                <i class="ri-information-line mt-0.5"></i><span>{{ $aviso }}</span>
                            </li>
                        @endforeach
                    </ul>
                @endif

                <p class="text-xs text-slate-500 dark:text-slate-400">
                    La carpeta intermedia quedó en <code class="font-mono">{{ $resultado['carpeta'] }}</code>,
                    por si hace falta revisarla o volver a importarla con ajustes.
                </p>
            </div>
        @else
            <div class="space-y-7">
                <x-studio.seccion letra="A" titulo="De quién es"
                    descripcion="La guía entra como un proyecto nuevo de ese cliente.">
                    <x-studio.campo etiqueta="Cliente" modelo="clientId" requerido>
                        <select wire:model="clientId" class="{{ $control }} h-11 px-3 @error('clientId') !border-red-500 @enderror">
                            <option value="">Elegir cliente…</option>
                            @foreach ($clientes as $cliente)
                                <option value="{{ $cliente->id }}">{{ $cliente->name }}</option>
                            @endforeach
                        </select>
                    </x-studio.campo>

                    <x-studio.campo etiqueta="Creadores asignados" modelo="creadores"
                        ayuda="Sin creadores, el proyecto solo lo verán los administradores.">
                        <div class="max-h-36 space-y-1 overflow-y-auto rounded-lg border border-slate-200 p-2 dark:border-slate-700">
                            @foreach ($usuarios as $usuario)
                                <label class="flex cursor-pointer items-center gap-2 rounded px-1.5 py-1 text-[13px] hover:bg-slate-50 dark:hover:bg-slate-800">
                                    <input type="checkbox" wire:model="creadores" value="{{ $usuario['id'] }}"
                                        class="h-4 w-4 rounded border-[1.5px] border-slate-300 text-indigo-600 focus:ring-indigo-500">
                                    <span class="text-slate-900 dark:text-slate-100">{{ $usuario['name'] }}</span>
                                    <span class="truncate text-xs text-slate-400">{{ $usuario['email'] }}</span>
                                </label>
                            @endforeach
                        </div>
                    </x-studio.campo>
                </x-studio.seccion>

                <x-studio.seccion letra="B" titulo="El documento"
                    descripcion="Solo .docx. Se revisa en cuanto lo subas; puedes corregir el Word y volver a subirlo las veces que haga falta.">
                    <input type="file" wire:model="archivo" accept=".docx"
                        class="{{ $control }} p-2.5 file:mr-3 file:rounded-md file:border-0 file:bg-indigo-50 file:px-3 file:py-1.5 file:text-[13px] file:font-medium file:text-indigo-700 dark:file:bg-indigo-500/10 dark:file:text-indigo-300">

                    <p wire:loading wire:target="archivo" class="mt-2 flex items-center gap-2 text-[13px] text-slate-500">
                        <i class="ri-loader-4-line animate-spin"></i> Subiendo y revisando…
                    </p>

                    @error('archivo')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror

                    @if ($error)
                        <div class="mt-3 flex gap-2.5 rounded-lg border border-red-200 bg-red-50 px-3.5 py-3 text-[13px] text-red-900 dark:border-red-500/30 dark:bg-red-500/10 dark:text-red-200">
                            <i class="ri-error-warning-line text-base leading-5"></i>
                            <p>{{ $error }}</p>
                        </div>
                    @endif
                </x-studio.seccion>

                @if ($revision)
                    <x-studio.seccion letra="C" titulo="Así quedaría"
                        descripcion="Revisa que el reparto en secciones y páginas sea el que esperas.">
                        <div class="rounded-lg border border-slate-200 p-4 dark:border-slate-700">
                            <p class="mb-3 text-sm font-semibold text-slate-900 dark:text-slate-100">
                                {{ $revision['titulo'] }}
                                @unless ($revision['tituloPropio'])
                                    <span class="ml-1 text-xs font-normal text-slate-400">(del nombre del archivo)</span>
                                @endunless
                            </p>

                            @forelse ($revision['arbol'] as $seccion)
                                <div class="mb-3 last:mb-0">
                                    <p class="text-[13px] font-medium text-indigo-700 dark:text-indigo-300">{{ $seccion['nombre'] }}</p>
                                    <ul class="mt-1 space-y-0.5">
                                        @forelse ($seccion['paginas'] as $pagina)
                                            <li class="flex flex-wrap items-baseline gap-x-2 pl-3 text-[13px] text-slate-700 dark:text-slate-300">
                                                <span>· {{ $pagina['titulo'] }}</span>
                                                <span class="text-xs text-slate-400">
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
                                            <li class="pl-3 text-[13px] text-amber-700 dark:text-amber-400">· sin páginas dentro</li>
                                        @endforelse
                                    </ul>
                                </div>
                            @empty
                                <p class="text-[13px] text-amber-700 dark:text-amber-400">No se pudo armar ninguna sección.</p>
                            @endforelse

                            <p class="mt-3 border-t border-slate-100 pt-2 text-xs text-slate-500 dark:border-slate-800 dark:text-slate-400">
                                {{ $revision['imagenes']['aprovechables'] }} capturas de
                                {{ $revision['imagenes']['total'] }} imágenes en el archivo.
                            </p>
                        </div>

                        @if ($revision['hallazgos'])
                            <div class="space-y-2">
                                @foreach ($revision['hallazgos'] as $hallazgo)
                                    @php([$etiqueta, $colorTexto, $colorCaja] = $niveles[$hallazgo['nivel']] ?? $niveles['sugerencia'])
                                    <div class="rounded-lg border px-3.5 py-2.5 {{ $colorCaja }}">
                                        <p class="text-[13px] text-slate-800 dark:text-slate-200">
                                            <span class="mr-1.5 text-[11px] font-bold uppercase tracking-wide {{ $colorTexto }}">{{ $etiqueta }}</span>
                                            {{ $hallazgo['mensaje'] }}
                                        </p>
                                        @if ($hallazgo['ubicacion'] || $hallazgo['donde'])
                                            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                                                {{ collect([$hallazgo['ubicacion'], $hallazgo['donde']])->filter()->implode('  ·  ') }}
                                            </p>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </x-studio.seccion>
                @endif
            </div>
        @endif

        <x-slot name="pie">
            <p class="mr-auto text-[13px]">
                @if ($revision && ! $revision['sirve'])
                    <span class="text-red-600 dark:text-red-400">
                        <i class="ri-error-warning-line"></i> Corrige los errores en Word y vuelve a subirlo.
                    </span>
                @elseif ($revision && ! $resultado)
                    <span class="text-emerald-700 dark:text-emerald-400">
                        <i class="ri-check-line"></i> {{ $revision['paginas'] }} páginas listas para importar.
                    </span>
                @endif
            </p>

            @if ($resultado)
                <button type="button" wire:click="limpiar"
                    class="inline-flex h-10 items-center rounded-lg border border-slate-200 bg-white px-4 text-sm font-medium text-slate-900 transition-colors hover:border-slate-300 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100 dark:hover:bg-slate-800">
                    Importar otra
                </button>
                <a href="{{ route('admin.projects.content', $resultado['id']) }}"
                    class="inline-flex h-10 items-center gap-2 rounded-lg bg-indigo-600 px-4 text-sm font-medium text-white shadow-sm transition-colors hover:bg-indigo-700">
                    <i class="ri-arrow-right-line"></i> Abrir el proyecto
                </a>
            @else
                <button type="button" x-on:click="close"
                    class="inline-flex h-10 items-center rounded-lg border border-slate-200 bg-white px-4 text-sm font-medium text-slate-900 transition-colors hover:border-slate-300 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100 dark:hover:bg-slate-800">
                    Cancelar
                </button>
                <button type="button" wire:click="importar" wire:loading.attr="disabled" wire:target="importar,archivo"
                    @disabled(! ($revision['sirve'] ?? false))
                    class="inline-flex h-10 items-center gap-2 rounded-lg bg-indigo-600 px-4 text-sm font-medium text-white shadow-sm transition-colors hover:bg-indigo-700 disabled:cursor-not-allowed disabled:opacity-50">
                    <i class="ri-loader-4-line animate-spin" wire:loading wire:target="importar"></i>
                    <i class="ri-download-2-line" wire:loading.remove wire:target="importar"></i>
                    Importar
                </button>
            @endif
        </x-slot>
    </x-studio.modal>
</div>
