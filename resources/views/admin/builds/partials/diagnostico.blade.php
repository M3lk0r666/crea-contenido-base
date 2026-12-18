{{--
    Cómo salió la construcción (Editorial Sand, 6.5.5). El texto dice el estado;
    el color y el icono lo refuerzan: en proceso → info, falló → error,
    con avisos → aviso, sin avisos → éxito.
--}}
@php $avisos = count($build->avisos()); @endphp
@if ($build->status?->enProceso())
    <span class="ui-insignia ui-insignia-info">
        <i class="ri-loader-4-line animate-spin" aria-hidden="true"></i> {{ $build->status->label() }}
    </span>
@elseif ($build->status === App\Enums\BuildStatus::Fallida)
    <span class="ui-insignia ui-insignia-error" data-tip="{{ $build->error }}">
        <i class="ri-close-circle-line" aria-hidden="true"></i> Falló
    </span>
@elseif ($avisos)
    <span class="ui-insignia ui-insignia-aviso" data-tip="{{ Str::limit(implode(' · ', $build->avisos()), 400) }}">
        <i class="ri-alert-line" aria-hidden="true"></i> {{ $avisos }} {{ $avisos === 1 ? 'aviso' : 'avisos' }}
    </span>
@else
    <span class="ui-insignia ui-insignia-exito">
        <span class="ui-insignia-punto" aria-hidden="true"></span> Sin avisos
    </span>
@endif
