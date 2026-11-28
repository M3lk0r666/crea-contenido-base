{{--
    Estilos del PDF.

    Es una hoja aparte a propósito: Dompdf no entiende flex ni grid ni las
    variables CSS, así que aquí los colores del estilo se escriben ya resueltos
    y el diseño es de bloques y tablas. La tipografía es DejaVu Sans porque es
    la que Dompdf trae incrustada y dibuja bien los acentos.
--}}
@php
    // Los mismos papeles que en el documento web:
    // principal = estructura y títulos; secundario = etiquetas, ruta y notas;
    // acento = portada, enlaces y adjuntos.
    $variables = \App\Services\Estilo\VariablesDelEstilo::class;
    $primario = $paleta['primario'] ?? '#FF7F00';
    $secundario = $paleta['secundario'] ?? '#FB983C';
    $acento = $paleta['acento'] ?? '#A31F36';
    $suave = $variables::aclarar($primario, 0.92);
    $tenue = $variables::aclarar($primario, 0.96);
    $secundarioSuave = $variables::aclarar($secundario, 0.9);
    $acentoSuave = $variables::aclarar($acento, 0.92);
@endphp
@@page { margin: 2.4cm 1.9cm 2.1cm; }

/* Dompdf no entiende box-sizing: todo el ancho aquí se calcula al modo
   antiguo, con el relleno sumándose. Por eso ningún bloque lleva ancho fijo. */
body {
    font-family: "DejaVu Sans", sans-serif;
    font-size: 10pt;
    line-height: 1.5;
    color: #1F2124;
    margin: 0;
}

/* --- Encabezado y pie que se repiten en cada hoja --- */
#encabezado {
    position: fixed;
    top: -1.5cm; left: 0; right: 0;
    border-bottom: 1.5pt solid {{ $primario }};
    padding-bottom: 4pt;
    font-size: 7.5pt;
    color: #7A7D83;
}
#encabezado .doc { font-weight: bold; color: {{ $primario }}; }
#encabezado .der { text-align: right; }

#pie {
    position: fixed;
    bottom: -1.35cm; left: 0; right: 0;
    border-top: .5pt solid #E4E5E8;
    padding-top: 4pt;
    font-size: 7.5pt;
    color: #7A7D83;
}

/* --- Portada --- */
.portada { page-break-after: always; }
.portada .logos { margin-bottom: 2.4cm; }
.portada .logos img { max-height: 48pt; }
.portada h1 {
    font-size: 26pt;
    line-height: 1.2;
    margin: 0 0 8pt;
    color: #1F2124;
    border-left: 5pt solid {{ $acento }};
    padding-left: 12pt;
}
.portada .subtitulo {
    font-size: 13pt;
    color: #4A4D52;
    margin: 0 0 2.2cm;
    padding-left: 17pt;
}
.portada .datos {
    font-size: 9pt;
    color: #7A7D83;
    border-top: .5pt solid #E4E5E8;
    padding-top: 10pt;
}
.portada .datos b { color: #4A4D52; }

/* --- Índice --- */
.indice { page-break-after: always; }
.indice h2, .seccion h2 {
    font-size: 15pt;
    margin: 0 0 14pt;
    padding-bottom: 6pt;
    border-bottom: 1.5pt solid {{ $primario }};
    color: {{ $primario }};
}
.indice .grupo { margin-bottom: 14pt; }
.indice .grupo .titulo {
    font-weight: bold;
    font-size: 10.5pt;
    background: {{ $secundarioSuave }};
    border-left: 3pt solid {{ $secundario }};
    padding: 4pt 8pt;
    margin-bottom: 5pt;
}
.indice ul { margin: 0; padding-left: 20pt; list-style: none; }
.indice li { margin: 2pt 0; font-size: 9.5pt; }
.indice a { color: #1F2124; text-decoration: none; }
.indice .cat { color: #7A7D83; font-size: 8.5pt; }

/* --- Sección --- */
.seccion { page-break-before: always; }
.seccion .descripcion { color: #4A4D52; margin: 0 0 6pt; }
.seccion .cuantas { color: #7A7D83; font-size: 9pt; }

/* --- Página de contenido --- */
.pagina { page-break-before: always; }
.pagina .cabecera {
    border-bottom: .5pt solid #E4E5E8;
    padding-bottom: 8pt;
    margin-bottom: 12pt;
}
.pagina .categoria {
    font-size: 8pt;
    color: {{ $secundario }};
    font-weight: bold;
    margin: 0 0 3pt;
}
.pagina h3 { font-size: 14pt; margin: 0 0 5pt; color: #1F2124; }
.pagina .resumen { color: #4A4D52; margin: 0 0 6pt; }
.pagina .ruta {
    background: {{ $secundarioSuave }};
    border-left: 3pt solid {{ $secundario }};
    padding: 5pt 8pt;
    font-size: 8.5pt;
    color: #4A4D52;
    margin: 0;
}
.pagina .ruta b { color: {{ $secundario }}; }
.pagina .borrador {
    background: #FFF8E1;
    border: .5pt solid #F3D88A;
    padding: 5pt 8pt;
    font-size: 8.5pt;
    margin: 0 0 8pt;
}

/* --- El contenido de la página --- */
.documento h2 {
    font-size: 12pt;
    margin: 14pt 0 5pt;
    padding-left: 7pt;
    border-left: 3pt solid {{ $primario }};
    color: #1F2124;
}
.documento h3 { font-size: 10.5pt; margin: 11pt 0 4pt; }
.documento p { margin: 5pt 0; }
.documento strong { font-weight: bold; }
.documento a { color: {{ $acento }}; text-decoration: underline; }

/* Dompdf dibuja bien los marcadores nativos; los de ::before no. */
.documento ol { margin: 6pt 0; padding-left: 22pt; list-style: decimal; }
.documento ul { margin: 6pt 0; padding-left: 22pt; list-style: disc; }
.documento ol > li { color: #1F2124; }
.documento li { margin: 2pt 0; }
.documento ol > li::before { content: none; }

/* La captura y sus pasos: apilados, nunca partidos entre hojas. */
.pantalla {
    margin: 10pt 0;
    padding: 0;
    border: .5pt solid #E4E5E8;
    page-break-inside: avoid;
}
.pantalla-imagen { padding: 6pt; background: {{ $tenue }}; border-top: 2pt solid {{ $primario }}; text-align: center; }
.pantalla-imagen img { max-width: 100%; }
.pantalla-pasos { padding: 6pt 10pt; }
.pantalla-pasos ol { margin: 0; }

.documento p img, .documento li img { max-width: 100%; }
.documento img[data-faltante] { display: none; }

.nota {
    border: .5pt solid {{ $secundarioSuave }};
    border-left: 3pt solid {{ $secundario }};
    background: {{ $secundarioSuave }};
    padding: 7pt 9pt;
    margin: 8pt 0;
    page-break-inside: avoid;
}
.nota p { margin: 0; }
.nota-consejo { background: #ECFDF5; border-color: #A7F3D0; border-left-color: #059669; }
.nota-recuerda { background: {{ $suave }}; border-color: {{ $primario }}; border-left-color: {{ $primario }}; }
.nota-advertencia { background: #FFF3E6; border-color: #FFD3A6; border-left-color: #D97706; }
.nota-tecnico { background: #F1F5F9; border-color: #CBD5E1; border-left-color: #475569; }
.nota-pendiente { background: #FFF8E1; border-color: #F3D88A; border-left-color: #CA8A04; }
.nota-comprobacion { background: #F0FDFA; border-color: #99F6E4; border-left-color: #0D9488; }
.nota-profundizar { background: #F5F3FF; border-color: #DDD6FE; border-left-color: #6D28D9; }
.nota-paso-importante { background: #FFF1F2; border-color: #FECDD3; border-left-color: #BE123C; }

.documento table {
    width: 100%;
    border-collapse: collapse;
    margin: 8pt 0;
    font-size: 9pt;
}
.documento th {
    background: {{ $suave }};
    text-align: left;
    padding: 5pt 7pt;
    border-bottom: 1pt solid {{ $primario }};
    color: #464555;
    font-weight: bold;
}
.documento td { padding: 5pt 7pt; border-bottom: .5pt solid #E4E5E8; vertical-align: top; }
.documento code {
    font-family: "DejaVu Sans Mono", monospace;
    font-size: 8.5pt;
    color: {{ $primario }};
    background: {{ $suave }};
    padding: 1pt 3pt;
}
.documento hr { border: 0; border-top: .5pt solid #E4E5E8; margin: 12pt 0; }

/* En papel no se descarga nada: el adjunto se nombra y se avisa. */
.documento a.adjunto {
    display: block;
    border: .5pt solid #E4E5E8;
    background: {{ $acentoSuave }};
    padding: 5pt 8pt;
    margin: 6pt 0;
    font-size: 9pt;
    text-decoration: none;
    color: #4A4D52;
}

.aviso-previa {
    background: #FFF8E1;
    border: 1pt solid #F3D88A;
    padding: 8pt 10pt;
    margin: 0 0 14pt;
    font-size: 9pt;
}
