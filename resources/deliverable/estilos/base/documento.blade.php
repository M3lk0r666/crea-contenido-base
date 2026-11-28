{{--
    Plantilla única del documento.
    La usan la vista previa del portal y el archivo que se entrega al cliente:
    los estilos y el comportamiento van incrustados para que el HTML funcione
    con doble clic, sin internet ni servidor.
--}}
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $documento->titulo() }}</title>

    <style>{!! $estilos !!}</style>
</head>

<body>
    @if ($documento->esVistaPrevia())
        <div class="aviso-previa">
            <strong>Vista previa</strong>
            <span>Así verá el cliente este documento.</span>
            @if ($documento->incluyeBorradores())
                <span>Se incluyen las páginas en borrador.</span>
            @else
                <span>Solo se muestran las páginas publicadas.</span>
            @endif

            @foreach ($accionesPrevia ?? [] as $accion)
                <a href="{{ $accion['href'] }}">{{ $accion['texto'] }}</a>
            @endforeach
        </div>
    @endif

    <header class="barra">
        <div class="barra-contenido">
            <button class="btn-menu" id="btn-menu" aria-label="Abrir el menú">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M4 7h16M4 12h16M4 17h16" /></svg>
            </button>

            <div class="barra-marca">
                @if ($documento->logoIzquierdo)
                    <img class="logo-izquierdo" src="{{ $documento->logoIzquierdo }}" alt="">
                @endif

                <div class="barra-titulo">
                    <b>{{ $documento->titulo() }}</b>
                    <span>{{ $documento->subtitulo() }}</span>
                </div>

                <span class="barra-cuenta" id="barra-cuenta"></span>
            </div>

            <div class="hbuscar" id="hbuscar">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round">
                    <circle cx="11" cy="11" r="7" />
                    <path d="m20 20-3.5-3.5" />
                </svg>
                <input id="hq" type="search" autocomplete="off" placeholder="Buscar procedimientos…"
                    aria-label="Buscar procedimiento">
                <kbd>Ctrl K</kbd>
                <div class="hresultados" id="hresultados"></div>
            </div>

            <div class="barra-derecha">
                <div class="tam" role="group" aria-label="Tamaño del texto">
                    <button id="tam-menos" title="Reducir el tamaño">A−</button>
                    <button id="tam-valor" title="Restablecer el tamaño automático">100%</button>
                    <button id="tam-mas" title="Aumentar el tamaño">A+</button>
                    <button id="tam-auto" title="Ajustar el tamaño a la pantalla">Auto</button>
                </div>

                @if ($documento->logoDerecho)
                    <div class="marca-cliente">
                        <img class="logo-derecho" src="{{ $documento->logoDerecho }}" alt="">
                    </div>
                @endif
            </div>
        </div>
        <div class="franja"><span></span><span></span><span></span></div>
    </header>

    <div class="app">
        <aside id="lateral">
            <div class="lateral-contenido">
                <div id="documentos"></div>
                <p class="secciones-titulo">Secciones</p>
                <div class="secciones" id="secciones"></div>
                <nav class="menu" id="menu"></nav>
            </div>
        </aside>

        <main id="principal"></main>
    </div>

    <div class="visor" id="visor">
        <button class="cerrar">Cerrar ✕</button>
        <img id="visor-imagen" alt="">
    </div>

    <script type="application/json" id="datos-documento">{!! $datos !!}</script>
    <script>{!! $script !!}</script>
</body>

</html>
