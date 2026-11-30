{{--
    El recuadro tintado con filete a la izquierda: lo que la persona tiene
    que retener aunque no lea el resto.
--}}
@inject('paleta', 'App\Services\Correo\PaletaDelCorreo')
@php($c = $paleta->paraLaVista())
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:18px 0;">
    <tr>
        <td style="background-color:{{ $c['tinte'] }}; border-left:4px solid {{ $c['marca'] }}; padding:14px 18px; font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif; font-size:14.5px; line-height:1.6; color:{{ $c['tinta'] }};">
            {{ $slot }}
        </td>
    </tr>
</table>
