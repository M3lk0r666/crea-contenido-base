<?php

namespace Tests\Feature;

use App\Services\Import\Word\EstructuraDeWord;
use App\Services\Import\Word\LectorDeWord;
use App\Services\Import\Word\ValidadorDeWord;
use Tests\ArmaDocumentosDeWord;
use Tests\TestCase;

/**
 * Revisar un .docx antes de importarlo.
 *
 * El .docx de prueba se arma aquí mismo, como hace ImportarCarpetaTest con su
 * carpeta: así no hay binarios que mantener y el XML que se escribe documenta
 * exactamente lo que el lector espera encontrar.
 *
 * Ojo con los identificadores de estilo: se escriben «Ttulo1» a propósito,
 * porque es lo que pone Word en español —sin el acento— y dar por hecho
 * «Heading1» rompía la detección con los documentos reales.
 */
class ValidarWordTest extends TestCase
{
    use ArmaDocumentosDeWord;

    protected function setUp(): void
    {
        parent::setUp();
        $this->prepararCarpetaDeWord();
    }

    protected function tearDown(): void
    {
        $this->limpiarCarpetaDeWord();
        parent::tearDown();
    }

    private function validador(): ValidadorDeWord
    {
        return new ValidadorDeWord(new LectorDeWord, new EstructuraDeWord);
    }

    public function test_dos_niveles_dan_secciones_con_paginas(): void
    {
        $archivo = $this->docx([
            ['Ttulo', 'Guía de telefonía'],
            ['Ttulo1', 'Zoom Phone'],
            ['Ttulo2', 'Dar de alta un usuario'],
            ['Normal', 'Invitar a un usuario por correo.'],
            ['Ttulo2', 'Eliminar un usuario'],
            ['Normal', 'Quitar al usuario de la plataforma.'],
            ['Ttulo1', 'PBX Grandstream'],
            ['Ttulo2', 'Troncal SIP'],
            ['Normal', 'Configurar la troncal.'],
        ]);

        $revision = $this->validador()->revisar($archivo);

        $this->assertSame('Guía de telefonía', $revision->titulo);
        $this->assertTrue($revision->tituloPropio);
        $this->assertCount(2, $revision->arbol);
        $this->assertSame('Zoom Phone', $revision->arbol[0]['nombre']);
        $this->assertCount(2, $revision->arbol[0]['paginas']);
        $this->assertSame('Dar de alta un usuario', $revision->arbol[0]['paginas'][0]['titulo']);
        $this->assertSame(3, $revision->totalDePaginas());
        $this->assertTrue($revision->sirve());
    }

    public function test_con_un_solo_nivel_los_titulos_son_las_paginas(): void
    {
        /*
         * Es el caso de la Guía de OneDrive: cinco Título 1 y ningún Título 2.
         * Tratarlos como secciones daba cinco secciones vacías y el contenido
         * se tiraba entero.
         */
        $archivo = $this->docx([
            ['Ttulo', 'Guía de OneDrive'],
            ['Ttulo1', 'Subir o crear archivo'],
            ['Normal', 'Dar clic en Cargar.'],
            ['Ttulo1', 'Compartir archivos'],
            ['Normal', 'Elegir con quién se comparte.'],
        ]);

        $revision = $this->validador()->revisar($archivo);

        $this->assertCount(1, $revision->arbol);
        $this->assertSame('Guía de OneDrive', $revision->arbol[0]['nombre']);
        $this->assertSame(2, $revision->totalDePaginas());
        $this->assertTrue($revision->sirve());
    }

    public function test_una_seccion_sin_paginas_es_un_error(): void
    {
        // Mayoría de Título 1 con hijos, pero uno sin ellos: su contenido se
        // perdería en silencio, así que tiene que avisar y no dejar importar.
        $archivo = $this->docx([
            ['Ttulo1', 'Con páginas'],
            ['Ttulo2', 'Una página'],
            ['Normal', 'Contenido.'],
            ['Ttulo1', 'Sin páginas'],
            ['Normal', 'Esto se perdería.'],
        ]);

        $revision = $this->validador()->revisar($archivo);

        $this->assertFalse($revision->sirve());
        $this->assertStringContainsString('Sin páginas', $revision->errores()[0]->mensaje);
    }

    public function test_los_titulos_vacios_impiden_importar(): void
    {
        $archivo = $this->docx([
            ['Ttulo1', 'Sección'],
            ['Ttulo1', ''],
            ['Normal', 'Algo.'],
        ]);

        $revision = $this->validador()->revisar($archivo);

        $this->assertFalse($revision->sirve());
        $this->assertStringContainsString('vacío', $revision->errores()[0]->mensaje);
    }

    public function test_cada_titulo_vacio_se_reporta_por_separado_y_con_su_ubicacion(): void
    {
        /*
         * «Hay 2 títulos vacíos» no alcanza para encontrarlos en un documento
         * de 250 párrafos: cada uno tiene que decir dónde está.
         */
        $archivo = $this->docx([
            ['Ttulo1', 'Primera'],
            ['Normal', 'Texto de la primera.'],
            ['Ttulo1', ''],
            ['Ttulo1', 'Segunda'],
            ['Normal', 'Texto de la segunda.'],
            ['Ttulo1', ''],
        ]);

        $errores = $this->validador()->revisar($archivo)->errores();
        $vacios = array_values(array_filter($errores, fn ($e) => str_contains($e->mensaje, 'vacío')));

        $this->assertCount(2, $vacios);
        $this->assertStringContainsString('Texto de la primera.', (string) $vacios[0]->donde);
        $this->assertStringContainsString('Texto de la segunda.', (string) $vacios[1]->donde);
        $this->assertNotNull($vacios[0]->ubicacion());
        $this->assertNotSame($vacios[0]->posicion, $vacios[1]->posicion);
    }

    public function test_el_aviso_del_titulo_vacio_explica_que_no_basta_con_borrar_el_texto(): void
    {
        // Es la razón por la que «hago ajustes y sigue saliendo»: al borrar
        // solo el texto, el párrafo conserva el estilo de título.
        $archivo = $this->docx([['Ttulo1', 'Sección'], ['Ttulo1', '']]);

        $mensaje = $this->validador()->revisar($archivo)->errores()[0]->mensaje;

        $this->assertStringContainsString('solo borras el texto', $mensaje);
    }

    public function test_la_ubicacion_no_cuenta_mas_parrafos_de_los_que_hay(): void
    {
        // El lector descarta los párrafos vacíos; usar cuántos bloques quedan
        // como denominador daba cosas como «párrafo 151 de 67».
        $archivo = $this->docx([
            ['Ttulo1', 'Sección'],
            ['Normal', ''],
            ['Normal', ''],
            ['Normal', 'Requisitos:', true],
        ]);

        $sugerencia = $this->validador()->revisar($archivo)->deNivel('sugerencia')[0];

        $this->assertNotNull($sugerencia->deCuantos);
        $this->assertGreaterThanOrEqual($sugerencia->posicion, $sugerencia->deCuantos);
    }

    public function test_sin_ningun_titulo_no_se_puede_importar(): void
    {
        $archivo = $this->docx([['Normal', 'Solo texto suelto.']]);

        $revision = $this->validador()->revisar($archivo);

        $this->assertFalse($revision->sirve());
        $this->assertSame([], $revision->arbol);
    }

    public function test_sin_titulo_propio_se_usa_el_nombre_del_archivo(): void
    {
        $archivo = $this->docx([['Ttulo1', 'Algo'], ['Normal', 'Texto.']], 'mi-guia');

        $revision = $this->validador()->revisar($archivo);

        $this->assertSame('mi-guia', $revision->titulo);
        $this->assertFalse($revision->tituloPropio);
        $this->assertNotEmpty($revision->deNivel('aviso'));
    }

    public function test_una_negrita_suelta_se_propone_como_titulo(): void
    {
        // El caso más común de los documentos reales: los apartados están en
        // negritas y no como estilo de título.
        $archivo = $this->docx([
            ['Ttulo1', 'Sección'],
            ['Normal', 'Requisitos:', true],
            ['Normal', 'Una laptop con puertos USB.'],
        ]);

        $revision = $this->validador()->revisar($archivo);

        $sugerencias = $revision->deNivel('sugerencia');
        $textos = array_map(fn ($h) => (string) $h->donde, $sugerencias);

        $this->assertContains('Requisitos:', $textos);
    }

    public function test_una_negrita_antes_de_una_captura_no_se_empuja_a_titulo(): void
    {
        /*
         * «Vista: Mi Pc – Archivos Locales» es el pie de la captura que sigue,
         * no un apartado. Decirle «márcalo como Título» a secas hacía que un
         * pie de imagen acabara convertido en una página con una sola foto.
         */
        $archivo = $this->docx([
            ['Ttulo1', 'Sección'],
            ['Normal', 'Vista: Mi Pc – Archivos Locales', true],
            ['Imagen', ''],
        ]);

        $sugerencia = $this->validador()->revisar($archivo)->deNivel('sugerencia')[0];

        $this->assertSame('Vista: Mi Pc – Archivos Locales', $sugerencia->donde);
        $this->assertStringContainsString('captura', $sugerencia->mensaje);
        $this->assertStringContainsString('déjalo como está', $sugerencia->mensaje);
    }

    public function test_una_negrita_sin_captura_detras_si_se_propone_como_apartado(): void
    {
        $archivo = $this->docx([
            ['Ttulo1', 'Sección'],
            ['Normal', 'Requisitos:', true],
            ['Normal', 'Una laptop con puertos USB.'],
        ]);

        $sugerencia = $this->validador()->revisar($archivo)->deNivel('sugerencia')[0];

        $this->assertStringContainsString('apartado sin marcar', $sugerencia->mensaje);
    }

    public function test_cuenta_pasos_notas_y_capturas_de_cada_pagina(): void
    {
        $archivo = $this->docx([
            ['Ttulo1', 'Sección'],
            ['Ttulo2', 'Alta de usuario'],
            ['Normal', 'Antes de empezar.'],
            ['ListaNumerada', 'Abrir el portal.'],
            ['ListaNumerada', 'Dar clic en Agregar.'],
            ['Normal', '1.- Escrito a mano.'],
            ['Normal', 'Advertencia: se borra sin preguntar.'],
            ['Imagen', ''],
        ]);

        $pagina = $this->validador()->revisar($archivo)->arbol[0]['paginas'][0];

        $this->assertSame(3, $pagina['pasos']);     // dos de lista y uno a mano
        $this->assertSame(1, $pagina['notas']);
        $this->assertSame(1, $pagina['capturas']);
        $this->assertSame(1, $pagina['parrafos']);
    }

    public function test_solo_se_descarta_lo_degenerado_no_lo_pequeno(): void
    {
        /*
         * Filtrar por tamaño perdía contenido real: barras de herramientas
         * de 1121x163, menús verticales de 231x529, botones de 154x64 y los
         * iconos en línea, que este sistema sí admite. El membrete se
         * reconoce porque se repite en cada página, no porque sea grande.
         */
        $validador = $this->validador();

        $this->assertTrue($validador->esAprovechable(1200, 700), 'una captura normal');
        $this->assertTrue($validador->esAprovechable(40, 40), 'un icono en línea es contenido');
        $this->assertTrue($validador->esAprovechable(1121, 163), 'una barra de herramientas');
        $this->assertTrue($validador->esAprovechable(231, 529), 'un menú vertical');
        $this->assertTrue($validador->esAprovechable(2549, 367), 'ancha, pero puede ser un diagrama');

        $this->assertFalse($validador->esAprovechable(4, 300), 'un filete de 4 px no es captura');
        $this->assertFalse($validador->esAprovechable(2000, 6), 'una línea tampoco');
    }

    public function test_un_archivo_que_no_es_docx_avisa_con_claridad(): void
    {
        $archivo = $this->carpeta.'/falso.docx';
        file_put_contents($archivo, 'esto no es un zip');

        $this->expectExceptionMessageMatches('/no se pudo abrir|docx/i');

        $this->validador()->revisar($archivo);
    }

    public function test_el_comando_muestra_el_arbol_y_falla_si_hay_errores(): void
    {
        $bueno = $this->docx([['Ttulo', 'Buena'], ['Ttulo1', 'Una página'], ['Normal', 'Texto.']], 'buena');

        $this->artisan('contenido:validar-word', ['archivo' => $bueno])
            ->expectsOutputToContain('Una página')
            ->assertSuccessful();

        $malo = $this->docx([['Ttulo1', 'Sección'], ['Ttulo1', '']], 'mala');

        $this->artisan('contenido:validar-word', ['archivo' => $malo])
            ->assertFailed();
    }
}
