{{--
    El documento en lineal, para papel o expediente.

    No es el entregable bueno: no tiene menú ni buscador. Se hace solo cuando
    el cliente lo pide, y el orden es el mismo que el del documento web para
    que las dos versiones se puedan ir siguiendo a la par.
--}}
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>{{ $documento->titulo() }}</title>
    <style>{!! $estilos !!}</style>
</head>
<body>

<div id="encabezado">
    <table width="100%"><tr>
        <td class="doc">{{ $documento->titulo() }}</td>
        <td class="der">{{ $documento->subtitulo() }}</td>
    </tr></table>
</div>

{{-- La fecha y el número de página los dibuja Dompdf al final, cuando ya
     sabe cuántas hojas salieron. Aquí va solo el pie del documento. --}}
<div id="pie">{{ $documento->pie }}</div>

{{-- Portada --}}
<div class="portada">
    @if ($logoIzquierdo || $logoDerecho)
        <table class="logos" width="100%"><tr>
            <td>@if ($logoIzquierdo)<img src="{{ $logoIzquierdo }}" alt="">@endif</td>
            <td style="text-align: right">@if ($logoDerecho)<img src="{{ $logoDerecho }}" alt="">@endif</td>
        </tr></table>
    @endif

    <h1>{{ $documento->titulo() }}</h1>

    @if ($documento->subtitulo())
        <p class="subtitulo">{{ $documento->subtitulo() }}</p>
    @endif

    <div class="datos">
        <table width="100%"><tr>
            <td>
                @if ($documento->proyecto->version)
                    <b>Versión</b> {{ $documento->proyecto->version }} &nbsp;·&nbsp;
                @endif
                <b>{{ $documento->totalPaginas }}</b>
                {{ $documento->totalPaginas === 1 ? 'procedimiento' : 'procedimientos' }}
            </td>
            <td style="text-align: right">{{ now()->format('d/m/Y') }}</td>
        </tr></table>
    </div>
</div>

{{-- Índice --}}
<div class="indice">
    <h2>Contenido</h2>

    @if ($documento->esVistaPrevia())
        <p class="aviso-previa">
            Esta es una vista previa, no la versión que se entrega.
        </p>
    @endif

    @foreach ($secciones as $seccion)
        <div class="grupo">
            <div class="titulo">{{ $seccion['nombre'] }}</div>
            <ul>
                @foreach ($seccion['paginas'] as $pagina)
                    <li>
                        <a href="#{{ $seccion['id'] }}-{{ $pagina['id'] }}">{{ $pagina['titulo'] }}</a>
                        <span class="cat">· {{ $pagina['categoria'] }}</span>
                    </li>
                @endforeach
            </ul>
        </div>
    @endforeach
</div>

{{-- Secciones y páginas --}}
@foreach ($secciones as $seccion)
    <div class="seccion">
        <h2 id="{{ $seccion['id'] }}">{{ $seccion['nombre'] }}</h2>

        @if ($seccion['descripcion'])
            <p class="descripcion">{{ $seccion['descripcion'] }}</p>
        @endif

        <p class="cuantas">
            {{ count($seccion['paginas']) }}
            {{ count($seccion['paginas']) === 1 ? 'procedimiento' : 'procedimientos' }}
        </p>
    </div>

    @foreach ($seccion['paginas'] as $pagina)
        <div class="pagina">
            <div class="cabecera" id="{{ $seccion['id'] }}-{{ $pagina['id'] }}">
                <p class="categoria">{{ $seccion['nombre'] }} · {{ $pagina['categoria'] }}</p>
                <h3>{{ $pagina['titulo'] }}</h3>

                @if ($pagina['resumen'])
                    <p class="resumen">{{ $pagina['resumen'] }}</p>
                @endif

                @if ($pagina['ruta'])
                    <p class="ruta"><b>Dónde:</b> {{ $pagina['ruta'] }}</p>
                @endif
            </div>

            @if ($pagina['borrador'])
                <p class="borrador">Esta página está en borrador.</p>
            @endif

            <div class="documento">{!! $pagina['html'] !!}</div>
        </div>
    @endforeach
@endforeach

</body>
</html>
