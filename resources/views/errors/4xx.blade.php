{{-- Error 4xx (fase 6.7.7): ver errors/plantilla.blade.php --}}
@include('errors.plantilla', ['codigo' => $exception->getStatusCode(), 'titulo' => 'No se pudo completar la solicitud', 'mensaje' => 'Revisa la dirección o vuelve a la página anterior.'])
