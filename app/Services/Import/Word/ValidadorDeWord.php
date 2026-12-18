<?php

namespace App\Services\Import\Word;

use ZipArchive;

/**
 * Revisa que un .docx cumpla el mínimo para poder importarse.
 *
 * El contrato completo está en claude/IMPORTAR-DOCUMENTOS.md. La idea: en vez
 * de adivinar la estructura con heurísticas frágiles —los documentos reales
 * resultaron tener 1 estilo de título en 141 párrafos— se le pide un mínimo al
 * documento y se avisa de lo que falta antes de convertir nada.
 *
 * Lo más útil que devuelve no son los avisos sino el árbol: ver las secciones
 * y páginas que saldrían permite corregir el Word y volver a revisar, sin
 * tocar la base.
 */
class ValidadorDeWord
{
    /*
     * Casi no se filtra, y es a propósito.
     *
     * Las dos versiones anteriores perdían contenido: pedir 250x120 tiraba
     * barras de herramientas y menús verticales, y pedir 10 000 px² de área
     * seguía tirando botones de 154x64. Peor aún, descartaba los iconos en
     * línea, que este sistema sí admite —la guía de escritura los usa:
     * «Presione el botón ![Altavoz](…) para contestar».
     *
     * Lo único que de verdad sobra es el membrete de la plantilla, y eso se
     * detecta porque se repite en cada página, no por su tamaño. Así que aquí
     * solo se descarta lo degenerado: un filete de 2 px o una tira imposible.
     */
    private const LADO_MINIMO = 8;

    private const PROPORCION_MAXIMA = 50.0;

    public function __construct(
        private readonly LectorDeWord $lector,
        private readonly EstructuraDeWord $estructura,
    ) {}

    /**
     * @param  string|null  $nombreDelArchivo  nombre del documento sin extensión, para cuando no
     *                                         trae estilo «Título». Desde el portal hay que pasarlo:
     *                                         $ruta es el temporal de Livewire, con un nombre aleatorio
     *                                         (T-41). Si falta, se usa el nombre de $ruta (consola).
     */
    public function revisar(string $ruta, ?string $nombreDelArchivo = null): RevisionDelDocumento
    {
        $deRespaldo = filled($nombreDelArchivo) ? $nombreDelArchivo : pathinfo($ruta, PATHINFO_FILENAME);

        $bloques = $this->lector->leer($ruta);

        $titulo = $this->tituloDelDocumento($bloques);
        $hallazgos = [];

        /*
         * El denominador es la última posición del cuerpo, no cuántos bloques
         * sobrevivieron: el lector descarta los párrafos vacíos y la Guía de
         * OneDrive tiene 213 de 252. Contarlos daba «párrafo 151 de 67».
         */
        $total = $bloques ? max(array_map(fn (BloqueDeWord $b) => $b->posicion, $bloques)) : 0;

        $titulos = array_values(array_filter($bloques, fn (BloqueDeWord $b) => $b->tipo === 'titulo'));
        $conTexto = array_values(array_filter($titulos, fn (BloqueDeWord $b) => $b->texto !== ''));
        $vacios = count($titulos) - count($conTexto);
        $niveles = array_unique(array_map(fn (BloqueDeWord $b) => $b->nivel, $conTexto));

        // ---------------- Regla 1: el título del documento ----------------
        if ($titulo === null) {
            $primero = $conTexto[0]->texto ?? null;

            $hallazgos[] = new Hallazgo(
                'aviso',
                'Ningún párrafo tiene el estilo «Título», así que el proyecto se llamará como el archivo. '
                .'Para ponerle nombre propio: escribe el título al principio del documento y, con el '
                .'cursor en él, elige el estilo «Título» (no «Título 1»).',
                $primero !== null ? 'Iría antes de «'.$primero.'»' : null,
            );
        }

        // ---------------- Regla 2: al menos un Título 1 ----------------
        if (! $conTexto) {
            $hallazgos[] = new Hallazgo(
                'error',
                'El documento no tiene ningún título con estilo. Marca al menos uno como «Título 1».',
            );
        } elseif (! in_array(1, $niveles, true)) {
            $hallazgos[] = new Hallazgo(
                'error',
                'Hay títulos, pero ninguno de nivel 1. El primer nivel tiene que ser «Título 1».',
            );
        }

        // ---------------- Regla 4: sin títulos vacíos ----------------
        /*
         * Uno por uno y con su ubicación: en un documento de 250 párrafos,
         * «hay 2 títulos vacíos» no alcanza para encontrarlos.
         *
         * Y el aviso dice cómo borrarlos de verdad, porque es la trampa: si
         * se selecciona el texto y se borra, el párrafo sigue ahí con el
         * estilo de título puesto, y el validador lo vuelve a marcar.
         */
        foreach ($titulos as $titulo_) {
            if ($titulo_->texto !== '') {
                continue;
            }

            $hallazgos[] = new Hallazgo(
                'error',
                'Título '.$titulo_->nivel.' vacío, usado como separador. Bórralo con el cursor al '
                .'principio del párrafo y Retroceso, o ponle el estilo «Normal». Si solo borras el '
                .'texto, el párrafo sigue siendo un título y vuelve a salir este error.',
                $this->textoAnterior($bloques, $titulo_->posicion),
                $titulo_->posicion,
                $total,
            );
        }

        // ---------------- Lo que parece título y no lo es ----------------
        /*
         * Una negrita suelta puede ser un apartado sin marcar o el pie de la
         * captura que sigue. Desde aquí no hay forma de saberlo, así que el
         * aviso plantea las dos y no empuja a ninguna: decir «márcalo como
         * Título» a secas hacía que un pie de imagen acabara de página.
         */
        $lista = array_values($bloques);

        foreach ($lista as $i => $bloque) {
            if (! $bloque->pareceTitulo()) {
                continue;
            }

            $sigueUnaCaptura = ($lista[$i + 1] ?? null)?->tipo === 'imagen';

            $hallazgos[] = new Hallazgo(
                'sugerencia',
                $sigueUnaCaptura
                    ? 'Está en negritas y lo que sigue es una captura. Si encabeza un procedimiento, '
                      .'márcalo como «Título 2»; si es el pie de esa captura, déjalo como está: se '
                      .'importa como el texto que la presenta.'
                    : 'Está en negritas y parece un apartado sin marcar. Si encabeza un procedimiento, '
                      .'márcalo como «Título 1» o «Título 2»; si no, déjalo como está.',
                $bloque->texto,
                $bloque->posicion,
                $total,
            );
        }

        // ---------------- Contenido antes del primer título ----------------
        $primerTitulo = $conTexto[0]->posicion ?? null;
        $huerfanos = array_filter(
            $bloques,
            fn (BloqueDeWord $b) => in_array($b->tipo, ['parrafo', 'paso', 'vineta', 'nota'], true)
                && ($primerTitulo === null || $b->posicion < $primerTitulo),
        );

        if ($primerTitulo !== null && $huerfanos) {
            $primerHuerfano = reset($huerfanos);

            $hallazgos[] = new Hallazgo(
                'aviso',
                count($huerfanos).' '.(count($huerfanos) === 1 ? 'párrafo está' : 'párrafos están')
                .' antes del primer título («'.($conTexto[0]->texto ?? '').'») y se '
                .(count($huerfanos) === 1 ? 'perdería' : 'perderían')
                .'. Ponles un título encima o muévelos debajo de uno.',
                'Empieza en: '.$this->recorte($primerHuerfano->texto),
                $primerHuerfano->posicion,
                $total,
            );
        }

        // ---------------- Notas y pasos: solo informativo ----------------
        $pasosAMano = count(array_filter($bloques, fn (BloqueDeWord $b) => $b->tipo === 'paso' && $b->aMano));

        $aMano = array_values(array_filter($bloques, fn (BloqueDeWord $b) => $b->tipo === 'paso' && $b->aMano));

        if ($aMano) {
            $ejemplos = array_map(fn (BloqueDeWord $b) => $this->recorte($b->texto, 40), array_slice($aMano, 0, 3));
            $resto = count($aMano) - count($ejemplos);

            $hallazgos[] = new Hallazgo(
                'sugerencia',
                count($aMano).' '.(count($aMano) === 1 ? 'paso está numerado' : 'pasos están numerados')
                .' a mano. Se '.(count($aMano) === 1 ? 'importa' : 'importan').' igual, pero como lista '
                .'numerada de Word quedan mejor.',
                implode(' · ', $ejemplos).($resto > 0 ? ' · y '.$resto.' más' : ''),
                $aMano[0]->posicion,
                $total,
            );
        }

        if (! array_filter($bloques, fn (BloqueDeWord $b) => $b->tipo === 'nota')) {
            $hallazgos[] = new Hallazgo(
                'sugerencia',
                'Ningún párrafo empieza con una palabra de nota, así que todos entrarán como texto '
                .'corrido. Si alguno es un aviso, antepónle «Advertencia:», «Consejo:», «Recuerda:», '
                .'«Comprobación:», «Para profundizar:», «Paso importante:», «Detalle técnico:» o '
                .'«Pendiente:». No es obligatorio.',
            );
        }

        $arbol = $this->arbol($bloques, $titulo ?? $deRespaldo);
        $huecas = array_values(array_filter($arbol, fn (array $s) => $s['paginas'] === []));

        if ($huecas) {
            $hallazgos[] = new Hallazgo(
                'error',
                count($huecas).' '.(count($huecas) === 1 ? 'sección se quedaría' : 'secciones se quedarían')
                .' sin páginas y su contenido se perdería: '
                .implode(', ', array_map(fn (array $s) => '«'.$s['nombre'].'»', array_slice($huecas, 0, 4)))
                .'. Ponles un «Título 2» a los procedimientos que traen dentro.',
            );
        }

        return new RevisionDelDocumento(
            titulo: $titulo ?? $deRespaldo,
            tituloPropio: $titulo !== null,
            hallazgos: $hallazgos,
            arbol: $arbol,
            imagenes: $this->imagenes($ruta),
        );
    }

    /** El último texto con contenido antes de esa posición, para ubicar un hallazgo. */
    private function textoAnterior(array $bloques, int $posicion): ?string
    {
        $anterior = null;

        foreach ($bloques as $bloque) {
            if ($bloque->posicion >= $posicion) {
                break;
            }

            if ($bloque->texto !== '') {
                $anterior = $bloque->texto;
            }
        }

        return $anterior === null ? null : 'Justo después de «'.$this->recorte($anterior).'»';
    }

    private function recorte(string $texto, int $largo = 55): string
    {
        return mb_strlen($texto) > $largo ? mb_substr($texto, 0, $largo).'…' : $texto;
    }

    private function tituloDelDocumento(array $bloques): ?string
    {
        foreach ($bloques as $bloque) {
            if ($bloque->tipo === 'titulo-documento' && $bloque->texto !== '') {
                return $bloque->texto;
            }
        }

        return null;
    }

    /**
     * El árbol con los conteos de cada página.
     *
     * La estructura la decide EstructuraDeWord, que es la misma que usa el
     * convertidor: aquí solo se cuenta lo que trae cada página.
     *
     * @param  array<int, BloqueDeWord>  $bloques
     * @return array<int, array{nombre: string, paginas: array<int, array<string, mixed>>}>
     */
    private function arbol(array $bloques, string $tituloDocumento): array
    {
        $salida = [];

        foreach ($this->estructura->armar($bloques, $tituloDocumento) as $seccion) {
            $paginas = [];

            foreach ($seccion['paginas'] as $pagina) {
                $cuenta = ['parrafos' => 0, 'pasos' => 0, 'notas' => 0, 'capturas' => 0, 'tablas' => 0];

                foreach ($pagina['bloques'] as $bloque) {
                    match ($bloque->tipo) {
                        'parrafo' => $cuenta['parrafos']++,
                        'paso', 'vineta' => $cuenta['pasos']++,
                        'nota' => $cuenta['notas']++,
                        'imagen' => $cuenta['capturas'] += max(1, count($bloque->imagenes)),
                        'tabla' => $cuenta['tablas']++,
                        default => null,
                    };
                }

                $paginas[] = ['titulo' => $pagina['titulo']] + $cuenta;
            }

            $salida[] = ['nombre' => $seccion['nombre'], 'paginas' => $paginas];
        }

        return $salida;
    }

    /**
     * Cuántas imágenes hay y cuántas sirven.
     *
     * Se descartan por tamaño (iconos), por proporción (las tiras anchas son
     * membrete) y por huella repetida (la misma imagen en cada página es
     * plantilla, no contenido).
     *
     * @return array{total: int, distintas: int, aprovechables: int, descartadas: int}
     */
    private function imagenes(string $ruta): array
    {
        $zip = new ZipArchive;

        if ($zip->open($ruta) !== true) {
            return ['total' => 0, 'distintas' => 0, 'aprovechables' => 0, 'descartadas' => 0];
        }

        $huellas = [];
        $total = 0;
        $aprovechables = 0;

        for ($i = 0; $i < $zip->numFiles; $i++) {
            $nombre = $zip->getNameIndex($i);

            if (! str_starts_with((string) $nombre, 'word/media/')) {
                continue;
            }

            $total++;
            $datos = $zip->getFromIndex($i);

            if ($datos === false) {
                continue;
            }

            $huella = md5($datos);
            $repetida = isset($huellas[$huella]);
            $huellas[$huella] = true;

            $medida = @getimagesizefromstring($datos);

            if ($medida === false || $repetida) {
                continue;
            }

            [$ancho, $alto] = $medida;

            if ($this->esAprovechable((int) $ancho, (int) $alto)) {
                $aprovechables++;
            }
        }

        $zip->close();

        return [
            'total' => $total,
            'distintas' => count($huellas),
            'aprovechables' => $aprovechables,
            'descartadas' => $total - $aprovechables,
        ];
    }

    public function esAprovechable(int $ancho, int $alto): bool
    {
        if ($ancho < self::LADO_MINIMO || $alto < self::LADO_MINIMO) {
            return false;
        }

        return max($ancho / max(1, $alto), $alto / max(1, $ancho)) < self::PROPORCION_MAXIMA;
    }
}
