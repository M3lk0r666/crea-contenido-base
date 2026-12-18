{{--
    Selector del estilo del entregable. Marco en Editorial Sand (fase 6.3.6);
    las miniaturas no se recolorean.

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
    <label class="ui-label mb-1.5">{{ $etiqueta }}</label>

    <div class="grid grid-cols-2 gap-2.5 sm:grid-cols-3">
        {{-- No elegir ninguno: se usa el predeterminado del sistema --}}
        <label class="group cursor-pointer">
            <span class="block overflow-hidden rounded-ui border-2 transition-colors duration-ui-state"
                :class="elegido === '' ? 'border-ui-primary' : 'border-ui-border group-hover:border-ui-border-strong'">
                {{--
                    Sin miniatura a propósito. Enseñar aquí la del
                    predeterminado deja dos tarjetas idénticas y parece que
                    hay dos estilos: esto no es un estilo, es «no elijo».
                --}}
                <span class="flex aspect-[16/10] flex-col items-center justify-center gap-1 bg-ui-surface-secondary px-3 text-center">
                    <i class="ri-magic-line text-xl text-ui-on-surface-muted" aria-hidden="true"></i>
                    @if ($porOmision)
                        <span class="text-ui-label-sm font-medium text-ui-on-surface-muted">
                            Hoy: {{ $porOmision->nombre }}
                        </span>
                    @endif
                </span>
            </span>

            <span class="mt-1.5 flex items-start gap-1.5">
                <input type="radio" value="" x-model="elegido"
                    class="ui-check mt-px flex-none">
                <span class="text-ui-label-lg text-ui-on-surface">{{ $vacio }}</span>
            </span>
        </label>

        @foreach ($estilos as $estilo)
            <label class="group cursor-pointer" data-tip="{{ $estilo->descripcion }}">
                <span class="relative block overflow-hidden rounded-ui border-2 transition-colors duration-ui-state"
                    :class="elegido === '{{ $estilo->id }}' ? 'border-ui-primary' : 'border-ui-border group-hover:border-ui-border-strong'">

                    @if ($estilo->miniatura())
                        <img src="{{ route('admin.estilos.miniatura', $estilo->id).'?v='.$estilo->versionDeMiniatura() }}"
                            alt="Así se ve el estilo {{ $estilo->nombre }}" loading="lazy"
                            class="block aspect-[16/10] w-full object-cover object-left-top">
                    @else
                        <span class="flex aspect-[16/10] items-center justify-center bg-ui-surface-secondary">
                            <i class="ri-layout-4-line text-2xl text-ui-on-surface-muted" aria-hidden="true"></i>
                        </span>
                    @endif

                    {{-- Palomita sobre la miniatura: se ve de un vistazo cuál está elegido --}}
                    <span class="absolute right-1.5 top-1.5 flex h-5 w-5 items-center justify-center rounded-full bg-ui-primary text-ui-on-primary shadow-ui-card"
                        x-show="elegido === '{{ $estilo->id }}'" x-cloak>
                        <i class="ri-check-line text-xs"></i>
                    </span>
                </span>

                <span class="mt-1.5 flex items-start gap-1.5">
                    <input type="radio" value="{{ $estilo->id }}" x-model="elegido"
                        class="ui-check mt-px flex-none">
                    <span class="min-w-0">
                        <span class="block text-ui-label-lg text-ui-on-surface">
                            {{ $estilo->nombre }}
                        </span>
                        @if ($estilo->para)
                            <span class="mt-0.5 block truncate text-ui-label-md text-ui-on-surface-muted">{{ $estilo->para }}</span>
                        @endif
                    </span>
                </span>
            </label>
        @endforeach
    </div>

    {{-- Lo que antes ocupaba cada tarjeta ahora se cuenta solo del elegido --}}
    <template x-if="nota()">
        <p class="ui-ayuda mt-2" x-text="nota().descripcion"></p>
    </template>

    <template x-if="nota() && ! nota().paquete">
        <p class="mt-1 flex items-start gap-1 text-ui-label-md text-ui-warning">
            <i class="ri-alert-line mt-px" aria-hidden="true"></i>
            No sirve para el paquete del cliente (varios documentos en un archivo).
        </p>
    </template>

    @if ($verConMiContenido)
        <a x-show="elegido"
            :href="'{{ $verConMiContenido }}{{ str_contains($verConMiContenido, '?') ? '&' : '?' }}estilo=' + elegido"
            target="_blank" rel="noopener" x-cloak
            class="mt-2 inline-flex items-center gap-1 rounded-ui-xs text-ui-label-md text-ui-primary-text hover:underline focus:outline-none focus-visible:ring-2 focus-visible:ring-ui-primary">
            Ver con mi contenido
            <i class="ri-external-link-line" aria-hidden="true"></i>
        </a>
    @endif

    @if ($ayuda)
        <p class="ui-ayuda mt-1.5">{{ $ayuda }}</p>
    @endif

    @error($attributes->wire('model')->value())
        <p class="ui-error mt-1">{{ $message }}</p>
    @enderror
</div>
