{{-- Error 500 (fase 6.7.7): ver errors/plantilla.blade.php --}}
@include('errors.plantilla', ['codigo' => '500', 'titulo' => 'Algo salió mal', 'mensaje' => 'Ocurrió un error inesperado. Inténtalo de nuevo en unos minutos; si continúa, avisa a quien administra el portal.'])
