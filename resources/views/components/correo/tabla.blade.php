{{--
    Tabla de datos: cabecera gris con rótulos cortos y filas separadas por
    un filete. Para listar equipos, folios, parámetros de conexión.

    Uso:
        <x-correo.tabla :cabeceras="['Dato', 'Valor']"
                        :filas="[['Servidor', 'smtp…'], ['Puerto', '587']]"
                        :mono="[1]" />

    «mono» son los índices de columna que van en tipografía monoespaciada,
    que es lo que conviene para series, folios y direcciones: así no se
    confunden un cero y una O.
--}}
@props(['cabeceras' => [], 'filas' => [], 'mono' => []])
@inject('paleta', 'App\Services\Correo\PaletaDelCorreo')
@php
    $c = $paleta->paraLaVista();
    $sans = "-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif";
    $fija = "'SFMono-Regular',Consolas,'Liberation Mono',Menlo,monospace";
@endphp
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:14px 0; border:1px solid {{ $c['linea'] }}; border-collapse:collapse;">
    @if ($cabeceras)
        <tr>
            @foreach ($cabeceras as $cabecera)
                <td style="background-color:{{ $c['fondo'] }}; border-bottom:1px solid {{ $c['linea'] }}; padding:11px 14px; font-family:{{ $sans }}; font-size:11.5px; font-weight:700; letter-spacing:0.6px; text-transform:uppercase; color:{{ $c['tintaSuave'] }};">{{ $cabecera }}</td>
            @endforeach
        </tr>
    @endif
    @foreach ($filas as $fila)
        <tr>
            @foreach (array_values((array) $fila) as $i => $celda)
                <td style="border-bottom:1px solid {{ $c['linea'] }}; padding:12px 14px; font-family:{{ in_array($i, $mono, true) ? $fija : $sans }}; font-size:{{ in_array($i, $mono, true) ? '13.5px' : '14.5px' }}; line-height:1.5; color:{{ $c['tinta'] }};">{{ $celda }}</td>
            @endforeach
        </tr>
    @endforeach
</table>
