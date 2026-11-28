<?php

namespace Tests\Unit;

use App\Services\Markdown\MarkdownRenderer;
use PHPUnit\Framework\TestCase;

/**
 * El motor que convierte el Markdown de cada página en el HTML del documento.
 * Es el mismo para la vista previa y para el archivo que recibe el cliente.
 */
class MarkdownRendererTest extends TestCase
{
    private MarkdownRenderer $motor;

    protected function setUp(): void
    {
        parent::setUp();
        $this->motor = new MarkdownRenderer;
    }

    public function test_una_captura_y_los_pasos_que_le_siguen_forman_una_tarjeta(): void
    {
        $html = $this->motor->render(<<<'MD'
        ![Agregar usuarios](imagenes/alta-1.png)
        1. Abrir **Usuarios**.
        2. Dar clic en Agregar.
        MD)->html;

        $this->assertStringContainsString('<figure class="pantalla">', $html);
        $this->assertStringContainsString('pantalla-imagen', $html);
        $this->assertStringContainsString('pantalla-pasos', $html);
        $this->assertStringContainsString('<strong>Usuarios</strong>', $html);
    }

    public function test_un_titulo_cierra_la_tarjeta_de_la_captura(): void
    {
        $resultado = $this->motor->render(<<<'MD'
        ![Captura](imagenes/a.png)
        1. Un paso.

        ## Verificar
        - Esto queda fuera de la tarjeta.
        MD);

        // El título y su lista no deben quedar dentro del figure.
        $this->assertStringContainsString('</figure>', $resultado->html);
        $cuerpoTarjeta = substr($resultado->html, 0, strpos($resultado->html, '</figure>'));
        $this->assertStringNotContainsString('Verificar', $cuerpoTarjeta);
    }

    public function test_una_nota_no_se_mete_en_la_tarjeta_de_la_captura(): void
    {
        $resultado = $this->motor->render(<<<'MD'
        ![Captura](imagenes/a.png)
        1. Un paso.

        > **Importante:** revisar antes.
        MD);

        $cuerpoTarjeta = substr($resultado->html, 0, strpos($resultado->html, '</figure>'));
        $this->assertStringNotContainsString('Importante', $cuerpoTarjeta);
    }

    public function test_las_notas_se_distinguen_por_tipo(): void
    {
        $html = $this->motor->render(<<<'MD'
        > **Importante:** cuidado.

        > **Pendiente:** falta la captura.

        > **Nota:** dato extra.
        MD)->html;

        $this->assertStringContainsString('nota nota-advertencia', $html);
        $this->assertStringContainsString('nota nota-pendiente', $html);
        $this->assertStringContainsString('nota nota-info', $html);
    }

    public function test_los_enlaces_internos_navegan_dentro_del_documento(): void
    {
        $resultado = $this->motor->render('Ver [Asignar teléfono](#zoom/asignar-telefono).');

        $this->assertStringContainsString('href="#/zoom/asignar-telefono"', $resultado->html);
        $this->assertSame(['zoom/asignar-telefono'], $resultado->enlaces);
    }

    public function test_los_enlaces_externos_abren_en_otra_pestana(): void
    {
        $html = $this->motor->render('Ir a [Zoom](https://zoom.us).')->html;

        $this->assertStringContainsString('target="_blank"', $html);
        $this->assertStringContainsString('rel="noopener"', $html);
    }

    public function test_las_tablas_se_pueden_deslizar(): void
    {
        $html = $this->motor->render(<<<'MD'
        | Sede | Extensiones |
        |---|---|
        | GaDi | 17000 |
        MD)->html;

        $this->assertStringContainsString('<div class="tabla">', $html);
        $this->assertStringContainsString('<th>Sede</th>', $html);
    }

    public function test_una_lista_que_empieza_en_otro_numero_conserva_su_numeracion(): void
    {
        $html = $this->motor->render("4. Cuarto paso.\n5. Quinto paso.")->html;

        $this->assertStringContainsString('start="4"', $html);
        $this->assertStringContainsString('--inicio: 3', $html);
    }

    public function test_reporta_las_imagenes_que_usa_la_pagina(): void
    {
        $resultado = $this->motor->render(<<<'MD'
        ![Una](imagenes/una.png)

        Texto con icono ![Altavoz](imagenes/iconos/altavoz.png) en la línea.
        MD);

        $this->assertSame(
            ['imagenes/una.png', 'imagenes/iconos/altavoz.png'],
            $resultado->imagenes
        );
    }

    public function test_avisa_cuando_falta_una_imagen(): void
    {
        $motor = $this->motor->conImagenes(fn (string $ruta) => $ruta === 'falta.png' ? '' : '/media/'.$ruta);

        $resultado = $motor->render("![Hay](hay.png)\n\n![No hay](falta.png)");

        $this->assertStringContainsString('src="/media/hay.png"', $resultado->html);
        $this->assertTrue($resultado->tieneAvisos());
        $this->assertStringContainsString('falta.png', $resultado->avisos[0]);
    }

    public function test_el_html_del_usuario_se_escapa(): void
    {
        $html = $this->motor->render('Texto <script>alert(1)</script> peligroso.')->html;

        $this->assertStringNotContainsString('<script>', $html);
    }

    public function test_una_pagina_vacia_no_produce_html(): void
    {
        $this->assertSame('', $this->motor->render(null)->html);
        $this->assertSame('', $this->motor->render('   ')->html);
    }

    public function test_un_icono_dentro_de_un_parrafo_no_crea_una_tarjeta(): void
    {
        $html = $this->motor->render('Presione ![Altavoz](a.png) para contestar.')->html;

        $this->assertStringNotContainsString('<figure', $html);
    }
}
