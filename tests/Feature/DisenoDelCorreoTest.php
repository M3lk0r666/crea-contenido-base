<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\CorreoDePrueba;
use App\Notifications\InvitacionDeAcceso;
use App\Notifications\RestablecerContrasena;
use App\Services\Ajustes\AjustesDelSistema;
use App\Services\Correo\PaletaDelCorreo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * El aspecto de los correos que manda el sistema.
 *
 * Un correo no se puede corregir después de enviarlo, y nadie revisa cómo
 * se ve hasta que le llega uno feo a un cliente. Por eso esto afirma sobre
 * el HTML que de verdad se arma, no sobre que «se mandó algo».
 *
 * Lo que más cuida: que el color de marca llegue a todos lados y que el
 * texto sobre la banda se lea. El campo de color es libre, así que alguien
 * puede poner un amarillo y dejar el título en blanco sobre amarillo sin
 * enterarse hasta que sea tarde.
 */
class DisenoDelCorreoTest extends TestCase
{
    use RefreshDatabase;

    private function ajustes(): AjustesDelSistema
    {
        return app(AjustesDelSistema::class);
    }

    private function usuario(): User
    {
        return User::factory()->create(['name' => 'Alberto Ramírez']);
    }

    private function invitacion(): string
    {
        return (new InvitacionDeAcceso('un-token'))->toMail($this->usuario())->render();
    }

    // ───────────────────────── el marco ─────────────────────────

    public function test_la_banda_lleva_el_nombre_de_la_empresa(): void
    {
        $this->ajustes()->guardar(['empresa_nombre' => 'Netjer Networks']);

        $this->assertStringContainsString('Netjer Networks', $this->invitacion());
    }

    public function test_el_pie_pide_que_no_se_responda(): void
    {
        $this->assertStringContainsString('no respondas a este correo', $this->invitacion());
    }

    public function test_el_pie_lleva_el_correo_de_contacto_cuando_lo_hay(): void
    {
        $this->ajustes()->guardar(['empresa_correo' => 'ti@netjer.mx']);

        $this->assertStringContainsString('mailto:ti@netjer.mx', $this->invitacion());
    }

    /**
     * Sin esto, iOS reajusta el tamaño del texto y Outlook convierte en
     * enlaces los folios y las fechas que encuentra sueltos.
     */
    public function test_el_correo_apaga_los_retoques_de_los_clientes(): void
    {
        $html = $this->invitacion();

        $this->assertStringContainsString('x-apple-disable-message-reformatting', $html);
        $this->assertStringContainsString('format-detection', $html);
    }

    public function test_la_maquetacion_no_usa_nada_que_el_correo_no_entienda(): void
    {
        $html = $this->invitacion();

        foreach (['display:flex', 'display:grid', '<link'] as $prohibido) {
            $this->assertStringNotContainsString(
                $prohibido,
                $html,
                "«{$prohibido}» no funciona en los clientes de correo."
            );
        }
    }

    // ───────────────────────── el color ─────────────────────────

    public function test_el_color_de_marca_llega_al_correo(): void
    {
        $this->ajustes()->guardar(['empresa_color' => '#A31F36']);

        $this->assertStringContainsString('#A31F36', $this->invitacion());
    }

    public function test_un_color_claro_pone_tinta_oscura_sobre_la_banda(): void
    {
        $this->ajustes()->guardar(['empresa_color' => '#FFD400']);
        $paleta = app(PaletaDelCorreo::class);

        $this->assertSame(PaletaDelCorreo::TINTA, $paleta->textoSobreMarca());
        $this->assertStringContainsString(PaletaDelCorreo::TINTA, $this->invitacion());
    }

    public function test_un_color_oscuro_pone_texto_blanco(): void
    {
        $this->ajustes()->guardar(['empresa_color' => '#0B57D0']);

        $this->assertSame('#FFFFFF', app(PaletaDelCorreo::class)->textoSobreMarca());
    }

    public function test_un_color_invalido_cae_al_predeterminado(): void
    {
        $this->ajustes()->guardar(['empresa_color' => 'azulito']);

        $this->assertSame(PaletaDelCorreo::PREDETERMINADO, app(PaletaDelCorreo::class)->marca());
    }

    public function test_el_tinte_del_aviso_sale_del_color_de_marca(): void
    {
        $this->ajustes()->guardar(['empresa_color' => '#0B57D0']);
        $paleta = app(PaletaDelCorreo::class);

        // Casi blanco, pero no blanco: si fuera igual, el aviso no se vería.
        $this->assertNotSame('#FFFFFF', $paleta->tinte());
        $this->assertStringContainsString($paleta->tinte(), $this->invitacion());
    }

    // ──────────────────── cada correo y lo suyo ────────────────────

    public function test_la_invitacion_lleva_el_enlace_para_elegir_contrasena(): void
    {
        $html = $this->invitacion();

        $this->assertStringContainsString('un-token', $html);
        $this->assertStringContainsString('Elegir mi contraseña', $html);
    }

    /** Hay clientes que no dejan pulsar botones; la dirección va visible. */
    public function test_el_enlace_tambien_va_escrito_por_si_el_boton_no_sirve(): void
    {
        $this->assertStringContainsString('copia esta dirección', $this->invitacion());
    }

    public function test_el_restablecimiento_dice_que_hacer_si_no_fuiste_tu(): void
    {
        $html = (new RestablecerContrasena('otro-token'))->toMail($this->usuario())->render();

        $this->assertStringContainsString('otro-token', $html);
        $this->assertStringContainsString('Si no fuiste tú', $html);
    }

    public function test_el_correo_de_prueba_lleva_la_configuracion_usada(): void
    {
        config([
            'mail.mailers.smtp.host' => 'smtp.office365.com',
            'mail.mailers.smtp.port' => 587,
            'mail.from.address' => 'avisos@netjer.mx',
        ]);

        $html = (new CorreoDePrueba)->toMail($this->usuario())->render();

        $this->assertStringContainsString('smtp.office365.com:587', $html);
        $this->assertStringContainsString('avisos@netjer.mx', $html);
        $this->assertStringContainsString('Configuración usada', $html);
    }

    /** «smtp» y «smtps» son el esquema, no el cifrado; se traduce. */
    public function test_el_correo_de_prueba_dice_el_cifrado_en_castellano(): void
    {
        config(['mail.mailers.smtp.scheme' => 'smtps']);
        $this->assertStringContainsString('SSL', (new CorreoDePrueba)->toMail($this->usuario())->render());

        config(['mail.mailers.smtp.scheme' => 'smtp']);
        $this->assertStringContainsString('TLS', (new CorreoDePrueba)->toMail($this->usuario())->render());
    }

    /** Un correo solo en HTML pesa más en los filtros antispam. */
    public function test_los_tres_correos_traen_version_en_texto_plano(): void
    {
        $usuario = $this->usuario();

        $mensajes = [
            'invitación' => (new InvitacionDeAcceso('t'))->toMail($usuario),
            'restablecimiento' => (new RestablecerContrasena('t'))->toMail($usuario),
            'prueba' => (new CorreoDePrueba)->toMail($usuario),
        ];

        foreach ($mensajes as $cual => $mensaje) {
            $this->assertIsArray($mensaje->view, "El correo de {$cual} no declara sus vistas.");
            $this->assertArrayHasKey('text', $mensaje->view, "El correo de {$cual} no trae texto plano.");
            $this->assertTrue(
                view()->exists($mensaje->view['text']),
                "La vista de texto del correo de {$cual} no existe."
            );
        }
    }
}
