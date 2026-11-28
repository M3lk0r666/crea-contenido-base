<?php

namespace App\Services\Import\Word;

use DOMDocument;
use DOMElement;
use DOMXPath;
use RuntimeException;
use ZipArchive;

/**
 * Lee un .docx y lo deja como una lista de bloques con tipo.
 *
 * Un .docx es un ZIP con XML, así que no hace falta ninguna dependencia: se
 * abre con ZipArchive y se recorre con DOMXPath, igual que el renderizador de
 * Markdown hace con el HTML.
 *
 * Detalle que cuesta caro si se ignora: los identificadores de estilo están
 * localizados. Word en español escribe «Ttulo1», no «Heading1», y quitándole
 * el acento. Lo que NO cambia es el nombre canónico que guarda styles.xml
 * («heading 1»), así que la detección va por ahí y no por el identificador.
 *
 * Esta clase no opina sobre el contenido: solo dice qué hay. Decidir si el
 * documento sirve es trabajo de ValidadorDeWord.
 */
class LectorDeWord
{
    private const NS = [
        'w' => 'http://schemas.openxmlformats.org/wordprocessingml/2006/main',
        'a' => 'http://schemas.openxmlformats.org/drawingml/2006/main',
        'r' => 'http://schemas.openxmlformats.org/officeDocument/2006/relationships',
        'rel' => 'http://schemas.openxmlformats.org/package/2006/relationships',
        'mc' => 'http://schemas.openxmlformats.org/markup-compatibility/2006',
    ];

    /**
     * Word guarda los cuadros de texto dos veces: la versión moderna en
     * «mc:Choice» y una de respaldo en «mc:Fallback», con el MISMO contenido.
     * Leer las dos duplicaba cada nota y cada título del documento.
     */
    private const SIN_RESPALDO = '[not(ancestor::mc:Fallback)]';

    /*
     * Un cuadro de texto vive dentro de un «w:r», y sus párrafos traen sus
     * propios «w:r» dentro. Recorrer «.//w:r» devolvía el de fuera y los de
     * dentro, y el texto del cuadro salía dos veces. Solo los de primer nivel.
     */
    private const SIN_ANIDAR = '[not(ancestor::w:r)]';

    /** Numeración escrita a mano: «1.- », «2. », «3) ». */
    private const NUMERADO_A_MANO = '/^\s*\d+\s*[\.\)\-]+\s+/u';

    /**
     * @return array<int, BloqueDeWord>
     */
    public function leer(string $ruta): array
    {
        if (! is_file($ruta)) {
            throw new RuntimeException("No existe el archivo {$ruta}.");
        }

        $zip = new ZipArchive;

        if ($zip->open($ruta) !== true) {
            throw new RuntimeException("No se pudo abrir {$ruta}: ¿es realmente un .docx?");
        }

        $cuerpo = $zip->getFromName('word/document.xml');

        if ($cuerpo === false) {
            $zip->close();

            throw new RuntimeException("El archivo {$ruta} no trae word/document.xml: no parece un .docx.");
        }

        $estilos = $this->nombresDeEstilo($zip);
        $formatos = $this->formatosDeNumeracion($zip);
        $medios = $this->medios($zip);

        $zip->close();

        return $this->recorrer($cuerpo, $estilos, $formatos, $medios);
    }

    /**
     * @param  array<string, string>  $estilos
     * @param  array<string, string>  $formatos
     * @param  array<string, string>  $medios
     * @return array<int, BloqueDeWord>
     */
    private function recorrer(string $xml, array $estilos, array $formatos, array $medios): array
    {
        $xp = $this->consulta($xml);
        $bloques = [];
        $posicion = 0;

        foreach ($xp->query('/w:document/w:body/*') ?: [] as $nodo) {
            if (! $nodo instanceof DOMElement) {
                continue;
            }

            $posicion++;

            if ($nodo->localName === 'tbl') {
                $bloques[] = new BloqueDeWord(
                    tipo: 'tabla',
                    texto: '',
                    posicion: $posicion,
                    filas: $this->filasDeTabla($xp, $nodo),
                );

                continue;
            }

            if ($nodo->localName !== 'p') {
                continue;
            }

            $bloque = $this->bloqueDeParrafo($xp, $nodo, $estilos, $formatos, $medios, $posicion);

            if ($bloque !== null) {
                $bloques[] = $bloque;
            }
        }

        return $bloques;
    }

    /**
     * @param  array<string, string>  $estilos
     * @param  array<string, string>  $formatos
     * @param  array<string, string>  $medios
     */
    private function bloqueDeParrafo(
        DOMXPath $xp,
        DOMElement $p,
        array $estilos,
        array $formatos,
        array $medios,
        int $posicion,
    ): ?BloqueDeWord {
        $texto = $this->textoDe($xp, $p);
        $marcado = $this->textoMarcadoDe($xp, $p);
        $imagenes = $this->imagenesDe($xp, $p, $medios);

        // Un párrafo sin texto ni imagen no aporta nada, pero un título vacío
        // sí importa: es el separador que se cuela como sección fantasma.
        $idEstilo = (string) $xp->evaluate('string(w:pPr/w:pStyle/@w:val)', $p);
        $nombre = $estilos[$idEstilo] ?? '';
        $nivel = $this->nivelDeTitulo($nombre);

        if ($texto === '' && ! $imagenes && $nivel === null && $nombre !== 'title') {
            return null;
        }

        if ($nombre === 'title') {
            return new BloqueDeWord('titulo-documento', $texto, $posicion, $marcado);
        }

        if ($nivel !== null) {
            return new BloqueDeWord('titulo', $texto, $posicion, $marcado, nivel: $nivel);
        }

        if ($imagenes) {
            return new BloqueDeWord('imagen', $texto, $posicion, $marcado, imagenes: $imagenes);
        }

        $negritas = $this->vaTodoEnNegritas($xp, $p);

        // Lista de Word: el formato de su nivel 0 dice si es numerada o viñeta.
        $numId = (string) $xp->evaluate('string(w:pPr/w:numPr/w:numId/@w:val)', $p);

        if ($numId !== '') {
            $formato = $formatos[$numId] ?? 'bullet';

            return new BloqueDeWord(
                $formato === 'bullet' ? 'vineta' : 'paso',
                $texto,
                $posicion,
                $marcado,
                negritas: $negritas,
            );
        }

        // Numeración escrita a mano: varias guías están así y vale aceptarla.
        if (preg_match(self::NUMERADO_A_MANO, $texto)) {
            return new BloqueDeWord(
                'paso',
                (string) preg_replace(self::NUMERADO_A_MANO, '', $texto),
                $posicion,
                (string) preg_replace(self::NUMERADO_A_MANO, '', $marcado),
                negritas: $negritas,
                aMano: true,
            );
        }

        if (($tipo = $this->tipoDeNota($texto)) !== null) {
            return new BloqueDeWord('nota', $texto, $posicion, $marcado, negritas: $negritas, tipoDeNota: $tipo);
        }

        return new BloqueDeWord('parrafo', $texto, $posicion, $marcado, negritas: $negritas);
    }

    /**
     * El tipo de nota, si el párrafo empieza con una de las palabras conocidas.
     *
     * Se apoya en el vocabulario del sistema, no en una lista propia: así
     * agregar un tipo de nota lo alcanza también al importar.
     */
    private function tipoDeNota(string $texto): ?string
    {
        $tipo = \App\Services\Markdown\TiposDeNota::desdeElTexto($texto);

        if ($tipo !== \App\Services\Markdown\TiposDeNota::INFORMATIVA) {
            return $tipo;
        }

        // «Nota:» no es un tipo del sistema, pero es la forma más común en los
        // documentos viejos; entra como nota informativa.
        return preg_match('/^\s*nota\s*:/iu', $texto) ? \App\Services\Markdown\TiposDeNota::INFORMATIVA : null;
    }

    private function textoDe(DOMXPath $xp, DOMElement $p): string
    {
        $partes = [];

        /*
         * Los saltos, tabuladores y los párrafos anidados cuentan como
         * espacio. Un cuadro de texto trae sus propios «w:p» dentro, y al
         * aplanarlos sin separador salía «ImportanteAntes de iniciar…».
         */
        foreach ($xp->query('.//w:t'.self::SIN_RESPALDO.'|.//w:br'.self::SIN_RESPALDO.'|.//w:tab'.self::SIN_RESPALDO.'|.//w:p'.self::SIN_RESPALDO, $p) ?: [] as $n) {
            $partes[] = $n->localName === 't' ? $n->textContent : ' ';
        }

        return trim(preg_replace('/\s+/u', ' ', implode('', $partes)) ?? '');
    }

    /**
     * El texto con las negritas y cursivas pasadas a Markdown.
     *
     * Word parte una frase en varios «run» por cualquier motivo —el
     * corrector, un cambio de idioma, una revisión—, así que primero se
     * juntan los tramos contiguos que comparten formato. Sin eso, «Requisitos:»
     * en negritas salía como «**Requisitos****:**», que es válido pero feo y
     * confunde al intérprete de Markdown.
     */
    private function textoMarcadoDe(DOMXPath $xp, DOMElement $p): string
    {
        $tramos = [];

        foreach ($xp->query('.//w:r'.self::SIN_RESPALDO.self::SIN_ANIDAR, $p) ?: [] as $run) {
            $texto = '';

            foreach ($xp->query('.//w:t'.self::SIN_RESPALDO.'|.//w:br'.self::SIN_RESPALDO.'|.//w:tab'.self::SIN_RESPALDO.'|.//w:p'.self::SIN_RESPALDO, $run) ?: [] as $n) {
                $texto .= $n->localName === 't' ? $n->textContent : ' ';
            }

            if ($texto === '') {
                continue;
            }

            $negritas = $this->activo($xp, $run, 'b');
            $cursivas = $this->activo($xp, $run, 'i');
            $ultimo = count($tramos) - 1;

            if ($ultimo >= 0 && $tramos[$ultimo]['n'] === $negritas && $tramos[$ultimo]['c'] === $cursivas) {
                $tramos[$ultimo]['t'] .= $texto;

                continue;
            }

            $tramos[] = ['t' => $texto, 'n' => $negritas, 'c' => $cursivas];
        }

        $salida = '';

        foreach ($tramos as $tramo) {
            if (trim($tramo['t']) === '' || (! $tramo['n'] && ! $tramo['c'])) {
                $salida .= $tramo['t'];

                continue;
            }

            /*
             * Los espacios de los bordes van fuera de las marcas: «** texto **»
             * no es negrita para CommonMark.
             */
            preg_match('/^(\s*)(.*?)(\s*)$/su', $tramo['t'], $m);
            $centro = $m[2];

            if ($tramo['n']) {
                $centro = '**'.$centro.'**';
            }

            if ($tramo['c']) {
                $centro = '*'.$centro.'*';
            }

            $salida .= $m[1].$centro.$m[3];
        }

        return trim(preg_replace('/\s+/u', ' ', $salida) ?? '');
    }

    /** Si el run trae activa esa marca (w:b, w:i) sin un val="0" que la apague. */
    private function activo(DOMXPath $xp, \DOMNode $run, string $marca): bool
    {
        $nodos = $xp->query("w:rPr/w:{$marca}", $run);

        if ($nodos === false || $nodos->length === 0) {
            return false;
        }

        $valor = (string) $xp->evaluate("string(w:rPr/w:{$marca}/@w:val)", $run);

        return $valor === '' || ! in_array($valor, ['0', 'false'], true);
    }

    /** Verdadero solo si TODO el texto del párrafo va en negritas. */
    private function vaTodoEnNegritas(DOMXPath $xp, DOMElement $p): bool
    {
        $conTexto = 0;
        $enNegritas = 0;

        foreach ($xp->query('.//w:r'.self::SIN_RESPALDO.self::SIN_ANIDAR, $p) ?: [] as $run) {
            if (trim((string) $xp->evaluate('string(.//w:t'.self::SIN_RESPALDO.')', $run)) === '') {
                continue;
            }

            $conTexto++;

            $b = $xp->query('w:rPr/w:b', $run);

            if ($b !== false && $b->length > 0) {
                $valor = (string) $xp->evaluate('string(w:rPr/w:b/@w:val)', $run);

                if ($valor === '' || ! in_array($valor, ['0', 'false'], true)) {
                    $enNegritas++;
                }
            }
        }

        return $conTexto > 0 && $conTexto === $enNegritas;
    }

    /**
     * @param  array<string, string>  $medios
     * @return array<int, string>
     */
    private function imagenesDe(DOMXPath $xp, DOMElement $p, array $medios): array
    {
        $archivos = [];

        foreach ($xp->query('.//a:blip'.self::SIN_RESPALDO.'/@r:embed', $p) ?: [] as $attr) {
            $destino = $medios[$attr->nodeValue] ?? null;

            if ($destino !== null) {
                $archivos[] = $destino;
            }
        }

        return $archivos;
    }

    /** @return array<int, array<int, string>> */
    private function filasDeTabla(DOMXPath $xp, DOMElement $tabla): array
    {
        $filas = [];

        foreach ($xp->query('w:tr', $tabla) ?: [] as $tr) {
            $celdas = [];

            foreach ($xp->query('w:tc', $tr) ?: [] as $tc) {
                $celdas[] = trim(preg_replace('/\s+/u', ' ', $tc->textContent) ?? '');
            }

            if ($celdas) {
                $filas[] = $celdas;
            }
        }

        return $filas;
    }

    /**
     * styleId → nombre canónico en minúsculas («heading 1», «title»).
     *
     * @return array<string, string>
     */
    private function nombresDeEstilo(ZipArchive $zip): array
    {
        $xml = $zip->getFromName('word/styles.xml');

        if ($xml === false) {
            return [];
        }

        $xp = $this->consulta($xml);
        $mapa = [];

        foreach ($xp->query('/w:styles/w:style') ?: [] as $estilo) {
            $id = (string) $xp->evaluate('string(@w:styleId)', $estilo);
            $nombre = (string) $xp->evaluate('string(w:name/@w:val)', $estilo);

            if ($id !== '') {
                $mapa[$id] = mb_strtolower(trim($nombre));
            }
        }

        return $mapa;
    }

    /** «heading 3» → 3. Cualquier otra cosa → null. */
    private function nivelDeTitulo(string $nombre): ?int
    {
        return preg_match('/^heading\s*(\d+)$/', $nombre, $m) ? (int) $m[1] : null;
    }

    /**
     * numId → formato del nivel 0 («decimal», «bullet», …).
     *
     * @return array<string, string>
     */
    private function formatosDeNumeracion(ZipArchive $zip): array
    {
        $xml = $zip->getFromName('word/numbering.xml');

        if ($xml === false) {
            return [];
        }

        $xp = $this->consulta($xml);
        $abstractos = [];

        foreach ($xp->query('/w:numbering/w:abstractNum') ?: [] as $abs) {
            $id = (string) $xp->evaluate('string(@w:abstractNumId)', $abs);
            $abstractos[$id] = (string) $xp->evaluate('string(w:lvl[@w:ilvl="0"]/w:numFmt/@w:val)', $abs);
        }

        $mapa = [];

        foreach ($xp->query('/w:numbering/w:num') ?: [] as $num) {
            $numId = (string) $xp->evaluate('string(@w:numId)', $num);
            $abstractoId = (string) $xp->evaluate('string(w:abstractNumId/@w:val)', $num);
            $mapa[$numId] = $abstractos[$abstractoId] ?? 'bullet';
        }

        return $mapa;
    }

    /**
     * rId → nombre del archivo en word/media/.
     *
     * @return array<string, string>
     */
    private function medios(ZipArchive $zip): array
    {
        $xml = $zip->getFromName('word/_rels/document.xml.rels');

        if ($xml === false) {
            return [];
        }

        $xp = $this->consulta($xml);
        $mapa = [];

        foreach ($xp->query('/rel:Relationships/rel:Relationship') ?: [] as $r) {
            $destino = (string) $xp->evaluate('string(@Target)', $r);

            if (str_contains($destino, 'media/')) {
                $mapa[(string) $xp->evaluate('string(@Id)', $r)] = 'word/'.ltrim(str_replace('../', '', $destino), '/');
            }
        }

        return $mapa;
    }

    private function consulta(string $xml): DOMXPath
    {
        $doc = new DOMDocument;
        $anterior = libxml_use_internal_errors(true);
        $doc->loadXML($xml);
        libxml_clear_errors();
        libxml_use_internal_errors($anterior);

        $xp = new DOMXPath($doc);

        foreach (self::NS as $prefijo => $uri) {
            $xp->registerNamespace($prefijo, $uri);
        }

        return $xp;
    }
}
