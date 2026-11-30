{{--
    Lista con viñetas. Va como tabla y no como <ul> porque Outlook le pone
    sangrías propias a las listas y descuadra el margen del cuerpo.
--}}
@props(['items' => []])
@inject('paleta', 'App\Services\Correo\PaletaDelCorreo')
@php
    $c = $paleta->paraLaVista();
    $sans = "-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif";
@endphp
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:10px 0 16px 0;">
    @foreach ($items as $item)
        <tr>
            <td width="18" valign="top" style="padding:3px 0 3px 4px; font-family:{{ $sans }}; font-size:15px; line-height:1.6; color:{{ $c['marca'] }};">&bull;</td>
            <td style="padding:3px 0; font-family:{{ $sans }}; font-size:15px; line-height:1.6; color:{{ $c['tinta'] }};">{{ $item }}</td>
        </tr>
    @endforeach
</table>
