{{-- Título de un apartado, en el color de marca. --}}
@inject('paleta', 'App\Services\Correo\PaletaDelCorreo')
@php($c = $paleta->paraLaVista())
<p style="margin:24px 0 12px 0; font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif; font-size:16px; font-weight:700; line-height:1.4; color:{{ $c['marca'] }};">{{ $slot }}</p>
