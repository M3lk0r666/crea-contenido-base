{{-- Error 5xx (fase 6.7.7): ver errors/plantilla.blade.php --}}
@include('errors.plantilla', ['codigo' => $exception->getStatusCode(), 'titulo' => 'El portal no está disponible', 'mensaje' => 'Ocurrió un problema en el servidor. Inténtalo de nuevo en unos minutos.'])
