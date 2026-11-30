{{--
    El marco de todos los correos del sistema.

    Reglas del correo, que no son las de una página web y conviene no
    olvidar: todo se maqueta con tablas, los estilos van en línea (muchos
    clientes tiran lo que hay en <style>), el ancho útil son 600 px y no
    existen flex ni grid. Por eso esto se ve más antiguo de lo que el
    proyecto acostumbra: es el formato, no descuido.

    Las metas de arriba apagan dos cosas que afean sin que uno se entere:
    que iOS reajuste el tamaño del texto, y que Outlook y Gmail conviertan
    en enlaces los números, folios y fechas que encuentran sueltos.
--}}
@props(['titulo', 'nota' => null])
@inject('ajustes', 'App\Services\Ajustes\AjustesDelSistema')
@inject('paleta', 'App\Services\Correo\PaletaDelCorreo')
@php
    $c = $paleta->paraLaVista();
    $empresa = $ajustes->obtener('empresa_nombre', config('app.name'));
    $contacto = $ajustes->obtener('empresa_correo', '');
    $tipografia = "-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif";
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="x-apple-disable-message-reformatting">
<meta name="format-detection" content="telephone=no,date=no,address=no,email=no,url=no">
<meta name="color-scheme" content="light only">
<meta name="supported-color-schemes" content="light only">
<title>{{ $titulo }}</title>
</head>
<body style="margin:0; padding:0; width:100%; background-color:{{ $c['fondo'] }};">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color:{{ $c['fondo'] }};">
<tr>
<td align="center" style="padding:24px 12px;">

    <table role="presentation" width="600" cellpadding="0" cellspacing="0" border="0" style="width:100%; max-width:600px; background-color:{{ $c['papel'] }};">

        {{-- Banda: la empresa y, debajo, de qué va este correo --}}
        <tr>
            <td style="background-color:{{ $c['marca'] }}; padding:30px 34px;">
                <div style="font-family:{{ $tipografia }}; font-size:23px; font-weight:700; line-height:1.3; color:{{ $c['sobreMarca'] }};">{{ $empresa }}</div>
                <div style="font-family:{{ $tipografia }}; font-size:16px; font-weight:600; line-height:1.4; color:{{ $c['sobreMarca'] }}; padding-top:10px;">{{ $titulo }}</div>
            </td>
        </tr>

        {{-- Cuerpo --}}
        <tr>
            <td style="padding:30px 34px 10px 34px; font-family:{{ $tipografia }}; font-size:15px; line-height:1.6; color:{{ $c['tinta'] }};">
                {{ $slot }}
            </td>
        </tr>

        {{-- Nota al pie del cuerpo, separada por una línea --}}
        @if ($nota)
            <tr>
                <td style="padding:0 34px;">
                    <div style="border-top:1px solid {{ $c['linea'] }}; padding-top:18px; padding-bottom:4px; font-family:{{ $tipografia }}; font-size:14px; line-height:1.6; color:{{ $c['tintaSuave'] }};">{{ $nota }}</div>
                </td>
            </tr>
        @endif

        <tr><td style="height:22px; line-height:22px; font-size:0;">&nbsp;</td></tr>

        {{-- Pie --}}
        <tr>
            <td align="center" style="background-color:{{ $c['fondo'] }}; padding:20px 34px; font-family:{{ $tipografia }}; font-size:12.5px; line-height:1.6; color:{{ $c['tintaSuave'] }};">
                Mensaje automático de {{ $empresa }}. Por favor no respondas a este correo.
                @if ($contacto)
                    <br>Contacto: <a href="mailto:{{ $contacto }}" style="color:{{ $c['marca'] }}; text-decoration:none;">{{ $contacto }}</a>
                @endif
            </td>
        </tr>

    </table>

</td>
</tr>
</table>
</body>
</html>
