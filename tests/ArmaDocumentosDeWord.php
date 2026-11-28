<?php

namespace Tests;

use ZipArchive;

/**
 * Arma .docx de prueba, como ImportarCarpetaTest arma su carpeta.
 *
 * No hay binarios en el repositorio y el XML que se escribe aquí documenta
 * exactamente lo que el lector espera encontrar. Los identificadores de
 * estilo van en español —«Ttulo1», sin acento— porque es lo que escribe Word
 * en español y dar por hecho «Heading1» rompía con los documentos reales.
 */
trait ArmaDocumentosDeWord
{
    private string $carpeta;

    private function prepararCarpetaDeWord(): void
    {
        $this->carpeta = sys_get_temp_dir().'/word-prueba-'.uniqid();
        mkdir($this->carpeta);
    }

    private function limpiarCarpetaDeWord(): void
    {
        $borrar = function (string $ruta) use (&$borrar): void {
            foreach (glob($ruta.'/*') ?: [] as $hijo) {
                is_dir($hijo) ? $borrar($hijo) : unlink($hijo);
            }

            @rmdir($ruta);
        };

        $borrar($this->carpeta);
    }

    /**
     * @param  array<int, array{0: string, 1: string, 2?: bool}>  $parrafos
     *                                                                       [estilo, texto, negritas]. Estilos: Ttulo, Ttulo1, Ttulo2, Normal,
     *                                                                       ListaNumerada, Imagen, NegritaDentro, Tabla (filas con ;; y celdas con |).
     */
    private function docx(array $parrafos, string $nombre = 'guia'): string
    {
        $cuerpo = '';

        foreach ($parrafos as $p) {
            [$estilo, $texto] = [$p[0], $p[1]];
            $negritas = $p[2] ?? false;

            if ($estilo === 'Imagen') {
                $cuerpo .= '<w:p><w:r><w:drawing><wp:inline><a:graphic><a:graphicData>'
                    .'<pic:pic><pic:blipFill><a:blip r:embed="rId9"/></pic:blipFill></pic:pic>'
                    .'</a:graphicData></a:graphic></wp:inline></w:drawing></w:r></w:p>';

                continue;
            }

            if ($estilo === 'Tabla') {
                $cuerpo .= '<w:tbl>';

                foreach (explode(';;', $texto) as $fila) {
                    $cuerpo .= '<w:tr>';

                    foreach (explode('|', $fila) as $celda) {
                        $cuerpo .= '<w:tc><w:p><w:r><w:t>'.htmlspecialchars($celda, ENT_XML1).'</w:t></w:r></w:p></w:tc>';
                    }

                    $cuerpo .= '</w:tr>';
                }

                $cuerpo .= '</w:tbl>';

                continue;
            }

            // «Dar clic en Agregar usuarios» → las dos últimas palabras en negritas
            if ($estilo === 'NegritaDentro') {
                $corte = mb_strrpos($texto, ' ', -1) ?: 0;
                $palabras = explode(' ', $texto);
                $negra = implode(' ', array_slice($palabras, -2));
                $normal = implode(' ', array_slice($palabras, 0, -2)).' ';

                $cuerpo .= '<w:p><w:r><w:t xml:space="preserve">'.htmlspecialchars($normal, ENT_XML1).'</w:t></w:r>'
                    .'<w:r><w:rPr><w:b/></w:rPr><w:t>'.htmlspecialchars($negra, ENT_XML1).'</w:t></w:r></w:p>';

                continue;
            }

            $pPr = '';

            if ($estilo === 'ListaNumerada') {
                $pPr = '<w:pPr><w:pStyle w:val="Prrafodelista"/>'
                    .'<w:numPr><w:ilvl w:val="0"/><w:numId w:val="1"/></w:numPr></w:pPr>';
            } elseif ($estilo !== 'Normal') {
                $pPr = '<w:pPr><w:pStyle w:val="'.$estilo.'"/></w:pPr>';
            }

            $rPr = $negritas ? '<w:rPr><w:b/></w:rPr>' : '';
            $run = $texto === ''
                ? ''
                : '<w:r>'.$rPr.'<w:t xml:space="preserve">'.htmlspecialchars($texto, ENT_XML1).'</w:t></w:r>';

            $cuerpo .= '<w:p>'.$pPr.$run.'</w:p>';
        }

        $ruta = $this->carpeta.'/'.$nombre.'.docx';
        $zip = new ZipArchive;
        $zip->open($ruta, ZipArchive::CREATE | ZipArchive::OVERWRITE);

        $zip->addFromString('[Content_Types].xml',
            '<?xml version="1.0"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Default Extension="png" ContentType="image/png"/></Types>');

        $zip->addFromString('word/document.xml',
            '<?xml version="1.0"?><w:document '
            .'xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main" '
            .'xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main" '
            .'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships" '
            .'xmlns:mc="http://schemas.openxmlformats.org/markup-compatibility/2006" '
            .'xmlns:wp="http://schemas.openxmlformats.org/drawingml/2006/wordprocessingDrawing" '
            .'xmlns:pic="http://schemas.openxmlformats.org/drawingml/2006/picture">'
            .'<w:body>'.$cuerpo.'</w:body></w:document>');

        $zip->addFromString('word/styles.xml',
            '<?xml version="1.0"?><w:styles xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">'
            .'<w:style w:type="paragraph" w:styleId="Ttulo"><w:name w:val="Title"/></w:style>'
            .'<w:style w:type="paragraph" w:styleId="Ttulo1"><w:name w:val="heading 1"/></w:style>'
            .'<w:style w:type="paragraph" w:styleId="Ttulo2"><w:name w:val="heading 2"/></w:style>'
            .'<w:style w:type="paragraph" w:styleId="Prrafodelista"><w:name w:val="List Paragraph"/></w:style>'
            .'</w:styles>');

        $zip->addFromString('word/numbering.xml',
            '<?xml version="1.0"?><w:numbering xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">'
            .'<w:abstractNum w:abstractNumId="0"><w:lvl w:ilvl="0"><w:numFmt w:val="decimal"/></w:lvl></w:abstractNum>'
            .'<w:num w:numId="1"><w:abstractNumId w:val="0"/></w:num></w:numbering>');

        $zip->addFromString('word/_rels/document.xml.rels',
            '<?xml version="1.0"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId9" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/image" Target="media/imagen1.png"/>'
            .'</Relationships>');

        /*
         * Un PNG con solo su cabecera. El validador mide con
         * getimagesizefromstring, al que le basta el IHDR, así que no hace
         * falta gd ni un binario en el repositorio.
         */
        $png = "\x89PNG\r\n\x1a\n".pack('N', 13).'IHDR'.pack('NN', 400, 300)
            ."\x08\x02\x00\x00\x00".pack('N', 0);
        $zip->addFromString('word/media/imagen1.png', $png);

        $zip->close();

        return $ruta;
    }
}
