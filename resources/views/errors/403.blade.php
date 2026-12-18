{{-- Error 403 (fase 6.7.7): ver errors/plantilla.blade.php --}}
@include('errors.plantilla', ['codigo' => '403', 'titulo' => 'No tienes permiso para ver esta página', 'mensaje' => 'Si crees que deberías tener acceso, pídeselo a quien administra el portal.'])
