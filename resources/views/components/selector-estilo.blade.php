{{--
    Selector del estilo del entregable.

    El estilo es cómo se ve y cómo se navega el documento, con su paleta
    incluida. Se elige por para qué sirve el documento, no por de quién es.

    Las miniaturas son capturas reales del estilo, no dibujos, y se sirven
    desde admin.estilos.miniatura porque la carpeta del estilo no es pública.
--}}
@props([
    'estilos',
    'etiqueta' => 'Estilo del documento',
    'ayuda' => null,
    'vacio' => 'Usar el predeterminado',
    'verConMiContenido' => null,
])

@php
    // Para la nota de abajo: lo que hay que contar de cada estilo sin
    // ocupar espacio en la rejilla.
    $notas = $estilos->mapWithKeys(fn ($e) => [$e->id => [
        'descripcion' => $e->descripcion,
        'paquete' => $e->paquete,
    ]])->all();

    $porOmision = $estilos[App\Services\Estilo\CatalogoDeEstilos::PREDETERMINADO] ?? null;
@endphp

<div x-data="{
        elegido: @entangle($attributes->wire('model')),
        notas: @js($notas),
        nota() { return this.notas[this.elegido] ?? null },
    }">
    <label class="mb-1.5 block text-[13px] font-medium text-slate-900 dark:text-slate-200">{{ $etiqueta }}</label>

    <div class="grid grid-cols-2 gap-2.5 sm:grid-cols-3">
        {{-- No elegir ninguno: se usa el predeterminado del sistema --}}
        <label class="group cursor-pointer">
            <span class="block overflow-hidden rounded-lg border-2 transition-colors"
                :class="elegido === '' ? 'border-indigo-600' : 'border-slate-200 group-hover:border-indigo-300 dark:border-slate-700'">
                {{--
                    Sin miniatura a propósito. Enseñar aquí la del
                    predeterminado deja dos tarjetas idénticas y parece que
                    hay dos estilos: esto no es un estilo, es «no elijo».
                --}}
                <span class="flex aspect-[16/10] flex-col items-center justify-center gap-1 bg-slate-50 px-3 text-center dark:bg-slate-800">
                    <i class="ri-magic-line text-xl text-slate-400"></i>
                    @if ($porOmision)
                        <span class="text-[11px] leading-tight text-slate-500 dark:text-slate-400">
                            Hoy: {{ $porOmision->nombre }}
                        </span>
                    @endif
                </span>
            </span>

            <span class="mt-1.5 flex items-start gap-1.5">
                <input type="radio" value="" x-model="elegido"
                    class="mt-0.5 h-3.5 w-3.5 flex-none border-slate-300 text-indigo-600 focus:ring-indigo-600">
                <span class="text-[13px] font-medium leading-tight text-slate-900 dark:text-slate-100">{{ $vacio }}</span>
            </span>
        </label>

        @foreach ($estilos as $estilo)
            <label class="group cursor-pointer" title="{{ $estilo->descripcion }}">
                <span class="relative block overflow-hidden rounded-lg border-2 transition-colors"
                    :class="elegido === '{{ $estilo->id }}' ? 'border-indigo-600' : 'border-slate-200 group-hover:border-indigo-300 dark:border-slate-700'">

                    @if ($estilo->miniatura())
                        <img src="{{ route('admin.estilos.miniatura', $estilo->id).'?v='.$estilo->versionDeMiniatura() }}"
                            alt="Así se ve el estilo {{ $estilo->nombre }}" loading="lazy"
                            class="block aspect-[16/10] w-full object-cover object-left-top">
                    @else
                        <span class="flex aspect-[16/10] items-center justify-center bg-slate-50 dark:bg-slate-800">
                            <i class="ri-layout-4-line text-2xl text-slate-400"></i>
                        </span>
                    @endif

                    {{-- Palomita sobre la miniatura: se ve de un vistazo cuál está elegido --}}
                    <span class="absolute right-1.5 top-1.5 flex h-5 w-5 items-center justify-center rounded-full bg-indigo-600 text-white shadow"
                        x-show="elegido === '{{ $estilo->id }}'" x-cloak>
                        <i class="ri-check-line text-xs"></i>
                    </span>
                </span>

                <span class="mt-1.5 flex items-start gap-1.5">
                    <input type="radio" value="{{ $estilo->id }}" x-model="elegido"
                        class="mt-0.5 h-3.5 w-3.5 flex-none border-slate-300 text-indigo-600 focus:ring-indigo-600">
                    <span class="min-w-0">
                        <span class="block text-[13px] font-medium leading-tight text-slate-900 dark:text-slate-100">
                            {{ $estilo->nombre }}
                        </span>
                        @if ($estilo->para)
                            <span class="mt-0.5 block truncate text-[11px] text-slate-500 dark:text-slate-400">{{ $estilo->para }}</span>
                        @endif
                    </span>
                </span>
            </label>
        @endforeach
    </div>

    {{-- Lo que antes ocupaba cada tarjeta ahora se cuenta solo del elegido --}}
    <template x-if="nota()">
        <p class="mt-2 text-xs text-slate-500 dark:text-slate-400" x-text="nota().descripcion"></p>
    </template>

    <template x-if="nota() && ! nota().paquete">
        <p class="mt-1 flex items-start gap-1 text-[11px] text-amber-700 dark:text-amber-500">
            <i class="ri-alert-line mt-px"></i>
            No sirve para el paquete del cliente (varios documentos en un archivo).
        </p>
    </template>

    @if ($verConMiContenido)
        <a x-show="elegido"
            :href="'{{ $verConMiContenido }}{{ str_contains($verConMiContenido, '?') ? '&' : '?' }}estilo=' + elegido"
            target="_blank" rel="noopener" x-cloak
            class="mt-2 inline-flex items-center gap-1 text-xs font-medium text-indigo-700 hover:underline dark:text-indigo-400">
            Ver con mi contenido
            <i class="ri-external-link-line"></i>
        </a>
    @endif

    @if ($ayuda)
        <p class="mt-1.5 text-xs text-slate-500 dark:text-slate-400">{{ $ayuda }}</p>
    @endif

    @error($attributes->wire('model')->value())
        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
    @enderror
</div>
