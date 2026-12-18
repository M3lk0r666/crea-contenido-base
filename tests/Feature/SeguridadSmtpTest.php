<?php

namespace Tests\Feature;

use App\Livewire\Settings\Form as ConfiguracionForm;
use App\Livewire\Users\Form as UsuariosForm;
use App\Models\User;
use App\Services\Ajustes\AjustesDelSistema;
use App\Services\Correo\ConfiguradorDeCorreo;
use App\Services\Correo\DiagnosticoDeCorreo;
use App\Services\Correo\SeguridadDelTransporte;
use App\Services\Correo\Transporte\FabricaDeTransporteSmtp;
use App\Services\Correo\Transporte\TransporteSmtpCifrado;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Symfony\Component\Mailer\Exception\TransportException;
use Tests\TestCase;

/**
 * Fase 6.7.3.1: seguridad del transporte SMTP (T-54) y diagnóstico sin
 * credenciales (T-55).
 *
 * Estas pruebas no abren conexiones (salvo el puerto 1 cerrado de la propia
 * máquina). El intercambio SMTP real contra un servidor controlado con TLS
 * está en SeguridadSmtpLocalTest, que solo corre en el entorno aislado.
 */
class SeguridadSmtpTest extends TestCase
{
    use RefreshDatabase;

    private const USUARIO = 'usuario-ficticio-6731@prueba.test';

    private const CLAVE = 'ClaveFicticia-6731-NoReal';

    /** AUTH PLAIN de las credenciales ficticias: lo que un servidor podría repetir. */
    private function base64(): string
    {
        return base64_encode("\0".self::USUARIO."\0".self::CLAVE);
    }

    /** El mensaje que arma Symfony cuando el servidor repite la credencial. */
    private function mensajeConCredenciales(): string
    {
        return 'Failed to authenticate on SMTP server with username "'.self::USUARIO.'" using the following authenticators: "PLAIN". '
            .'Authenticator "PLAIN" returned "Expected response code "235" but got code "554", with message "554 5.7.1 Rechazado: '.$this->base64().'".". '
            .'smtp://'.rawurlencode(self::USUARIO).':'.self::CLAVE.'@smtp.prueba.test:587';
    }

    private function admin(): User
    {
        $this->seed(RolesSeeder::class);

        return User::factory()->create()->assignRole('admin');
    }

    private function portal(array $extra = []): void
    {
        app(AjustesDelSistema::class)->guardar(array_merge([
            'correo_activo' => '1',
            'correo_servidor' => 'smtp.prueba.test',
            'correo_puerto' => '587',
            'correo_cifrado' => 'tls',
            'correo_usuario' => self::USUARIO,
            'correo_clave' => self::CLAVE,
        ], $extra));
    }

    private function sinCredenciales(string $texto): void
    {
        $this->assertStringNotContainsString(self::USUARIO, $texto);
        $this->assertStringNotContainsString(self::CLAVE, $texto);
        $this->assertStringNotContainsString($this->base64(), $texto);
        $this->assertStringNotContainsString(rawurlencode(self::USUARIO), $texto);
        $this->assertStringNotContainsString(substr($this->base64(), 0, 24), $texto);
    }

    // ---- T-54: reglas del transporte ------------------------------------

    public function test_el_portal_exige_tls_y_anula_la_url_del_env(): void
    {
        config(['mail.mailers.smtp.url' => 'smtp://otro:otra@relay.prueba.test:25?verify_peer=0&require_tls=0&auto_tls=0']);
        $this->portal();

        app(ConfiguradorDeCorreo::class)->aplicar();

        $smtp = config('mail.mailers.smtp');
        $this->assertTrue($smtp['require_tls']);
        $this->assertNull($smtp['url']);
        $this->assertArrayNotHasKey('verify_peer', $smtp);
        $this->assertArrayNotHasKey('auto_tls', $smtp);
        $this->assertSame('smtp.prueba.test', $smtp['host']);
        $this->assertSame('smtp', $smtp['scheme']);
        $this->assertSame('starttls-obligatorio', SeguridadDelTransporte::modalidad($smtp));
    }

    public function test_tls_implicito_sigue_siendo_smtps(): void
    {
        $this->portal(['correo_cifrado' => 'ssl', 'correo_puerto' => '465']);

        app(ConfiguradorDeCorreo::class)->aplicar();

        $this->assertSame('smtps', config('mail.mailers.smtp.scheme'));
        $this->assertSame('tls-implicito', SeguridadDelTransporte::modalidad(config('mail.mailers.smtp')));
    }

    public function test_el_env_con_usuario_exige_tls_y_nunca_desactiva_el_certificado(): void
    {
        config(['mail.origen_smtp' => null, 'mail.mailers.smtp' => [
            'transport' => 'smtp', 'url' => 'smtp://u%40x.test:p@127.0.0.1:2525?verify_peer=false', 'host' => 'ignorado', 'port' => 1,
        ]]);

        app(SeguridadDelTransporte::class)->proteger();

        $smtp = config('mail.mailers.smtp');
        $this->assertTrue($smtp['require_tls']);
        $this->assertArrayNotHasKey('verify_peer', $smtp);
        $this->assertSame('127.0.0.1', $smtp['host']);
        $this->assertSame('u@x.test', $smtp['username']);
        $this->assertNull($smtp['url']);
    }

    public function test_un_rele_sin_usuario_conserva_su_comportamiento(): void
    {
        config(['mail.origen_smtp' => null, 'mail.mailers.smtp' => ['transport' => 'smtp', 'host' => '127.0.0.1', 'port' => 25, 'username' => null]]);

        app(SeguridadDelTransporte::class)->proteger();

        $this->assertFalse(config('mail.mailers.smtp.require_tls'));
    }

    public function test_la_excepcion_de_desarrollo_no_vale_en_produccion_ni_para_el_portal(): void
    {
        config(['mail.origen_smtp' => null, 'mail.smtp_permitir_sin_cifrado' => true,
            'mail.mailers.smtp' => ['transport' => 'smtp', 'host' => '127.0.0.1', 'port' => 2526, 'username' => 'captura']]);

        app(SeguridadDelTransporte::class)->proteger();
        $this->assertFalse(config('mail.mailers.smtp.require_tls'), 'En local, a propósito, se admite un servidor de captura.');

        $this->app['env'] = 'production';
        app(SeguridadDelTransporte::class)->proteger();
        $this->assertTrue(config('mail.mailers.smtp.require_tls'), 'En producción nunca hay credenciales sin cifrar.');

        $this->app['env'] = 'testing';
        $this->portal();
        app(ConfiguradorDeCorreo::class)->aplicar();
        $this->assertTrue(config('mail.mailers.smtp.require_tls'), 'El portal siempre exige cifrado.');
    }

    public function test_los_transportes_simulados_no_se_tocan(): void
    {
        $antes = [config('mail.mailers.array'), config('mail.mailers.log')];

        app(SeguridadDelTransporte::class)->proteger();

        $this->assertSame($antes, [config('mail.mailers.array'), config('mail.mailers.log')]);
        $this->assertSame('array', config('mail.default'));
    }

    public function test_los_mailers_smtp_de_un_failover_tambien_quedan_protegidos(): void
    {
        config(['mail.origen_smtp' => null, 'mail.mailers.respaldo' => ['transport' => 'smtp', 'host' => 'h', 'port' => 587, 'username' => 'u', 'verify_peer' => false]]);

        app(SeguridadDelTransporte::class)->proteger();

        $this->assertTrue(config('mail.mailers.respaldo.require_tls'));
        $this->assertArrayNotHasKey('verify_peer', config('mail.mailers.respaldo'));
    }

    public function test_el_enganche_del_gestor_aplica_las_reglas_tambien_sin_portal(): void
    {
        config(['mail.origen_smtp' => null, 'mail.mailers.smtp.username' => 'del-env', 'mail.mailers.smtp.require_tls' => false]);
        $this->app->forgetInstance('mail.manager');

        app('mail.manager');

        $this->assertTrue(config('mail.mailers.smtp.require_tls'));
    }

    // ---- T-55: diagnóstico sin credenciales ------------------------------

    public function test_cada_fallo_se_clasifica_sin_copiar_el_mensaje(): void
    {
        $casos = [
            'TLS required but neither TLS or STARTTLS are in use.' => 'starttls-no-disponible',
            'Unable to connect with STARTTLS.' => 'negociacion-tls',
            'Unable to connect with STARTTLS: stream_socket_enable_crypto(): SSL operation failed with code 1. OpenSSL Error messages: error:0A000086:SSL routines::certificate verify failed' => 'certificado',
            'Unable to connect with STARTTLS: stream_socket_enable_crypto(): Peer certificate subjectAltName did not match expected name `smtp.prueba.test\'' => 'certificado-nombre',
            'Connection could not be established with host "no-existe.invalid:587": stream_socket_client(): php_network_getaddresses: getaddrinfo for no-existe.invalid failed: Name or service not known' => 'dns',
            'Connection could not be established with host "127.0.0.1:1": stream_socket_client(): Unable to connect to 127.0.0.1:1 (Connection refused)' => 'servidor-no-disponible',
            'Connection to "127.0.0.1:2525" timed out.' => 'tiempo-agotado',
            // Windows (XAMPP), en inglés y en español.
            'Connection could not be established with host "127.0.0.1:1": stream_socket_client(): Unable to connect to 127.0.0.1:1 (No connection could be made because the target machine actively refused it)' => 'servidor-no-disponible',
            'Connection could not be established with host "127.0.0.1:1": stream_socket_client(): Unable to connect to 127.0.0.1:1 (No se puede establecer una conexión ya que el equipo de destino denegó expresamente dicha conexión.)' => 'servidor-no-disponible',
            'Connection could not be established with host "10.0.0.1:587": stream_socket_client(): Unable to connect to 10.0.0.1:587 (A connection attempt failed because the connected party did not properly respond after a period of time)' => 'tiempo-agotado',
            'Connection could not be established with host "10.0.0.1:587": stream_socket_client(): Unable to connect to 10.0.0.1:587 (Se produjo un error durante el intento de conexión ya que la parte conectada no respondió adecuadamente tras un periodo de tiempo)' => 'tiempo-agotado',
            'Connection could not be established with host "x.invalid:587": stream_socket_client(): php_network_getaddresses: getaddrinfo for x.invalid failed: No such host is known.' => 'dns',
            'Connection could not be established with host "x"' => 'conexion',
            'Expected response code "250" but got code "554", with message "554 5.7.1 Relay denied".' => 'mensaje-rechazado',
            'Algo que nadie esperaba' => 'inesperado',
            $this->mensajeConCredenciales() => 'autenticacion',
        ];

        foreach ($casos as $mensaje => $categoria) {
            $d = DiagnosticoDeCorreo::desde(new TransportException($mensaje));
            $this->assertSame($categoria, $d['categoria'], $mensaje);
            $this->assertSame(['categoria', 'etiqueta', 'etapa', 'codigo', 'modalidad', 'recomendacion'], array_keys($d));
            $this->sinCredenciales(json_encode($d));
        }

        $this->assertSame('554', DiagnosticoDeCorreo::desde(new TransportException($this->mensajeConCredenciales()))['codigo']);
    }

    public function test_la_prueba_de_envio_no_expone_credenciales_en_pantalla_estado_ni_registro(): void
    {
        $this->portal();
        $admin = $this->admin();
        Log::spy();
        Notification::shouldReceive('send')->andThrow(new TransportException($this->mensajeConCredenciales(), 554));

        $componente = Livewire::actingAs($admin)->test(ConfiguracionForm::class)
            ->set('correoDePrueba', 'destino@prueba.test')
            ->call('probarCorreo')
            ->assertSet('resultadoPrueba.tipo', 'autenticacion')
            ->assertSet('resultadoPrueba.diagnostico.codigo', '554')
            ->assertSee('Detalle técnico')
            ->assertSee('Autenticación rechazada');

        $this->sinCredenciales(json_encode($componente->get('resultadoPrueba')));
        // En el HTML el usuario sí está, en su campo del formulario: se revisa el bloque del resultado.
        $html = $componente->html();
        $inicio = strpos($html, 'wire:loading.remove wire:target="probarCorreo"');
        $resultado = substr($html, $inicio, strpos($html, 'Enviando la prueba') - $inicio);
        $this->assertStringContainsString('Código SMTP', $resultado);
        $this->sinCredenciales($resultado);
        $this->assertStringNotContainsString(self::CLAVE, $html);
        $this->assertStringNotContainsString($this->base64(), $html);
        $this->assertStringNotContainsString('Failed to authenticate', $html);
        // Estado guardado de Livewire: el usuario solo está en su propio campo (correo_usuario).
        $estado = $componente->snapshot['data'];
        $this->assertSame(self::USUARIO, $estado['correo_usuario']);
        unset($estado['correo_usuario']);
        $this->sinCredenciales(json_encode($estado));
        $this->assertStringNotContainsString(self::CLAVE, json_encode($componente->snapshot));

        Log::shouldHaveReceived('warning')->withArgs(function (string $mensaje, array $contexto) {
            $this->sinCredenciales($mensaje.json_encode($contexto));

            return $contexto['flujo'] === 'prueba-de-envio' && $contexto['categoria'] === 'autenticacion';
        })->once();
        Log::shouldNotHaveReceived('error');
    }

    public function test_un_error_de_seguridad_se_dice_como_tal(): void
    {
        $this->portal();
        Notification::shouldReceive('send')->andThrow(new TransportException('TLS required but neither TLS or STARTTLS are in use.'));

        Livewire::actingAs($this->admin())->test(ConfiguracionForm::class)
            ->set('correoDePrueba', 'destino@prueba.test')
            ->call('probarCorreo')
            ->assertSet('resultadoPrueba.tipo', 'seguridad')
            ->assertSee('Envío cancelado por seguridad')
            ->assertSee('No se envió la contraseña')
            ->assertDontSee('recibid');
    }

    public function test_la_invitacion_fallida_no_pone_el_usuario_smtp_en_el_aviso(): void
    {
        $admin = $this->admin();
        Log::spy();
        Notification::shouldReceive('send')->andThrow(new TransportException($this->mensajeConCredenciales(), 554));

        $componente = Livewire::actingAs($admin)->test(UsuariosForm::class)
            ->call('crear')
            ->set('name', 'Persona Invitada')
            ->set('email', 'invitada@prueba.test')
            ->set('rol', 'creador')
            ->set('invitar', true)
            ->call('guardar');

        $this->assertDatabaseHas('users', ['email' => 'invitada@prueba.test']);
        $avisos = json_encode($componente->effects['dispatches'] ?? [], JSON_UNESCAPED_UNICODE);
        $this->assertStringContainsString('la invitación no salió', $avisos);
        $this->assertStringContainsString('554', $avisos);
        $this->sinCredenciales($avisos);
        Log::shouldHaveReceived('warning')->withArgs(fn ($m, $c) => $c['flujo'] === 'invitacion')->once();
    }

    public function test_un_fallo_de_correo_no_atrapado_se_registra_estructurado(): void
    {
        Log::spy();

        report(new TransportException($this->mensajeConCredenciales(), 554));

        Log::shouldHaveReceived('warning')->withArgs(function ($mensaje, $contexto) {
            $this->sinCredenciales($mensaje.json_encode($contexto));

            return $contexto['flujo'] === 'excepcion-no-controlada' && $contexto['categoria'] === 'autenticacion';
        })->once();
        Log::shouldNotHaveReceived('error');
    }

    public function test_un_puerto_cerrado_real_se_clasifica_como_servidor_no_disponible(): void
    {
        $this->portal(['correo_servidor' => '127.0.0.1', 'correo_puerto' => '1']);

        $componente = Livewire::actingAs($this->admin())->test(ConfiguracionForm::class)
            ->set('correoDePrueba', 'destino@prueba.test')
            ->call('probarCorreo')
            ->assertSet('resultadoPrueba.tipo', 'conexion')
            ->assertSet('resultadoPrueba.diagnostico.categoria', 'servidor-no-disponible');

        $this->sinCredenciales(json_encode($componente->get('resultadoPrueba')));
    }

    // ---- T-57 (6.7.3.1a): ningún dato sin TLS cuando es obligatorio --------

    public function test_todo_mailer_smtp_se_crea_con_el_transporte_protegido(): void
    {
        $this->portal();
        app(ConfiguradorDeCorreo::class)->aplicar();

        $transporte = Mail::mailer('smtp')->getSymfonyTransport();

        $this->assertInstanceOf(TransporteSmtpCifrado::class, $transporte);
        $this->assertTrue($transporte->exigeCifrado());
    }

    public function test_la_fabrica_respeta_cada_modalidad(): void
    {
        $fabrica = app(FabricaDeTransporteSmtp::class);

        $this->assertTrue($fabrica->crear(['host' => 'h', 'port' => 587, 'scheme' => 'smtp', 'require_tls' => true])->exigeCifrado());
        $this->assertTrue($fabrica->crear(['host' => 'h', 'port' => 465, 'scheme' => 'smtps'])->exigeCifrado());
        $this->assertFalse($fabrica->crear(['host' => 'h', 'port' => 25, 'scheme' => 'smtp', 'require_tls' => false])->exigeCifrado(), 'Relé sin usuario: como antes.');

        $t = $fabrica->crear(['host' => 'h', 'port' => 587, 'scheme' => 'smtp', 'require_tls' => true, 'username' => 'u', 'password' => 'p',
            'timeout' => 7, 'local_domain' => 'portal.prueba.test']);
        $this->assertSame('u', $t->getUsername());
        $this->assertSame(7.0, $t->getStream()->getTimeout());
        $this->assertSame('portal.prueba.test', $t->getLocalDomain());
        $this->assertTrue($t->isTlsRequired());
        $this->assertTrue($t->isAutoTls());
    }

    public function test_sin_tls_no_sale_ningun_comando_con_datos(): void
    {
        $t = app(FabricaDeTransporteSmtp::class)->crear(['host' => '127.0.0.1', 'port' => 1, 'scheme' => 'smtp', 'require_tls' => true]);

        // Sin conexión cifrada (aquí, sin conexión): se corta antes de escribir nada.
        foreach (["MAIL FROM:<a@b.test>\r\n", "RCPT TO:<c@d.test>\r\n", "DATA\r\n", "AUTH PLAIN AGFAYg==\r\n", "dXN1YXJpbw==\r\n"] as $comando) {
            try {
                $t->executeCommand($comando, [250]);
                $this->fail('Debió cortar: '.trim($comando));
            } catch (TransportException $e) {
                $this->assertSame(TransporteSmtpCifrado::MARCA, $e->getMessage());
            }
        }

        $this->assertFalse($t->cifradoEstablecido());
    }

    public function test_el_diagnostico_reconoce_el_cifrado_no_establecido_y_el_saludo_rechazado(): void
    {
        $this->assertSame('cifrado-no-establecido', DiagnosticoDeCorreo::desde(new TransportException(TransporteSmtpCifrado::MARCA))['categoria']);

        $helo = new TransportException('Expected response code "250" but got code "502", with message "502 5.5.2 HELO no disponible".', 502);
        $helo->appendDebug("[2026-12-08T21:40:00.000000+00:00] > EHLO [127.0.0.1]\n[2026-12-08T21:40:00.000000+00:00] < 502 no\n[2026-12-08T21:40:00.000000+00:00] > HELO [127.0.0.1]\n");
        $d = DiagnosticoDeCorreo::desde($helo);
        $this->assertSame('saludo-rechazado', $d['categoria']);
        $this->assertSame('502', $d['codigo']);
    }

    public function test_la_pantalla_dice_que_no_se_pudo_establecer_el_cifrado(): void
    {
        $this->portal();
        Notification::shouldReceive('send')->andThrow(new TransportException(TransporteSmtpCifrado::MARCA));

        Livewire::actingAs($this->admin())->test(ConfiguracionForm::class)
            ->set('correoDePrueba', 'destino@prueba.test')
            ->call('probarCorreo')
            ->assertSet('resultadoPrueba.tipo', 'seguridad')
            ->assertSet('resultadoPrueba.diagnostico.categoria', 'cifrado-no-establecido')
            ->assertSee('Envío cancelado por seguridad')
            ->assertSee('El servidor SMTP no permite establecer la conexión cifrada requerida. El envío se canceló por seguridad')
            ->assertDontSee(TransporteSmtpCifrado::MARCA);
    }

    public function test_en_failover_y_roundrobin_todos_los_smtp_exigen_tls_si_uno_lo_exige(): void
    {
        config(['mail.origen_smtp' => null,
            'mail.mailers.seguro' => ['transport' => 'smtp', 'host' => 'h', 'port' => 587, 'username' => 'u'],
            'mail.mailers.rele' => ['transport' => 'smtp', 'host' => 'r', 'port' => 25, 'username' => null],
            'mail.mailers.combinado' => ['transport' => 'failover', 'mailers' => ['seguro', 'rele', 'log']],
            'mail.mailers.turnos' => ['transport' => 'roundrobin', 'mailers' => ['rele', 'seguro']],
            'mail.mailers.solo_reles' => ['transport' => 'failover', 'mailers' => ['otro_rele']],
            'mail.mailers.otro_rele' => ['transport' => 'smtp', 'host' => 'r2', 'port' => 25],
        ]);

        app(SeguridadDelTransporte::class)->proteger();

        $this->assertTrue(config('mail.mailers.seguro.require_tls'));
        $this->assertTrue(config('mail.mailers.rele.require_tls'), 'El relé del grupo no puede ser una salida sin cifrar.');
        $this->assertFalse(config('mail.mailers.otro_rele.require_tls'), 'Un relé fuera de un grupo con TLS conserva su comportamiento.');
        $this->assertSame('log', config('mail.mailers.log.transport'));
    }

    public function test_los_textos_no_presentan_starttls_como_opcional(): void
    {
        $vista = file_get_contents(resource_path('views/livewire/settings/form.blade.php'));

        $this->assertStringContainsString('STARTTLS obligatorio', $vista);
        $this->assertStringContainsString('TLS implícito', $vista);
        $this->assertStringContainsString('Sin cifrado no se puede elegir aquí', $vista);
        $this->assertStringNotContainsString('cifra si el servidor lo ofrece', $vista);
        $this->assertStringNotContainsString('SSL/TLS (465)', $vista);
        $this->assertStringNotContainsString("\$resultadoPrueba['detalle']", $vista);
    }
}
