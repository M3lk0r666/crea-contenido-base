<?php

namespace Tests\Feature;

use App\Services\Import\Word\ConvertidorDeWord;
use App\Services\Import\Word\EstructuraDeWord;
use App\Services\Import\Word\LectorDeWord;
use App\Services\Import\Word\ValidadorDeWord;
use Tests\ArmaDocumentosDeWord;
use Tests\TestCase;

/**
 * Convertir un .docx en la carpeta que ya sabe importar el sistema.
 *
 * Lo que se comprueba es que la carpeta tenga exactamente la forma que
 * espera ImportadorDeCarpeta: si eso se cumple, importar ya está probado
 * por su propia prueba y no hay que repetirlo aquí.
 */
class ConvertirWordTest extends TestCase
{
    use ArmaDocumentosDeWord;

    private string $salida;

    protected function setUp(): void
    {
        parent::setUp();
        $this->prepararCarpetaDeWord();
        $this->salida = $this->carpeta.'/salida';
    }

    protected function tearDown(): void
    {
        $this->limpiarCarpetaDeWord();
        parent::tearDown();
    }

    private function convertidor(): ConvertidorDeWord
    {
        $lector = new LectorDeWord;
        $estructura = new EstructuraDeWord;

        return new ConvertidorDeWord($lector, $estructura, new ValidadorDeWord($lector, $estructura));
    }

    public function test_produce_la_carpeta_con_la_forma_que_espera_el_importador(): void
    {
        $archivo = $this->docx([
            ['Ttulo', 'Guía de telefonía'],
            ['Ttulo1', 'Zoom Phone'],
            ['Ttulo2', 'Dar de alta un usuario'],
            ['Normal', 'Invitar a un usuario por correo.'],
            ['ListaNumerada', 'Abrir el portal.'],
        ]);

        $r = $this->convertidor()->convertir($archivo, $this->salida);

        $this->assertFileExists($this->salida.'/guia.txt');
        $this->assertDirectoryExists($this->salida.'/imagenes');
        $this->assertFileExists($this->salida.'/contenido/zoom-phone/_plataforma.txt');

        $this->assertStringContainsString('titulo: Guía de telefonía', file_get_contents($this->salida.'/guia.txt'));
        $this->assertStringContainsString('plataformas: zoom-phone', file_get_contents($this->salida.'/guia.txt'));
        $this->assertSame(1, $r['secciones']);
        $this->assertSame(1, $r['paginas']);
    }

    public function test_cada_pagina_lleva_su_encabezado_y_su_cuerpo(): void
    {
        $archivo = $this->docx([
            ['Ttulo1', 'Zoom Phone'],
            ['Ttulo2', 'Dar de alta un usuario'],
            ['Normal', 'Categoría: Usuarios'],
            ['Normal', 'Invitar a un usuario por correo.'],
            ['ListaNumerada', 'Abrir el portal.'],
            ['ListaNumerada', 'Dar clic en Agregar.'],
            ['Normal', 'Advertencia: se borra sin preguntar.'],
        ]);

        $this->convertidor()->convertir($archivo, $this->salida);

        $md = file_get_contents($this->salida.'/contenido/zoom-phone/10-dar-de-alta-un-usuario.md');

        // El encabezado «---» es lo que el importador exige para leer la página.
        $this->assertStringStartsWith("---\n", $md);
        $this->assertStringContainsString('titulo: Dar de alta un usuario', $md);
        $this->assertStringContainsString('categoria: Usuarios', $md);
        // El primer párrafo corto se vuelve el resumen y sale del cuerpo.
        $this->assertStringContainsString('resumen: Invitar a un usuario por correo.', $md);
        $this->assertSame(1, substr_count($md, 'Invitar a un usuario por correo.'));
        // Pasos numerados y nota con el vocabulario del sistema.
        $this->assertStringContainsString("1. Abrir el portal.", $md);
        $this->assertStringContainsString("2. Dar clic en Agregar.", $md);
        $this->assertStringContainsString('> **Advertencia:** se borra sin preguntar.', $md);
    }

    public function test_la_categoria_queda_declarada_en_la_seccion(): void
    {
        $archivo = $this->docx([
            ['Ttulo1', 'Zoom Phone'],
            ['Ttulo2', 'Alta'],
            ['Normal', 'Categoría: Usuarios'],
            ['Ttulo2', 'Baja'],
            ['Normal', 'Categoría: Usuarios'],
        ]);

        $this->convertidor()->convertir($archivo, $this->salida);

        $plataforma = file_get_contents($this->salida.'/contenido/zoom-phone/_plataforma.txt');

        // Una sola vez aunque dos páginas la usen.
        $this->assertStringContainsString('categorias: Usuarios', $plataforma);
    }

    public function test_las_negritas_del_documento_llegan_como_markdown(): void
    {
        $archivo = $this->docx([
            ['Ttulo1', 'Sección'],
            ['Ttulo2', 'Página'],
            ['Normal', 'Resumen corto.'],
            ['NegritaDentro', 'Dar clic en Agregar usuarios'],
        ]);

        $this->convertidor()->convertir($archivo, $this->salida);
        $md = file_get_contents($this->salida.'/contenido/seccion/10-pagina.md');

        $this->assertStringContainsString('Dar clic en **Agregar usuarios**', $md);
    }

    public function test_las_paginas_se_numeran_para_poder_reordenarlas(): void
    {
        $archivo = $this->docx([
            ['Ttulo1', 'Sección'],
            ['Ttulo2', 'Primera'], ['Normal', 'a.'],
            ['Ttulo2', 'Segunda'], ['Normal', 'b.'],
        ]);

        $this->convertidor()->convertir($archivo, $this->salida);

        // De diez en diez: deja meter una página en medio sin renombrar todo.
        $this->assertFileExists($this->salida.'/contenido/seccion/10-primera.md');
        $this->assertFileExists($this->salida.'/contenido/seccion/20-segunda.md');
    }

    public function test_las_capturas_se_copian_y_se_referencian(): void
    {
        $archivo = $this->docx([
            ['Ttulo1', 'Sección'],
            ['Ttulo2', 'Página'],
            ['Normal', 'Resumen.'],
            ['Normal', 'La ventana de alta se ve así:'],
            ['Imagen', ''],
        ]);

        $r = $this->convertidor()->convertir($archivo, $this->salida);
        $md = file_get_contents($this->salida.'/contenido/seccion/10-pagina.md');

        $this->assertSame(1, $r['imagenes']);
        $this->assertFileExists($this->salida.'/imagenes/captura-001.png');
        // El texto que la presenta sirve de descripción.
        $this->assertStringContainsString('![La ventana de alta se ve así:](imagenes/captura-001.png)', $md);
    }

    public function test_una_tabla_sale_como_tabla_de_markdown(): void
    {
        $archivo = $this->docx([
            ['Ttulo1', 'Sección'],
            ['Ttulo2', 'Página'],
            ['Normal', 'Resumen.'],
            ['Tabla', 'Sede|Extensiones;;GaDi|17000'],
        ]);

        $this->convertidor()->convertir($archivo, $this->salida);
        $md = file_get_contents($this->salida.'/contenido/seccion/10-pagina.md');

        $this->assertStringContainsString('| Sede | Extensiones |', $md);
        $this->assertStringContainsString('|---|---|', $md);
        $this->assertStringContainsString('| GaDi | 17000 |', $md);
    }

    public function test_el_comando_se_niega_si_el_documento_tiene_errores(): void
    {
        $archivo = $this->docx([['Ttulo1', 'Sección'], ['Ttulo1', '']], 'con-errores');

        $this->artisan('contenido:convertir-word', [
            'archivo' => $archivo,
            'carpeta' => $this->salida,
        ])->assertFailed();

        $this->assertFileDoesNotExist($this->salida.'/guia.txt');
    }

    public function test_el_comando_convierte_cuando_el_documento_pasa(): void
    {
        $archivo = $this->docx([
            ['Ttulo', 'Buena'],
            ['Ttulo1', 'Sección'],
            ['Ttulo2', 'Página'],
            ['Normal', 'Texto.'],
        ], 'buena');

        $this->artisan('contenido:convertir-word', [
            'archivo' => $archivo,
            'carpeta' => $this->salida,
        ])->assertSuccessful();

        $this->assertFileExists($this->salida.'/guia.txt');
    }
}
