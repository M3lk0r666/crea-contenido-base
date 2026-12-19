<?php

namespace Tests\Soporte\Identidad;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMXPath;

/**
 * Fase 8.0.1 (T-67) · Validación estructural y segura del favicon.
 *
 * Sustituye la búsqueda de «http://» en el texto del SVG, que rechazaba los
 * metadatos de procedencia C2PA (un espacio de nombres no es una petición) y,
 * a la vez, dejaba pasar contenido activo sin URL (un <script>, un onload).
 *
 * Orden (decisión de Alberto, 17/12/2026): primero la seguridad sobre el
 * archivo completo, metadatos incluidos; solo si pasa, se quitan los metadatos
 * y se compara la identidad con el símbolo aprobado (FaviconAprobado).
 *
 * Lo que NO hace: no verifica la firma criptográfica de C2PA. Solo comprueba
 * que el bloque de procedencia tiene la forma esperada (un manifiesto en base64
 * cuyo primer bloque es una caja JUMBF) y que no esconde nada ejecutable.
 */
final class ValidadorDeSvg
{
    public const NS_SVG = 'http://www.w3.org/2000/svg';

    public const NS_C2PA = 'http://c2pa.org/manifest';

    public const NS_XML = 'http://www.w3.org/XML/1998/namespace';

    /**
     * Tope del archivo. El aprobado mide 610 bytes y con su manifiesto C2PA 8 384
     * (medido el 17/12/2026). 16 KiB admite un manifiesto de hasta unas dos veces
     * el actual y corta un crecimiento injustificado. Ver la guía de pruebas.
     */
    public const LIMITE_BYTES = 16384;

    /** Lista explícita: elemento => atributos permitidos (sin espacio de nombres). */
    private const ELEMENTOS_SVG = [
        'svg' => ['viewBox'],
        'title' => [],
        'style' => [],
        'rect' => ['class', 'width', 'height', 'rx'],
        'path' => ['class', 'transform', 'd'],
        'metadata' => [],
    ];

    private const FORMATO_ATRIBUTO = [
        'viewBox' => '/^\d+(\.\d+)? \d+(\.\d+)? \d+(\.\d+)? \d+(\.\d+)?$/',
        'class' => '/^[a-z]$/',
        'width' => '/^\d+(\.\d+)?$/',
        'height' => '/^\d+(\.\d+)?$/',
        'rx' => '/^\d+(\.\d+)?$/',
        'transform' => '/^(translate|scale)\(-?\d+(\.\d+)?( -?\d+(\.\d+)?)?\)( (translate|scale)\(-?\d+(\.\d+)?( -?\d+(\.\d+)?)?\))*$/',
        'd' => '/^[MmLlHhVvCcSsQqTtAaZz0-9.,\s-]+$/',
    ];

    /**
     * Carga el XML sin red, sin expandir entidades y sin cargar DTD externos.
     * Solo LIBXML_NONET: ni LIBXML_NOENT, ni LIBXML_DTDLOAD, ni LIBXML_XINCLUDE.
     */
    public static function cargar(string $xml): ?DOMDocument
    {
        $anterior = libxml_use_internal_errors(true);
        libxml_clear_errors();

        try {
            $doc = new DOMDocument;
            $ok = $doc->loadXML($xml, LIBXML_NONET);
            $errores = libxml_get_errors();

            return $ok && $errores === [] ? $doc : null;
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($anterior);
        }
    }

    /**
     * @return array<int, string>  motivos de rechazo; vacío si el SVG es seguro
     */
    public static function problemasDeSeguridad(string $svg): array
    {
        $problemas = [];

        if (strlen($svg) > self::LIMITE_BYTES) {
            $problemas[] = 'tamaño: '.strlen($svg).' bytes, el tope es '.self::LIMITE_BYTES;
        }

        if (! mb_check_encoding($svg, 'UTF-8')) {
            return [...$problemas, 'codificación: no es UTF-8 válido'];
        }

        // Antes de entregarle nada al analizador: estas construcciones no tienen
        // por qué estar en un icono y algunas son la vía de las entidades externas.
        $prohibidas = [
            '/<!DOCTYPE/i' => 'declaración DOCTYPE',
            '/<!ENTITY/i' => 'declaración de entidades',
            '/<!\[CDATA\[/' => 'sección CDATA',
            '/<!--/' => 'comentario',
            '/<\?(?!xml\s)/i' => 'instrucción de procesamiento',
            '/<\?xml(?![^>]*\?>)/i' => 'declaración XML mal cerrada',
        ];

        foreach ($prohibidas as $patron => $motivo) {
            if (preg_match($patron, $svg) === 1) {
                $problemas[] = $motivo;
            }
        }

        if (preg_match_all('/<\?xml[^>]*\?>/i', $svg, $decl) > 0) {
            if (! str_starts_with($svg, $decl[0][0]) || count($decl[0]) > 1
                || preg_match('/^<\?xml version="1\.0"( encoding="UTF-8")?\?>$/i', $decl[0][0]) !== 1) {
                $problemas[] = 'declaración XML no estándar o fuera del principio';
            }
        }

        if ($problemas !== []) {
            return $problemas;
        }

        $doc = self::cargar($svg);

        if ($doc === null) {
            return ['XML malformado'];
        }

        if ($doc->doctype !== null) {
            $problemas[] = 'declaración DOCTYPE';
        }

        $raiz = $doc->documentElement;

        if (! $raiz instanceof DOMElement || $raiz->namespaceURI !== self::NS_SVG || $raiz->localName !== 'svg') {
            return [...$problemas, 'el elemento raíz no es <svg> del espacio de nombres SVG'];
        }

        $problemas = [...$problemas, ...self::espaciosDeNombres($doc)];
        $problemas = [...$problemas, ...self::nodos($raiz, $raiz)];

        return array_values(array_unique($problemas));
    }

    /**
     * Identidad respecto al símbolo aprobado. Se llama solo después de que
     * problemasDeSeguridad() no encontró nada.
     *
     * @return array<int, string>
     */
    public static function problemasDeIdentidad(string $svg): array
    {
        $seguridad = self::problemasDeSeguridad($svg);

        if ($seguridad !== []) {
            return ['no se compara la identidad: el archivo no pasó la validación de seguridad'];
        }

        $actual = self::sinProcedencia(self::cargar($svg));
        $aprobado = self::sinProcedencia(self::cargar(FaviconAprobado::SVG));

        if ($actual->C14N() === $aprobado->C14N()) {
            return [];
        }

        // Diferente: se explica en qué, para que el fallo sea legible.
        $problemas = [];
        $x = new DOMXPath($actual);
        $x->registerNamespace('s', self::NS_SVG);
        $raiz = $actual->documentElement;

        if ($raiz->getAttribute('viewBox') !== '0 0 64 64') {
            $problemas[] = 'viewBox distinto de «0 0 64 64»';
        }

        if (trim((string) $x->evaluate('string(/s:svg/s:title)')) !== 'Doc’s Studio') {
            $problemas[] = 'el título no es «Doc’s Studio»';
        }

        $css = (string) $x->evaluate('string(/s:svg/s:style)');
        preg_match_all('/#[0-9A-Fa-f]{3,8}\b/', $css, $colores);
        $fuera = array_diff(array_map('strtoupper', $colores[0]), FaviconAprobado::COLORES);

        if ($fuera !== []) {
            $problemas[] = 'colores no autorizados: '.implode(', ', array_unique($fuera));
        }

        if ($problemas === []) {
            $problemas[] = 'el dibujo (rectángulo, trazado del libro, estilos o su orden) no coincide con el símbolo aprobado de la 6.7.7';
        }

        return $problemas;
    }

    /** Copia del documento sin el bloque de procedencia ni su espacio de nombres. */
    private static function sinProcedencia(DOMDocument $doc): DOMDocument
    {
        $copia = new DOMDocument;
        $copia->loadXML($doc->saveXML(), LIBXML_NONET);

        foreach (iterator_to_array($copia->getElementsByTagNameNS(self::NS_SVG, 'metadata')) as $metadatos) {
            $metadatos->parentNode->removeChild($metadatos);
        }

        $copia->documentElement->removeAttributeNS(self::NS_C2PA, 'c2pa');

        return $copia;
    }

    /** @return array<int, string> */
    private static function espaciosDeNombres(DOMDocument $doc): array
    {
        $permitidos = ['' => self::NS_SVG, 'xml' => self::NS_XML, 'c2pa' => self::NS_C2PA];
        $problemas = [];

        foreach ((new DOMXPath($doc))->query('//namespace::*') as $ns) {
            $prefijo = (string) $ns->prefix === 'xmlns' ? '' : (string) $ns->prefix;
            $prefijo = $ns->nodeName === 'xmlns' ? '' : $prefijo;

            if (($permitidos[$prefijo] ?? null) !== $ns->nodeValue) {
                $problemas[] = "espacio de nombres no autorizado: {$ns->nodeName}=\"{$ns->nodeValue}\"";
            }
        }

        return $problemas;
    }

    /** @return array<int, string> */
    private static function nodos(DOMNode $nodo, DOMElement $raiz): array
    {
        $problemas = [];

        foreach ($nodo->childNodes as $hijo) {
            $problemas = [...$problemas, ...match ($hijo->nodeType) {
                XML_ELEMENT_NODE => self::elemento($hijo, $raiz),
                XML_TEXT_NODE => self::texto($hijo),
                XML_ENTITY_REF_NODE => ['referencia a entidad'],
                XML_CDATA_SECTION_NODE => ['sección CDATA'],
                XML_COMMENT_NODE => ['comentario'],
                XML_PI_NODE => ['instrucción de procesamiento'],
                default => ['nodo no permitido (tipo '.$hijo->nodeType.')'],
            }];
        }

        return $problemas;
    }

    /** @return array<int, string> */
    private static function elemento(DOMElement $e, DOMElement $raiz): array
    {
        $nombre = $e->localName;

        // El único elemento fuera del espacio SVG: el manifiesto C2PA, dentro de <metadata>.
        if ($e->namespaceURI === self::NS_C2PA) {
            return self::manifiesto($e, $raiz);
        }

        if ($e->namespaceURI !== self::NS_SVG || ! array_key_exists($nombre, self::ELEMENTOS_SVG)) {
            return ["elemento no permitido: <{$e->nodeName}>"];
        }

        if ($nombre !== 'svg' && $e->parentNode !== $raiz) {
            return ["<{$nombre}> fuera de su lugar (solo como hijo directo de <svg>)"];
        }

        if ($nombre === 'svg' && $e !== $raiz) {
            return ['<svg> anidado'];
        }

        $problemas = self::atributos($e, self::ELEMENTOS_SVG[$nombre]);

        if ($nombre === 'metadata') {
            return [...$problemas, ...self::metadatos($e)];
        }

        if ($nombre === 'style') {
            return [...$problemas, ...self::hijosSoloTexto($e), ...self::estilo($e->textContent)];
        }

        if ($nombre === 'title') {
            return [...$problemas, ...self::hijosSoloTexto($e)];
        }

        return [...$problemas, ...self::nodos($e, $raiz)];
    }

    /** @return array<int, string> */
    private static function atributos(DOMElement $e, array $permitidos): array
    {
        $problemas = [];

        foreach ($e->attributes as $a) {
            $nombre = $a->nodeName;

            if (str_starts_with(strtolower($a->localName), 'on')) {
                $problemas[] = "atributo de evento: {$nombre}";

                continue;
            }

            if ($a->namespaceURI !== null || ! in_array($a->localName, $permitidos, true)) {
                $problemas[] = "atributo no permitido en <{$e->localName}>: {$nombre}";

                continue;
            }

            // El valor ya viene decodificado (&#106;avascript: → javascript:), así
            // que el formato estricto también cubre las referencias codificadas.
            if (preg_match(self::FORMATO_ATRIBUTO[$a->localName], $a->value) !== 1) {
                $problemas[] = "valor no permitido en {$nombre}";
            }
        }

        return $problemas;
    }

    /** @return array<int, string> */
    private static function hijosSoloTexto(DOMElement $e): array
    {
        foreach ($e->childNodes as $hijo) {
            if ($hijo->nodeType !== XML_TEXT_NODE) {
                return ["<{$e->localName}> solo admite texto"];
            }
        }

        return [];
    }

    /** @return array<int, string> */
    private static function texto(DOMNode $t): array
    {
        return trim($t->textContent) === '' ? [] : ['texto suelto fuera de <title> o <style>'];
    }

    /**
     * Gramática mínima del CSS del icono: reglas «.x{fill:#RRGGBB}» y, como mucho,
     * un bloque «@media (prefers-color-scheme:dark){…}». Nada más se acepta:
     * ni @import, ni url(), ni escapes, ni otras propiedades.
     *
     * @return array<int, string>
     */
    private static function estilo(string $css): array
    {
        $problemas = [];

        foreach (['/@import/i' => 'importación CSS', '/url\s*\(/i' => 'referencia url() en CSS',
            '/\\\\/' => 'escape en CSS', '/expression\s*\(|behavior|-moz-binding|javascript:/i' => 'CSS activo'] as $patron => $motivo) {
            if (preg_match($patron, $css) === 1) {
                $problemas[] = $motivo;
            }
        }

        $regla = '\.[a-z]\{fill:#[0-9A-Fa-f]{6}\}';
        $valido = '/^('.$regla.')+(@media \(prefers-color-scheme:dark\)\{('.$regla.')+\})?$/';

        if ($problemas === [] && preg_match($valido, trim($css)) !== 1) {
            $problemas[] = 'CSS fuera de la gramática permitida';
        }

        return $problemas;
    }

    /** @return array<int, string> */
    private static function metadatos(DOMElement $m): array
    {
        $hijos = array_values(array_filter(
            iterator_to_array($m->childNodes),
            fn (DOMNode $n) => ! ($n->nodeType === XML_TEXT_NODE && trim($n->textContent) === ''),
        ));

        if (count($hijos) !== 1 || ! $hijos[0] instanceof DOMElement
            || $hijos[0]->namespaceURI !== self::NS_C2PA || $hijos[0]->localName !== 'manifest') {
            return ['<metadata> solo admite un <c2pa:manifest>'];
        }

        $repetidos = $m->ownerDocument->getElementsByTagNameNS(self::NS_SVG, 'metadata')->length;
        $problemas = $repetidos > 1 ? ['más de un bloque <metadata>'] : [];

        return [...$problemas, ...self::manifiesto($hijos[0], $m->ownerDocument->documentElement)];
    }

    /** @return array<int, string> */
    private static function manifiesto(DOMElement $e, DOMElement $raiz): array
    {
        if ($e->localName !== 'manifest' || ! $e->parentNode instanceof DOMElement
            || $e->parentNode->localName !== 'metadata' || $e->parentNode->parentNode !== $raiz) {
            return ["elemento C2PA fuera de <metadata>: <{$e->nodeName}>"];
        }

        $problemas = [...self::atributos($e, []), ...self::hijosSoloTexto($e)];
        $texto = preg_replace('/\s+/', '', $e->textContent);

        if (preg_match('/^[A-Za-z0-9+\/]+={0,2}$/', $texto) !== 1) {
            return [...$problemas, 'el manifiesto C2PA no es base64'];
        }

        $bytes = base64_decode($texto, true);

        // Compatibilidad estructural, no firma: el manifiesto empieza con una caja JUMBF.
        if ($bytes === false || strlen($bytes) < 8 || substr($bytes, 4, 4) !== 'jumb') {
            $problemas[] = 'el manifiesto C2PA no empieza con una caja JUMBF';
        }

        return $problemas;
    }
}
