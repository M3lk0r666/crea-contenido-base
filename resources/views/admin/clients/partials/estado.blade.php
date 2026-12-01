{{-- Celda «Estado»: el texto dice el estado; el color y el punto solo lo refuerzan --}}
@if ($activo)
    <span class="ui-insignia ui-insignia-exito"><span class="ui-insignia-punto" aria-hidden="true"></span> Activo</span>
@else
    <span class="ui-insignia"><span class="ui-insignia-punto" aria-hidden="true"></span> Inactivo</span>
@endif
