{{--
    Pestañas por estado, encima de la barra de la tabla de proyectos.
    Mueven el mismo filtro «Estado» de rappasoft, así que se limpian igual.
    Editorial Sand (fase 6.5.3): patrón .ui-pestanas; el conteo, en .ui-insignia.
--}}
@php
    $conteo = $this->conteoPorEstado();
    $actual = (string) ($this->getAppliedFilterWithValue('estado') ?? '');
    $pestanas = ['' => 'Todos'] + collect(App\Enums\ProjectStatus::cases())->mapWithKeys(fn ($e) => [$e->value => $e->label()])->all();
@endphp
<div class="ui-pestanas mb-4" role="tablist" aria-label="Proyectos por estado">
    @foreach ($pestanas as $valor => $etiqueta)
        @php $activa = $actual === (string) $valor; @endphp
        <button type="button" role="tab" aria-selected="{{ $activa ? 'true' : 'false' }}"
            wire:click="verEstado('{{ $valor }}')">
            {{ $etiqueta }}
            <span @class(['ui-insignia tabular-nums', 'ui-insignia-marca' => $activa])>{{ $conteo[$valor] ?? 0 }}</span>
        </button>
    @endforeach
</div>
