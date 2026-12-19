<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Group;
use Ramsey\Uuid\Uuid;
use Tests\Soporte\ReferenciaDocumental\DatosDeReferencia;
use Tests\Soporte\ReferenciaDocumental\GeneradorDeReferencia;
use Tests\Soporte\ReferenciaDocumental\HuellaDeHtml;
use Tests\Soporte\ReferenciaDocumental\HuellaDePdf;
use Tests\Soporte\ReferenciaDocumental\ImagenesDeReferencia;
use Tests\Soporte\ReferenciaDocumental\ManifiestoDeReferencia;
use Tests\Soporte\ReferenciaDocumental\ToleranciaDeRemuestreo;
use Tests\TestCase;
use ZipArchive;

/**
 * Fase 8.0.1 (P-06) · Referencia documental permanente «referencia-documental-v1».
 *
 * Genera con el motor real los 42 entregables de la matriz (7 estilos × A, B,
 * sin logotipo × HTML y PDF) y los dos ZIP complementarios, con datos ficticios
 * que salen del código (DatosDeReferencia), y los compara con el manifiesto
 * esperado de tests/Fixtures/ReferenciaDocumental/. No modifica el motor.
 *
 * Variables de entorno (opcionales):
 *  - REFERENCIA_DOCUMENTAL_SALIDA=<carpeta>     conserva ahí los archivos y el informe
 *  - REFERENCIA_DOCUMENTAL_CANDIDATA=<archivo>  escribe el manifiesto calculado
 *    (nunca sobre el esperado; reemplazarlo es una decisión autorizada, R-82)
 *  - REFERENCIA_DOCUMENTAL_COMPLEMENTO_CANDIDATO=<archivo>  (fase 8.0.3, T-78) escribe
 *    el complemento de remuestreo; solo en el entorno de referencia y solo si el
 *    manifiesto coincide exactamente con el esperado. Nunca sobre el complemento
 *    aprobado.
 *
 * Fase 8.0.3 (T-78): fuera del entorno de referencia, la comparación usa la
 * tolerancia acotada de ToleranciaDeRemuestreo (solo imágenes remuestreadas) y el
 * complemento; en el entorno de referencia sigue siendo exacta.
 */
#[Group('referencia-documental')]
class ReferenciaDocumentalTest extends TestCase
{
    use RefreshDatabase;

    /** @var array<string, string>|null  archivos generados en este proceso */
    private static ?array $archivos = null;

    private static ?array $manifiesto = null;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        Storage::fake('builds');

        // Lo que varía entre ejecuciones se fija aquí, no en el motor.
        $this->travelTo(Carbon::parse(ManifiestoDeReferencia::RELOJ));
        $n = 0;
        Str::createRandomStringsUsing(function (int $largo) use (&$n) {
            return substr(str_repeat(hash('sha256', 'referencia-'.(++$n)), 4), 0, $largo);
        });
        $u = 0;
        Str::createUuidsUsing(fn () => Uuid::fromString(sprintf('00000000-0000-4000-8000-%012d', ++$u)));
    }

    protected function tearDown(): void
    {
        Str::createRandomStringsNormally();
        Str::createUuidsNormally();

        parent::tearDown();
    }

    /** Sin REFERENCIA_DOCUMENTAL_SALIDA, los archivos generados (unos 6 MB) se borran al terminar. */
    public static function tearDownAfterClass(): void
    {
        foreach (glob(sys_get_temp_dir().'/referencia-{documental,negativa}-'.getmypid(), GLOB_BRACE) ?: [] as $carpeta) {
            if (! getenv('REFERENCIA_DOCUMENTAL_SALIDA') || ! str_contains($carpeta, 'documental')) {
                (new \Illuminate\Filesystem\Filesystem)->deleteDirectory($carpeta);
            }
        }
        self::$archivos = self::$manifiesto = null;
        parent::tearDownAfterClass();
    }

    /** @return array<string, string> */
    private function generar(): array
    {
        if (self::$archivos !== null) {
            return self::$archivos;
        }

        $salida = getenv('REFERENCIA_DOCUMENTAL_SALIDA') ?: sys_get_temp_dir().'/referencia-documental-'.getmypid();
        $imagenes = $salida.'/_imagenes-de-entrada';
        @mkdir($imagenes, 0777, true);

        $proyecto = DatosDeReferencia::crear($imagenes);
        self::$archivos = GeneradorDeReferencia::generar($proyecto, $salida, fn () => $this->travel(1)->seconds());
        self::$manifiesto = ManifiestoDeReferencia::construir(self::$archivos);

        // Fuera del entorno de referencia se vuelve a resumir con la tolerancia de T-78.
        if (! ManifiestoDeReferencia::mismoEntorno($this->esperado(), self::$manifiesto)) {
            self::$manifiesto = ManifiestoDeReferencia::construir(self::$archivos, ToleranciaDeRemuestreo::desdeComplemento());
        }

        return self::$archivos;
    }

    private function esperado(): array
    {
        return json_decode((string) file_get_contents(ManifiestoDeReferencia::rutaEsperada()), true, flags: JSON_THROW_ON_ERROR);
    }

    public function test_genera_la_matriz_principal_completa_y_sin_recursos_externos(): void
    {
        $archivos = $this->generar();
        $principales = array_values(array_filter(array_keys($archivos), [GeneradorDeReferencia::class, 'esPrincipal']));

        $this->assertCount(7, GeneradorDeReferencia::estilos());
        $this->assertSame(GeneradorDeReferencia::nombresPrincipales(), $principales);
        $this->assertSame(['entregables_principales' => 42, 'html' => 21, 'pdf' => 21],
            array_diff_key(self::$manifiesto['resumen'], ['paginas_pdf' => 0]));

        foreach (self::$manifiesto['entregables'] as $nombre => $e) {
            if ($e['formato'] === 'html') {
                $this->assertSame([], $e['recursos_externos'], $nombre);
                $this->assertSame([], $e['recursos_sin_incrustar'], $nombre);
                $this->assertSame('Guía de Operación de Referencia — Sede Norte', $e['titulo'], $nombre.': variable {{sede}}');
                $this->assertArrayNotHasKey('operacion/borrador-interno', $e['paginas'], $nombre.': el borrador no sale');
                $this->assertSame(['primeros-pasos', 'operacion', 'solucion-de-problemas'], $e['secciones']);
            }
            if ($e['formato'] === 'pdf') {
                $this->assertGreaterThan(1, $e['paginas'], $nombre);
                $this->assertSame(['612x792'], $e['tamanos'], $nombre.': carta');
            }
            if ($e['formato'] === 'zip') {
                $this->assertSame([], $e['rutas_invalidas'], $nombre);
                $this->assertSame([], $e['recursos_faltantes'], $nombre);
            }
        }

        // Emisiones: A y B llevan logotipo de empresa; S no. El HTML de S tiene una imagen menos.
        $html = self::$manifiesto['entregables'];
        $this->assertSame($html['blueprint-A.html']['imagenes_incrustadas'] - 1, $html['blueprint-S.html']['imagenes_incrustadas']);
        $this->assertNotSame($html['blueprint-A.html']['huellas_de_imagenes'], $html['blueprint-B.html']['huellas_de_imagenes']);
    }

    public function test_coincide_con_el_manifiesto_esperado(): void
    {
        $this->generar();
        $calculado = self::$manifiesto;

        if ($candidata = getenv('REFERENCIA_DOCUMENTAL_CANDIDATA')) {
            $this->assertNotSame(realpath(ManifiestoDeReferencia::rutaEsperada()), realpath($candidata) ?: $candidata,
                'el manifiesto esperado no se sobrescribe desde la prueba');
            file_put_contents($candidata, json_encode($calculado, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)."\n");
        }

        $ruta = ManifiestoDeReferencia::rutaEsperada();
        $this->assertFileExists($ruta, 'Falta el manifiesto esperado. Ver docs/pruebas/GUIA_DE_PRUEBAS.md: se genera una candidata y se aprueba.');

        $esperado = json_decode((string) file_get_contents($ruta), true, flags: JSON_THROW_ON_ERROR);
        $complemento = is_file(ToleranciaDeRemuestreo::ruta()) ? ToleranciaDeRemuestreo::complemento() : null;
        $resultado = ManifiestoDeReferencia::comparar($esperado, $calculado, $complemento);
        $resultado['modo'] = ManifiestoDeReferencia::mismoEntorno($esperado, $calculado)
            ? 'entorno de referencia: comparación exacta'
            : 'otro entorno: contenido exacto y tolerancia acotada para las imágenes remuestreadas (T-78)';

        if ($candidato = getenv('REFERENCIA_DOCUMENTAL_COMPLEMENTO_CANDIDATO')) {
            $this->assertNotSame(realpath(ToleranciaDeRemuestreo::ruta()), realpath($candidato) ?: $candidato,
                'el complemento aprobado no se sobrescribe desde la prueba');
            $this->assertTrue(ManifiestoDeReferencia::mismoEntorno($esperado, $calculado),
                'el complemento solo se genera en el entorno de referencia');
            $this->assertSame([], ManifiestoDeReferencia::comparar($esperado, $calculado)['diferencias'],
                'el complemento solo se genera si el manifiesto coincide exactamente con el esperado');
            file_put_contents($candidato, json_encode(
                ManifiestoDeReferencia::complemento(self::$archivos, $calculado, hash_file('sha256', $ruta)),
                JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)."\n");
        }

        if ($salida = getenv('REFERENCIA_DOCUMENTAL_SALIDA')) {
            file_put_contents($salida.'/informe.json', json_encode([
                'identificador' => ManifiestoDeReferencia::IDENTIFICADOR,
                'resumen' => $calculado['resumen'],
                'entorno' => $calculado['entorno'],
                ...$resultado,
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)."\n");
        }

        $this->assertSame([], $resultado['diferencias'], implode("\n", $resultado['diferencias']));
    }

    /**
     * Comprobación negativa: copias modificadas de resultados reales. No se toca
     * la referencia aprobada ni el motor; las copias viven en una carpeta temporal.
     */
    public function test_el_comparador_detecta_modificaciones_intencionadas(): void
    {
        $archivos = $this->generar();
        $base = self::$manifiesto;
        $tmp = sys_get_temp_dir().'/referencia-negativa-'.getmypid();
        @mkdir($tmp, 0777, true);
        $diferencias = fn (array $alterado) => ManifiestoDeReferencia::comparar($base, $alterado)['diferencias'];

        // 1. Una letra cambiada dentro de una página del HTML.
        $html = (string) file_get_contents($archivos['handbook-A.html']);
        $this->assertStringContainsString('Glosario', $html);
        file_put_contents("{$tmp}/h.html", str_replace('Glosario', 'Glosarlo', $html));
        $m = $base;
        $m['entregables']['handbook-A.html'] = ['estilo' => 'handbook', 'emision' => 'A', 'formato' => 'html', ...HuellaDeHtml::de((string) file_get_contents("{$tmp}/h.html"))];
        $this->assertContains('handbook-A.html: el contenido de la página primeros-pasos/conceptos-basicos cambió', $diferencias($m));

        // 2. Tamaño de la página 2 del PDF cambiado con los mismos bytes de longitud (la xref sigue válida).
        $pdf = (string) file_get_contents($archivos['handbook-A.pdf']);
        $kids = [];
        preg_match('#/Kids\s*\[\s*(\d+)\s+0\s+R\s+(\d+)\s+0\s+R#', $pdf, $kids);
        $segunda = (int) $kids[2];
        $alterado = preg_replace('#('.$segunda.' 0 obj\s*<<\s*/Type /Page\s*/MediaBox \[0\.000 0\.000 )612\.000#', '${1}600.000', $pdf, 1);
        $this->assertNotSame($pdf, $alterado);
        $this->assertSame(strlen($pdf), strlen($alterado));
        $m = $base;
        $m['entregables']['handbook-A.pdf'] = ['estilo' => 'handbook', 'emision' => 'A', 'formato' => 'pdf', ...HuellaDePdf::de($alterado)];
        $this->assertContains('handbook-A.pdf: tamaño de página distinto (612x792 → 612x792, 600x792)', $diferencias($m));

        // 3. El PDF de otra emisión en lugar del correcto: páginas distintas.
        $m = $base;
        $m['entregables']['handbook-A.pdf'] = [...$base['entregables']['handbook-B.pdf'], 'emision' => 'A'];
        $this->assertNotEmpty(array_filter($diferencias($m), fn ($d) => str_starts_with($d, 'handbook-A.pdf: la página')));

        // 4. Solo los metadatos del PDF distintos (otra fecha de creación, otro /ID):
        //    los bytes cambian, la huella normalizada y las páginas no.
        $otraFecha = preg_replace_callback('#/(CreationDate|ModDate) \(D:(\d{14})#',
            fn ($f) => '/'.$f[1].' (D:'.str_pad((string) ((int) $f[2] + 1), 14, '0', STR_PAD_LEFT), $pdf);
        $otraFecha = preg_replace('#/ID\s*\[<([0-9a-f]{32})>#', '/ID[<'.str_repeat('a', 32).'>', $otraFecha, 1);
        $this->assertNotSame(hash('sha256', $pdf), hash('sha256', $otraFecha));
        $this->assertSame(HuellaDePdf::de($pdf)['sha256_normalizado'], HuellaDePdf::de($otraFecha)['sha256_normalizado']);
        $this->assertSame(HuellaDePdf::de($pdf)['sha256_paginas'], HuellaDePdf::de($otraFecha)['sha256_paginas']);

        // 5. ZIP con una entrada cambiada y otra inesperada.
        copy($archivos['complementario-carpeta.zip'], "{$tmp}/c.zip");
        $zip = new ZipArchive;
        $zip->open("{$tmp}/c.zip");
        $zip->addFromString('LEEME.txt', 'alterado');
        $zip->addFromString('extra/inesperado.txt', 'x');
        $zip->close();
        $m = $base;
        $m['entregables']['complementario-carpeta.zip'] = ['complementario' => true, 'formato' => 'zip',
            ...\Tests\Soporte\ReferenciaDocumental\HuellaDeZip::de("{$tmp}/c.zip")];
        $d = $diferencias($m);
        $this->assertContains('complementario-carpeta.zip: LEEME.txt cambió', $d);
        $this->assertContains('complementario-carpeta.zip: archivo inesperado extra/inesperado.txt', $d);

        // 6. Un entregable que falta y el mismo número de páginas con contenido distinto.
        $m = $base;
        unset($m['entregables']['opendocs-S.pdf']);
        $this->assertContains('opendocs-S.pdf: falta (no se generó)', $diferencias($m));
        $m = $base;
        $m['entregables']['opendocs-S.pdf']['sha256_paginas'][0] = str_repeat('f', 64);
        $this->assertContains('opendocs-S.pdf: la página 1 cambió (flujo de dibujo distinto)', $diferencias($m));
    }

    /**
     * Fase 8.0.3 (T-78): el complemento de remuestreo es coherente con la referencia
     * v1 (se generó con ella) y no se desvió: huellas recalculadas desde los datos
     * guardados, imágenes presentes en el manifiesto y PDF con la misma huella.
     */
    public function test_el_complemento_de_remuestreo_es_coherente_con_la_referencia(): void
    {
        $c = ToleranciaDeRemuestreo::complemento();
        $e = $this->esperado();

        $this->assertSame(ManifiestoDeReferencia::IDENTIFICADOR, $c['identificador']);
        $this->assertSame(hash_file('sha256', ManifiestoDeReferencia::rutaEsperada()), $c['procedencia']['sha256_manifiesto_esperado'],
            'el complemento se generó con este manifiesto esperado');
        $this->assertSame(ToleranciaDeRemuestreo::NIVEL_MAXIMO, $c['politica']['nivel_maximo_por_canal']);
        $this->assertSame(ToleranciaDeRemuestreo::PROPORCION_MAXIMA, $c['politica']['proporcion_maxima_de_pixeles']);
        $this->assertSame(array_keys(ImagenesDeReferencia::REMUESTREADAS), array_keys($c['imagenes_remuestreadas']));

        $todas = array_merge(...array_values(array_map(fn ($x) => $x['huellas_de_imagenes'] ?? [], $e['entregables'])));
        $originales = array_column($e['recursos'], 'sha256_pixeles');
        foreach ($c['imagenes_remuestreadas'] as $id => $i) {
            $pixeles = ToleranciaDeRemuestreo::descomprimir($i['pixeles_argb']);
            $this->assertSame($i['ancho'] * $i['alto'] * 4, strlen($pixeles), $id);
            $this->assertSame($i['sha256_pixeles'], hash('sha256', "{$i['ancho']}x{$i['alto']}".$pixeles), $id);
            $this->assertContains($i['sha256_pixeles'], $todas, "{$id}: está en los HTML de la referencia");
            $this->assertNotContains($i['sha256_pixeles'], $originales, "{$id}: no es un recurso original");
            $this->assertSame(ImagenesDeReferencia::REMUESTREADAS[$id]['origen'], $i['origen']);
        }
        foreach ($c['muestras_remuestreadas'] as $huella => $m) {
            $this->assertSame($huella, \Tests\Soporte\ReferenciaDocumental\HuellaDePdf::huellaDeMuestras(
                $m['ancho'], $m['alto'], $m['componentes'], ToleranciaDeRemuestreo::descomprimir($m['muestras'])));
        }
        $pdf = array_keys(array_filter($e['entregables'], fn ($x) => $x['formato'] === 'pdf'));
        $this->assertSame($pdf, array_keys($c['pdf']));
        foreach ($c['pdf'] as $nombre => $p) {
            $this->assertSame($e['entregables'][$nombre]['sha256_normalizado'], $p['sha256_normalizado'], $nombre);
            foreach ($p['regiones'] as $pagina => $regiones) {
                $this->assertLessThanOrEqual($e['entregables'][$nombre]['paginas'], (int) $pagina);
                foreach ($regiones as $r) {
                    $this->assertArrayHasKey($r['imagen'], ImagenesDeReferencia::REMUESTREADAS);
                }
            }
        }
    }

    /**
     * Fase 8.0.3 (T-78), HTML y ZIP: fuera del entorno de referencia solo se acepta
     * una diferencia de 1 nivel en hasta el 5 % de los píxeles de una imagen
     * remuestreada, en su sitio y con sus dimensiones. Todo lo demás se rechaza; y
     * en el entorno de referencia no se acepta ni eso.
     */
    public function test_la_tolerancia_del_html_solo_acepta_lo_autorizado(): void
    {
        $archivos = $this->generar();
        $esperado = $this->esperado();
        $complemento = ToleranciaDeRemuestreo::complemento();
        // Las alteraciones parten de los píxeles de REFERENCIA (del complemento), no de los de
        // este entorno: así la prueba es la misma en Linux y en Windows.
        $html = $this->conImagenesDeReferencia((string) file_get_contents($archivos['handbook-B.html']), $complemento);
        $referencia = ManifiestoDeReferencia::mismoEntorno($esperado, self::$manifiesto);
        $cliente = $complemento['imagenes_remuestreadas']['logo-cliente'];
        $emisora = $complemento['imagenes_remuestreadas']['logo-emisora-b'];

        $comparar = function (string $alterado, bool $multientorno = true, string $nombre = 'handbook-B.html') use ($esperado, $complemento) {
            $t = ToleranciaDeRemuestreo::desdeComplemento($complemento);
            $m = self::$manifiesto;
            $m['entregables'][$nombre] = ['estilo' => 'handbook', 'emision' => substr($nombre, -6, 1), 'formato' => 'html',
                ...\Tests\Soporte\ReferenciaDocumental\HuellaDeHtml::de($alterado, $multientorno ? $t : null, $nombre)];
            $m['tolerancia_aplicada'] = $t->aceptadas;

            return [ManifiestoDeReferencia::comparar($esperado, $m, $complemento, $multientorno), $t->aceptadas];
        };
        $sinDiferencias = function (array $r) {
            // Solo cuenta lo que no es el aviso de bytes (los PNG recodificados cambian los bytes).
            return array_values(array_filter($r[0]['diferencias'], fn ($d) => ! str_contains($d, 'byte a byte')));
        };

        // Sin cambios: pasa fuera del entorno de referencia; en el modo exacto, solo en el entorno de referencia
        // (en otro entorno, el resto de los entregables de este equipo no son idénticos a la referencia).
        $this->assertSame([], $sinDiferencias($comparar($html)));
        if ($referencia) {
            $this->assertSame([], $sinDiferencias($comparar($html, false)));
        }

        // 1. Dentro de la tolerancia (1 nivel, 4 % de los píxeles): aceptada fuera del entorno de referencia...
        $dentro = $this->alterarImagen($html, $cliente['sha256_pixeles'], fn ($x, $y, $w) => ($y * $w + $x) % 25 === 0 ? 1 : 0);
        [$r, $aceptadas] = $comparar($dentro);
        $this->assertSame([], $sinDiferencias([$r]));
        $this->assertCount(1, $aceptadas);
        $this->assertSame('logo-cliente', $aceptadas[0]['imagen']);
        $this->assertNotEmpty(array_filter($r['avisos'], fn ($a) => str_contains($a, 'aceptada con tolerancia')), 'se informa');
        // ...y rechazada en el entorno de referencia (exacto).
        $this->assertContains('handbook-B.html: cambiaron los píxeles de alguna imagen incrustada (logotipos o capturas)', $sinDiferencias($comparar($dentro, false)));

        $rechazada = fn (string $alterado) => $this->assertNotEmpty($sinDiferencias($comparar($alterado)));

        // 2. Más de 1 nivel, aunque sea en un solo píxel.
        $rechazada($this->alterarImagen($html, $cliente['sha256_pixeles'], fn ($x, $y) => $x === 10 && $y === 10 ? 2 : 0));
        // 3. Más del 5 % de los píxeles a 1 nivel.
        $rechazada($this->alterarImagen($html, $cliente['sha256_pixeles'], fn ($x, $y, $w) => ($y * $w + $x) % 10 === 0 ? 1 : 0));
        // 4. Imagen sustituida (otra de las mismas dimensiones).
        $rechazada($this->alterarImagen($html, $cliente['sha256_pixeles'], fn () => 200));
        // 5. Una imagen que NO es remuestreada (la captura original), a 1 nivel.
        $captura = array_values(array_diff((\Tests\Soporte\ReferenciaDocumental\HuellaDeHtml::de($html))['huellas_de_imagenes'],
            [$cliente['sha256_pixeles'], $emisora['sha256_pixeles']]))[0];
        $rechazada($this->alterarImagen($html, $captura, fn ($x, $y) => $x === 5 && $y === 5 ? 1 : 0));
        // 6. Cambio de dimensiones (95 × 96).
        $rechazada($this->alterarImagen($html, $cliente['sha256_pixeles'], fn () => 0, 95));
        // 7. Cambio de posición: el logotipo de la emisora y el del cliente intercambian su lugar.
        $rechazada($this->intercambiarImagenes($html, $cliente['sha256_pixeles'], $emisora['sha256_pixeles']));
        // 8. Cambio de texto.
        $rechazada(str_replace('Glosario', 'Glosarlo', $dentro));
        // 9. Cambio de estructura: una página menos (y su sección queda distinta).
        $datos = preg_match('#<script type="application/json" id="datos-documento">(.*?)</script>#s', $html, $m) ? $m[1] : '';
        $j = json_decode($datos, true);
        array_pop($j['secciones'][0]['paginas']);
        $rechazada(str_replace($datos, json_encode($j, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), $html));
        array_pop($j['secciones']);
        $rechazada(str_replace($datos, json_encode($j, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), $html));
        // 10. Entregable faltante, también fuera del entorno de referencia.
        $m = self::$manifiesto;
        unset($m['entregables']['handbook-B.html']);
        $this->assertContains('handbook-B.html: falta (no se generó)',
            ManifiestoDeReferencia::comparar($esperado, $m, $complemento, true)['diferencias']);
        // 11. Fuera del entorno de referencia, sin complemento, no se da por bueno.
        $this->assertNotSame([], ManifiestoDeReferencia::comparar($esperado, $esperado, null, true)['diferencias']);
    }

    /**
     * Fase 8.0.3 (T-78), PDF: fuera del entorno de referencia el PDF se compara exacto
     * sin los flujos de imagen, y cada imagen por sus muestras; solo las remuestreadas
     * admiten la tolerancia. Páginas, flujos de dibujo (posición) y dimensiones, exactos.
     */
    public function test_la_tolerancia_del_pdf_solo_acepta_lo_autorizado(): void
    {
        $archivos = $this->generar();
        $esperado = $this->esperado();
        $complemento = ToleranciaDeRemuestreo::complemento();
        $nombre = 'handbook-B.pdf';
        $bytes = (string) file_get_contents($archivos[$nombre]);
        // Con la tolerancia, como lo resume la prueba fuera del entorno de referencia (en el de
        // referencia no cambia nada: las huellas ya son las de referencia).
        $huella = \Tests\Soporte\ReferenciaDocumental\HuellaDePdf::de($bytes, ToleranciaDeRemuestreo::desdeComplemento($complemento), $nombre);
        $diferencias = function (array $pdf) use ($esperado, $complemento, $nombre) {
            $m = self::$manifiesto;
            $m['entregables'][$nombre] = ['estilo' => 'handbook', 'emision' => 'B', 'formato' => 'pdf', ...$pdf];

            return ManifiestoDeReferencia::comparar($esperado, $m, $complemento, true)['diferencias'];
        };
        $this->assertSame([], $diferencias($huella), 'el PDF de referencia pasa en modo multientorno');

        // Muestras de la imagen del cliente (RGB) y de la captura (no remuestreada).
        $cliente = array_values(array_filter($huella['imagenes'], fn ($i) => $i['ancho'] === 96 && $i['componentes'] === 3))[0];
        $captura = array_values(array_filter($huella['imagenes'], fn ($i) => $i['ancho'] === 400 && $i['componentes'] === 3))[0];
        // Muestras de REFERENCIA del logotipo (del complemento), para que la prueba sea la misma en todo entorno.
        $muestrasCliente = ToleranciaDeRemuestreo::descomprimir($complemento['muestras_remuestreadas'][$cliente['sha256_muestras']]['muestras']);
        $muestrasCaptura = \Tests\Soporte\ReferenciaDocumental\HuellaDePdf::muestrasDe($bytes, $captura['objeto']);
        $alterar = function (string $m, int $cada, int $nivel) {
            for ($i = 0; $i < strlen($m); $i += 3 * $cada) {
                $m[$i] = chr(min(255, ord($m[$i]) + $nivel) === ord($m[$i]) ? ord($m[$i]) - $nivel : ord($m[$i]) + $nivel);
            }

            return $m;
        };
        $con = function (array $imagen, string $muestras) use ($huella, $complemento, $nombre) {
            $t = ToleranciaDeRemuestreo::desdeComplemento($complemento);
            $h = $t->huellaDeMuestras($imagen['ancho'], $imagen['alto'], $imagen['componentes'], $muestras, $nombre);
            $pdf = $huella;
            foreach ($pdf['imagenes'] as $k => $i) {
                if ($i['objeto'] === $imagen['objeto']) {
                    $pdf['imagenes'][$k]['sha256_muestras'] = $h;
                }
            }

            return [$pdf, $t->aceptadas];
        };

        // 1. Imagen remuestreada a 1 nivel en el 4 % de los píxeles: aceptada (e informada).
        [$pdf, $aceptadas] = $con($cliente, $alterar($muestrasCliente, 25, 1));
        $this->assertSame([], $diferencias($pdf));
        $this->assertSame('logo-cliente', $aceptadas[0]['imagen']);
        // 2. A 2 niveles: rechazada. 3. En el 10 % de los píxeles: rechazada.
        $this->assertContains("{$nombre}: cambiaron los píxeles de la imagen {$cliente['objeto']} (96×96)", $diferencias($con($cliente, $alterar($muestrasCliente, 25, 2))[0]));
        $this->assertNotSame([], $diferencias($con($cliente, $alterar($muestrasCliente, 10, 1))[0]));
        // 4. Una imagen no remuestreada (la captura), a 1 nivel en un píxel: rechazada.
        $this->assertNotSame([], $diferencias($con($captura, $alterar($muestrasCaptura, 100000, 1))[0]));
        // 5. Dimensiones distintas.
        $pdf = $huella;
        $pdf['imagenes'][array_search($cliente, $huella['imagenes'], true)]['ancho'] = 95;
        $this->assertContains("{$nombre}: la imagen {$cliente['objeto']} cambió de dimensiones o de formato (96×96×3 → 95×96×3)", $diferencias($pdf));
        // 6. Posición: el flujo de dibujo de la portada (donde está el «cm» de cada imagen) cambia.
        $pdf = $huella;
        $pdf['sha256_paginas'][0] = hash('sha256', 'otra posición');
        $this->assertContains("{$nombre}: la página 1 cambió (flujo de dibujo distinto)", $diferencias($pdf));
        // 7. Páginas añadidas o eliminadas.
        $pdf = $huella;
        $pdf['paginas']++;
        $pdf['sha256_paginas'][] = hash('sha256', 'página extra');
        $this->assertNotSame([], $diferencias($pdf));
        $pdf = $huella;
        $pdf['paginas']--;
        array_pop($pdf['sha256_paginas']);
        $this->assertNotSame([], $diferencias($pdf));
        // 8. Cualquier otro objeto del PDF (fuentes, enlaces, diccionarios): exacto.
        $pdf = $huella;
        $pdf['sha256_sin_imagenes'] = hash('sha256', 'otro');
        $this->assertNotSame([], $diferencias($pdf));
        // 9. Una imagen de más o de menos.
        $pdf = $huella;
        array_pop($pdf['imagenes']);
        $this->assertNotSame([], $diferencias($pdf));
    }

    /** El HTML con las imágenes remuestreadas sustituidas por las de referencia (píxeles del complemento). */
    private function conImagenesDeReferencia(string $html, array $complemento): string
    {
        return (string) preg_replace_callback('#data:image/png;base64,([A-Za-z0-9+/=]+)#', function ($m) use ($complemento) {
            $img = imagecreatefromstring((string) base64_decode($m[1]));
            foreach ($complemento['imagenes_remuestreadas'] as $r) {
                if (imagesx($img) !== $r['ancho'] || imagesy($img) !== $r['alto']) {
                    continue;
                }
                $ref = imagecreatetruecolor($r['ancho'], $r['alto']);
                imagealphablending($ref, false);
                imagesavealpha($ref, true);
                $p = array_values(unpack('N*', ToleranciaDeRemuestreo::descomprimir($r['pixeles_argb'])));
                foreach ($p as $i => $color) {
                    imagesetpixel($ref, $i % $r['ancho'], intdiv($i, $r['ancho']), $color);
                }
                ob_start();
                imagepng($ref);

                return 'data:image/png;base64,'.base64_encode((string) ob_get_clean());
            }

            return $m[0];
        }, $html);
    }

    /** Copia del HTML con la imagen de huella $huella transformada (+$nivel por canal RGB en cada píxel). */
    private function alterarImagen(string $html, string $huella, callable $nivel, ?int $ancho = null): string
    {
        return (string) preg_replace_callback('#data:image/png;base64,([A-Za-z0-9+/=]+)#', function ($m) use ($huella, $nivel, $ancho) {
            $png = (string) base64_decode($m[1]);
            if (ImagenesDeReferencia::huellaDePixeles($png) !== $huella) {
                return $m[0];
            }
            $img = imagecreatefromstring($png);
            $w = imagesx($img);
            $h = imagesy($img);
            if ($ancho !== null) {
                $nueva = imagecreatetruecolor($ancho, $h);
                imagealphablending($nueva, false);
                imagesavealpha($nueva, true);
                imagecopy($nueva, $img, 0, 0, 0, 0, $ancho, $h);
                $img = $nueva;
            } else {
                imagealphablending($img, false);
                imagesavealpha($img, true);
                for ($y = 0; $y < $h; $y++) {
                    for ($x = 0; $x < $w; $x++) {
                        $n = $nivel($x, $y, $w);
                        if ($n === 0) {
                            continue;
                        }
                        $c = imagecolorat($img, $x, $y);
                        $r = ($c >> 16) & 0xFF;
                        $r = $n >= 200 ? 255 - $r : ($r + $n <= 255 ? $r + $n : $r - $n);
                        imagesetpixel($img, $x, $y, ($c & ~(0xFF << 16)) | ($r << 16));
                    }
                }
            }
            ob_start();
            imagepng($img);

            return 'data:image/png;base64,'.base64_encode((string) ob_get_clean());
        }, $html);
    }

    /** Copia del HTML con dos imágenes intercambiadas de lugar (mismos píxeles, otra posición). */
    private function intercambiarImagenes(string $html, string $a, string $b): string
    {
        $uris = [];
        preg_match_all('#data:image/png;base64,[A-Za-z0-9+/=]+#', $html, $todas);
        foreach (array_unique($todas[0]) as $uri) {
            $uris[ImagenesDeReferencia::huellaDePixeles((string) base64_decode(substr($uri, 22)))] = $uri;
        }

        return strtr($html, [$uris[$a] => $uris[$b], $uris[$b] => $uris[$a]]);
    }
}
