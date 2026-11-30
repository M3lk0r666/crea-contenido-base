{{--
    La acción principal. Va centrado y con el enlace completo debajo,
    porque hay clientes de correo que no dejan pulsar botones y porque
    quien desconfía de un botón sí copia una dirección que puede leer.
--}}
@props(['url', 'enlaceVisible' => true])
@inject('paleta', 'App\Services\Correo\PaletaDelCorreo')
@php($c = $paleta->paraLaVista())
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:22px 0;">
    <tr>
        <td align="center">
            <a href="{{ $url }}" style="display:inline-block; background-color:{{ $c['marca'] }}; color:{{ $c['sobreMarca'] }}; font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif; font-size:15px; font-weight:600; line-height:1; text-decoration:none; padding:14px 26px; border-radius:6px;">{{ $slot }}</a>
        </td>
    </tr>
    @if ($enlaceVisible)
        <tr>
            <td align="center" style="padding-top:14px; font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif; font-size:12.5px; line-height:1.6; color:{{ $c['tintaSuave'] }};">
                Si el botón no funciona, copia esta dirección en tu navegador:<br>
                <span style="color:{{ $c['marcaOscura'] }}; word-break:break-all;">{{ $url }}</span>
            </td>
        </tr>
    @endif
</table>
