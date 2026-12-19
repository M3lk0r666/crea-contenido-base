<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Soporte\Identidad\FaviconAprobado;
use Tests\Soporte\Identidad\ValidadorDeSvg;
use Tests\TestCase;

/**
 * Fase 8.0.1 (T-67) · El favicon con metadatos de procedencia C2PA.
 *
 * Los casos se construyen aquí, en texto, a partir del símbolo aprobado: son
 * inertes (nunca se escriben en public/ ni se sirven) y no sustituyen el
 * favicon real, que se valida tal como está en el disco.
 */
class FaviconSeguroTest extends TestCase
{
    /** Un manifiesto C2PA inerte con la forma real: base64 de una caja JUMBF. */
    private static function conProcedencia(string $svg, ?string $metadatos = null): string
    {
        $jumbf = base64_encode("\x00\x00\x00\x1Ejumb\x00\x00\x00\x16jumdc2pa".str_repeat("\x00", 8));
        $metadatos ??= "<metadata><c2pa:manifest>{$jumbf}</c2pa:manifest></metadata>";

        return str_replace(
            ['viewBox="0 0 64 64">', "</svg>\n"],
            ['viewBox="0 0 64 64" xmlns:c2pa="http://c2pa.org/manifest">', $metadatos."</svg>\n"],
            $svg,
        );
    }

    private static function cambiar(string $de, string $a): string
    {
        return str_replace($de, $a, FaviconAprobado::SVG);
    }

    public function test_la_referencia_es_el_simbolo_aprobado_de_la_6_7_7(): void
    {
        $this->assertSame(FaviconAprobado::MD5, md5(FaviconAprobado::SVG));
        $this->assertSame(610, strlen(FaviconAprobado::SVG));
    }

    public function test_el_favicon_del_disco_es_seguro_y_conserva_la_identidad(): void
    {
        // Se valida el archivo real tal como esté: limpio o con su C2PA. No se toca.
        $ruta = public_path('favicon.svg');
        $antes = md5_file($ruta);
        $svg = (string) file_get_contents($ruta);

        $this->assertSame([], ValidadorDeSvg::problemasDeSeguridad($svg));
        $this->assertSame([], ValidadorDeSvg::problemasDeIdentidad($svg));
        $this->assertSame($antes, md5_file($ruta), 'la prueba no debe modificar el favicon');
    }

    public function test_el_analizador_no_expande_entidades_ni_lee_archivos_ni_la_red(): void
    {
        // Comprobación de la biblioteca, sin el filtro previo: con LIBXML_NONET y sin
        // LIBXML_NOENT, una entidad externa queda sin resolver (o el XML no carga).
        $secreto = tempnam(sys_get_temp_dir(), 'xxe');
        file_put_contents($secreto, 'CONTENIDO-SECRETO');

        $xml = '<?xml version="1.0"?><!DOCTYPE svg [<!ENTITY ext SYSTEM "file://'.$secreto.'">'
            .'<!ENTITY red SYSTEM "http://127.0.0.1:9/x">]><svg xmlns="http://www.w3.org/2000/svg">&ext;&red;</svg>';

        $doc = ValidadorDeSvg::cargar($xml);
        $texto = $doc?->saveXML() ?? '';

        $this->assertStringNotContainsString('CONTENIDO-SECRETO', $texto);
        $this->assertNotEmpty(ValidadorDeSvg::problemasDeSeguridad($xml));
        unlink($secreto);
    }

    /** @return array<string, array{0: string}> */
    public static function aceptados(): array
    {
        return [
            'SVG aprobado sin metadatos' => [FaviconAprobado::SVG],
            'SVG aprobado con C2PA' => [self::conProcedencia(FaviconAprobado::SVG)],
            'declaración de espacio de nombres C2PA sin bloque' => [
                self::cambiar('viewBox="0 0 64 64">', 'viewBox="0 0 64 64" xmlns:c2pa="http://c2pa.org/manifest">'),
            ],
            'C2PA con saltos de línea en el base64' => [self::conProcedencia(
                FaviconAprobado::SVG,
                "<metadata>\n<c2pa:manifest>AAAAHmp1\nbWIAAAAWanVtZGMycGEAAAAAAAAAAA==</c2pa:manifest>\n</metadata>",
            )],
        ];
    }

    #[DataProvider('aceptados')]
    public function test_acepta(string $svg): void
    {
        $this->assertSame([], ValidadorDeSvg::problemasDeSeguridad($svg));
        $this->assertSame([], ValidadorDeSvg::problemasDeIdentidad($svg));
    }

    /** @return array<string, array{0: string, 1: string}> */
    public static function rechazados(): array
    {
        $svg = FaviconAprobado::SVG;
        $cierre = "</svg>\n";
        $antesDelCierre = fn (string $x) => str_replace($cierre, $x.$cierre, $svg);

        return [
            'malformado' => [str_replace('</svg>', '</sv>', $svg), 'XML malformado'],
            'DOCTYPE' => ['<!DOCTYPE svg PUBLIC "-//W3C//DTD SVG 1.1//EN" "http://www.w3.org/Graphics/SVG/1.1/DTD/svg11.dtd">'.$svg, 'DOCTYPE'],
            'entidad externa' => ['<!DOCTYPE svg [<!ENTITY x SYSTEM "file:///etc/passwd">]>'.str_replace('Doc’s Studio', '&x;', $svg), 'entidades'],
            'entidad interna' => ['<!DOCTYPE svg [<!ENTITY x "ataque">]>'.str_replace('Doc’s Studio', '&x;', $svg), 'entidades'],
            'script sin URL' => [$antesDelCierre('<script>alert(1)</script>'), 'elemento no permitido: <script>'],
            'atributo de evento' => [self::cambiar('rx="14"/>', 'rx="14" onload="alert(1)"/>'), 'atributo de evento'],
            'evento en mayúsculas' => [self::cambiar('rx="14"/>', 'rx="14" ONCLICK="x"/>'), 'atributo de evento'],
            'foreignObject' => [$antesDelCierre('<foreignObject width="1" height="1"><div xmlns="http://www.w3.org/1999/xhtml">x</div></foreignObject>'), 'foreignObject'],
            'imagen externa' => [$antesDelCierre('<image href="https://ejemplo.test/a.png" width="1" height="1"/>'), 'elemento no permitido: <image>'],
            'imagen incrustada' => [$antesDelCierre('<image href="data:image/png;base64,AAAA" width="1" height="1"/>'), 'elemento no permitido: <image>'],
            'referencia externa xlink' => [self::cambiar('<svg xmlns="http://www.w3.org/2000/svg"', '<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink"')
                .'', 'espacio de nombres no autorizado'],
            'uso de <use> con href' => [$antesDelCierre('<use href="#a"/>'), 'elemento no permitido: <use>'],
            'animación' => [$antesDelCierre('<animate attributeName="fill" to="red"/>'), 'elemento no permitido: <animate>'],
            'importación CSS' => [self::cambiar('<style>', '<style>@import "https://ejemplo.test/a.css";'), 'importación CSS'],
            'url() en CSS' => [self::cambiar('.f{fill:#82734F}', '.f{fill:url(https://ejemplo.test/x)}'), 'url()'],
            'escape CSS' => [self::cambiar('.f{fill:#82734F}', '.f{fill:\\23 82734F}'), 'escape en CSS'],
            'esquema codificado en atributo' => [self::cambiar('transform="translate(14 14) scale(1.5)"', 'transform="&#106;avascript:alert(1)"'), 'valor no permitido'],
            'atributo con espacio de nombres xml:base' => [self::cambiar('<rect class="f"', '<rect xml:base="https://ejemplo.test/" class="f"'), 'atributo no permitido'],
            'instrucción de procesamiento' => ['<?xml-stylesheet href="https://ejemplo.test/x.css"?>'.$svg, 'instrucción de procesamiento'],
            'comentario' => [$antesDelCierre('<!-- x -->'), 'comentario'],
            'CDATA' => [self::cambiar('<style>.f', '<style><![CDATA[.f').'', 'CDATA'],
            'metadata con script' => [self::conProcedencia($svg, '<metadata><c2pa:manifest>AAAAHmp1bWI=</c2pa:manifest><script>x</script></metadata>'), '<metadata> solo admite'],
            'metadata con atributo' => [self::conProcedencia($svg, '<metadata><c2pa:manifest href="https://ejemplo.test">AAAAHmp1bWI=</c2pa:manifest></metadata>'), 'atributo no permitido'],
            'manifiesto que no es base64' => [self::conProcedencia($svg, '<metadata><c2pa:manifest>javascript:alert(1)</c2pa:manifest></metadata>'), 'no es base64'],
            'manifiesto sin caja JUMBF' => [self::conProcedencia($svg, '<metadata><c2pa:manifest>'.base64_encode('no es jumbf').'</c2pa:manifest></metadata>'), 'JUMBF'],
            'elemento C2PA fuera de metadata' => [self::conProcedencia($svg, '<c2pa:manifest>AAAAHmp1bWI=</c2pa:manifest>'), 'fuera de <metadata>'],
            'espacio de nombres falso con prefijo c2pa' => [str_replace('xmlns:c2pa="http://c2pa.org/manifest"', 'xmlns:c2pa="http://ejemplo.test/otro"', self::conProcedencia($svg)), 'espacio de nombres no autorizado'],
            'tamaño superior al límite' => [self::conProcedencia($svg, '<metadata><c2pa:manifest>'.base64_encode("\x00\x00\x00\x00jumb".str_repeat("\x00", 13000)).'</c2pa:manifest></metadata>'), 'tamaño'],
        ];
    }

    #[DataProvider('rechazados')]
    public function test_rechaza_por_seguridad(string $svg, string $motivo): void
    {
        $problemas = ValidadorDeSvg::problemasDeSeguridad($svg);

        $this->assertNotSame([], $problemas, 'debió rechazarse');
        $this->assertStringContainsString($motivo, implode(' | ', $problemas));
        $this->assertNotSame([], ValidadorDeSvg::problemasDeIdentidad($svg));
    }

    /** @return array<string, array{0: string, 1: string}> */
    public static function otraIdentidad(): array
    {
        return [
            'símbolo alterado (trazado del libro)' => [self::cambiar('M13 21V23H11V21H3', 'M13 21V22H11V21H3'), 'no coincide'],
            'radio distinto' => [self::cambiar('rx="14"', 'rx="8"'), 'no coincide'],
            'rectángulo y path de otro dibujo' => [self::cambiar('scale(1.5)" d="M13', 'scale(1.5)" d="M2 2H20V20H2Z M13'), 'no coincide'],
            'viewBox distinto' => [self::cambiar('viewBox="0 0 64 64"', 'viewBox="0 0 32 32"'), 'viewBox'],
            'título distinto' => [self::cambiar('Doc’s Studio', 'Otro Estudio'), 'título'],
            'colores no autorizados' => [self::cambiar('#82734F', '#FF0000'), 'colores no autorizados: #FF0000'],
            'sin versión oscura' => [self::cambiar('@media (prefers-color-scheme:dark){.f{fill:#C7B58A}.g{fill:#171614}}', ''), 'no coincide'],
            'símbolo alterado con C2PA' => [self::conProcedencia(self::cambiar('rx="14"', 'rx="13"')), 'no coincide'],
        ];
    }

    #[DataProvider('otraIdentidad')]
    public function test_rechaza_por_identidad(string $svg, string $motivo): void
    {
        $this->assertSame([], ValidadorDeSvg::problemasDeSeguridad($svg), 'el caso debe ser seguro: solo cambia la identidad');
        $this->assertStringContainsString($motivo, implode(' | ', ValidadorDeSvg::problemasDeIdentidad($svg)));
    }
}
