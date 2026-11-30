{{-- Un párrafo del cuerpo. --}}
@inject('paleta', 'App\Services\Correo\PaletaDelCorreo')
@php($c = $paleta->paraLaVista())
<p style="margin:0 0 14px 0; font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif; font-size:15px; line-height:1.6; color:{{ $c['tinta'] }};">{{ $slot }}</p>
