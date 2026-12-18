{{-- Error 429 (fase 6.7.7): ver errors/plantilla.blade.php --}}
@include('errors.plantilla', ['codigo' => '429', 'titulo' => 'Demasiadas solicitudes', 'mensaje' => 'Has realizado demasiadas solicitudes. Espera un momento antes de intentarlo nuevamente.'])
