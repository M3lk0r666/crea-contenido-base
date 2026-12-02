{{--
    Pestañas por formato (y «Con avisos») encima de la barra de construcciones.
    Mueven los filtros «Formato» y «Avisos» de rappasoft.
    Editorial Sand (fase 6.5.5): patrón .ui-pestanas; icono por formato y conteo en .ui-insignia.
--}}
@php
    $conteo = $this->conteoPorPestana();
    $formato = (string) ($this->getAppliedFilterWithValue('formato') ?? '');
    $avisos = (string) ($this->getAppliedFilterWithValue('avisos') ?? '');
    $actual = $avisos === 'con' ? 'avisos' : ($avisos === '' ? $formato : null);
    $pestanas = [
        '' => ['Todas', null],
        'pdf' => ['PDF', 'ri-file-pdf-2-line'],
        'zip' => ['ZIP', 'ri-folder-zip-line'],
        'html' => ['HTML autocontenido', 'ri-html5-line'],
        'avisos' => ['Con avisos', 'ri-alert-line text-ui-warning'],
    ];
@endphp
<div class="ui-pestanas mb-4" role="tablist" aria-label="Construcciones por formato">
    @foreach ($pestanas as $valor => [$etiqueta, $marca])
        @php $activa = $actual === (string) $valor; @endphp
        <button type="button" role="tab" aria-selected="{{ $activa ? 'true' : 'false' }}"
            wire:click="verPestana('{{ $valor }}')">
            @if ($marca)
                <i class="{{ $marca }}" aria-hidden="true"></i>
            @endif
            {{ $etiqueta }}
            <span @class(['ui-insignia tabular-nums', 'ui-insignia-marca' => $activa])>{{ $conteo[$valor] ?? 0 }}</span>
        </button>
    @endforeach
</div>
