<?php

namespace Tests\Feature;

use App\Livewire\Settings\Form as ConfiguracionForm;
use App\Models\User;
use App\Services\Ajustes\AjustesDelSistema;
use App\Services\Correo\DiagnosticoDeCorreo;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Fase 6.7.3.1 · Matriz SMTP contra un servidor controlado (solo entorno aislado).
 *
 * Necesita el servidor de pruebas de 127.0.0.1:2601-2612 con su CA de pruebas
 * confiable solo para ese PHP (openssl.cafile), y SMTP_PRUEBAS_LOCAL=1. Sin
 * eso se omite: nunca sale a un servidor real ni usa credenciales reales.
 * El servidor escribe cada línea recibida, marcada antes/después de TLS, en
 * el archivo que diga SMTP_TRANSCRIPT; AUTH llega enmascarado.
 */
class SeguridadSmtpLocalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        if (! env('SMTP_PRUEBAS_LOCAL')) {
            $this->markTestSkipped('Solo en el entorno aislado con el servidor SMTP controlado (SMTP_PRUEBAS_LOCAL=1).');
        }
    }

    /** caso => [puerto, cifrado, servidor, tipo esperado, categoría esperada, ¿AUTH?, ¿DATA?] */
    public static function matriz(): array
    {
        return [
            '1 STARTTLS disponible y certificado válido' => [2602, 'tls', '127.0.0.1', 'aceptado', null, true, true],
            '2 sin STARTTLS: cancela antes de AUTH' => [2601, 'tls', '127.0.0.1', 'seguridad', 'starttls-no-disponible', false, false],
            '3 STARTTLS anunciado pero falla' => [2603, 'tls', '127.0.0.1', 'seguridad', 'negociacion-tls', false, false],
            '4 certificado no confiable' => [2604, 'tls', '127.0.0.1', 'seguridad', 'certificado', false, false],
            '5 certificado caducado' => [2605, 'tls', '127.0.0.1', 'seguridad', 'certificado', false, false],
            '6 certificado de otro nombre' => [2606, 'tls', '127.0.0.1', 'seguridad', 'certificado-nombre', false, false],
            '7 TLS implícito válido' => [2607, 'ssl', '127.0.0.1', 'aceptado', null, true, true],
            '8 TLS implícito no confiable' => [2608, 'ssl', '127.0.0.1', 'seguridad', 'certificado', false, false],
            '9 autenticación rechazada tras TLS' => [2609, 'tls', '127.0.0.1', 'autenticacion', 'autenticacion', true, false],
            '10 servidor inaccesible' => [2699, 'tls', '127.0.0.1', 'conexion', 'servidor-no-disponible', false, false],
            '10b nombre que no existe' => [2602, 'tls', 'no-existe.invalid', 'conexion', 'dns', false, false],
            '15 respuesta que repite la credencial' => [2610, 'tls', '127.0.0.1', 'autenticacion', 'autenticacion', true, false],
            'T-57 EHLO rechazado y HELO aceptado' => [2611, 'tls', '127.0.0.1', 'seguridad', 'cifrado-no-establecido', false, false],
            'T-57 EHLO y HELO rechazados' => [2613, 'tls', '127.0.0.1', 'conexion', 'saludo-rechazado', false, false],
        ];
    }

    #[DataProvider('matriz')]
    public function test_matriz(int $puerto, string $cifrado, string $servidor, string $tipo, ?string $categoria, bool $auth, bool $data): void
    {
        $transcript = env('SMTP_TRANSCRIPT', '/tmp/smtp6731.jsonl');
        file_put_contents($transcript, '');

        $this->seed(RolesSeeder::class);
        app(AjustesDelSistema::class)->guardar([
            'correo_activo' => '1', 'correo_servidor' => $servidor, 'correo_puerto' => (string) $puerto, 'correo_cifrado' => $cifrado,
            'correo_usuario' => 'usuario-ficticio-6731@prueba.test', 'correo_clave' => 'ClaveFicticia-6731-NoReal', 'correo_remitente' => 'portal@prueba.test',
        ]);

        $c = Livewire::actingAs(User::factory()->create()->assignRole('admin'))->test(ConfiguracionForm::class)
            ->set('correoDePrueba', 'destino@prueba.test')
            ->call('probarCorreo')
            ->assertSet('resultadoPrueba.tipo', $tipo);

        if ($categoria) {
            $c->assertSet('resultadoPrueba.diagnostico.categoria', $categoria);
        }

        $lineas = array_map(fn ($l) => json_decode($l, true), array_filter(explode("\n", file_get_contents($transcript))));
        $cliente = array_values(array_filter($lineas, fn ($l) => $l['dir'] === 'C'));

        $authLineas = array_filter($cliente, fn ($l) => str_starts_with($l['linea'], 'AUTH') || str_starts_with($l['linea'], '<usuario') || str_starts_with($l['linea'], '<clave'));
        $dataLineas = array_filter($cliente, fn ($l) => in_array(strtok($l['linea'], ' :'), ['MAIL', 'RCPT', 'DATA'], true) || str_starts_with($l['linea'], '<contenido'));

        $this->assertSame($auth, $authLineas !== [], 'AUTH enviado');
        $this->assertSame($data, $dataLineas !== [], 'Contenido enviado');

        // La garantía central: nada de AUTH ni de contenido fuera de TLS.
        foreach ([...$authLineas, ...$dataLineas] as $l) {
            $this->assertTrue($l['tls'], 'Enviado sin cifrar: '.$l['linea']);
        }

        $this->assertStringNotContainsString('usuario-ficticio-6731', json_encode($c->get('resultadoPrueba')));
        $this->assertStringNotContainsString('ClaveFicticia', $c->html());
        Mail::purge('smtp');
    }

    // ---- 6.7.3.1a: el .env, MAIL_URL, failover, roundrobin y la reconexión -----

    /** Lo que el cliente mandó, separado en «con datos» (AUTH, MAIL, RCPT, DATA, contenido) y si fue cifrado. */
    private function transcript(): array
    {
        $lineas = array_map(fn ($l) => json_decode($l, true), array_filter(explode("\n", file_get_contents(env('SMTP_TRANSCRIPT', '/tmp/smtp6731.jsonl')))));

        return array_values(array_filter($lineas, fn ($l) => $l['dir'] === 'C'
            && ! preg_match('/^(EHLO|HELO|STARTTLS|RSET|NOOP|QUIT)\b/', $l['linea'])));
    }

    /** Puertos en los que el servidor recibió EHLO o HELO: prueba que hubo conexión real. */
    private function saludos(): array
    {
        $lineas = array_map(fn ($l) => json_decode($l, true), array_filter(explode("\n", file_get_contents(env('SMTP_TRANSCRIPT', '/tmp/smtp6731.jsonl')))));

        return array_values(array_unique(array_map(fn ($l) => $l['puerto'],
            array_filter($lineas, fn ($l) => $l['dir'] === 'C' && preg_match('/^(EHLO|HELO) /', $l['linea'])))));
    }

    private function vaciarTranscript(): void
    {
        file_put_contents(env('SMTP_TRANSCRIPT', '/tmp/smtp6731.jsonl'), '');
    }

    /** Como en producción: la configuración se fija antes de que exista el gestor de correo. */
    private function gestorNuevo(array $config): void
    {
        config($config);
        $this->app->forgetInstance('mail.manager');
        Mail::clearResolvedInstances();
    }

    private function enviar(string $mailer): ?string
    {
        try {
            Mail::mailer($mailer)->raw('Cuerpo de prueba 6.7.3.1a', fn ($m) => $m->to('destino@prueba.test')->from('portal@prueba.test'));

            return null;
        } catch (\Throwable $e) {
            return DiagnosticoDeCorreo::desde($e)['categoria'];
        }
    }

    private function sinDatosEnClaro(): void
    {
        foreach ($this->transcript() as $l) {
            $this->assertTrue($l['tls'], 'Enviado sin cifrar: '.$l['linea']);
        }
    }

    private const USUARIO = ['username' => 'usuario-ficticio-6731@prueba.test', 'password' => 'ClaveFicticia-6731-NoReal'];

    public function test_8_env_con_starttls_obligatorio_y_ehlo_rechazado(): void
    {
        $this->vaciarTranscript();
        $this->gestorNuevo(['mail.origen_smtp' => null, 'mail.mailers.smtp' => ['transport' => 'smtp', 'host' => '127.0.0.1', 'port' => 2611, 'scheme' => 'smtp', 'timeout' => 10] + self::USUARIO]);

        $this->assertSame('cifrado-no-establecido', $this->enviar('smtp'));
        $this->assertSame([2611], $this->saludos(), 'Hubo conexión y saludo.');
        $this->assertSame([], $this->transcript(), 'No debe salir AUTH, MAIL, RCPT, DATA ni contenido.');
    }

    public function test_9_mail_url_no_evade_la_proteccion(): void
    {
        $this->vaciarTranscript();
        $this->gestorNuevo(['mail.origen_smtp' => null, 'mail.mailers.smtp' => ['transport' => 'smtp', 'timeout' => 10,
            'url' => 'smtp://usuario-ficticio-6731%40prueba.test:ClaveFicticia-6731-NoReal@127.0.0.1:2611?require_tls=0&verify_peer=0&auto_tls=0']]);

        $this->assertSame('cifrado-no-establecido', $this->enviar('smtp'));
        $this->assertSame([2611], $this->saludos());
        $this->assertSame([], $this->transcript());
    }

    public function test_10_failover_no_degrada_a_un_rele_sin_cifrar(): void
    {
        $this->vaciarTranscript();
        $this->gestorNuevo(['mail.origen_smtp' => null,
            'mail.mailers.seguro' => ['transport' => 'smtp', 'host' => '127.0.0.1', 'port' => 2611, 'scheme' => 'smtp', 'timeout' => 10] + self::USUARIO,
            'mail.mailers.rele' => ['transport' => 'smtp', 'host' => '127.0.0.1', 'port' => 2612, 'scheme' => 'smtp', 'timeout' => 10],
            'mail.mailers.combinado' => ['transport' => 'failover', 'mailers' => ['seguro', 'rele']],
        ]);

        $this->assertNotNull($this->enviar('combinado'), 'Ninguno de los dos puede entregar sin TLS.');
        $this->assertEqualsCanonicalizing([2611, 2612], $this->saludos(), 'El failover sí probó los dos.');
        $this->assertSame([], $this->transcript());
    }

    public function test_10b_roundrobin_no_degrada_a_un_rele_sin_cifrar(): void
    {
        $this->vaciarTranscript();
        $this->gestorNuevo(['mail.origen_smtp' => null,
            'mail.mailers.seguro' => ['transport' => 'smtp', 'host' => '127.0.0.1', 'port' => 2611, 'scheme' => 'smtp', 'timeout' => 10] + self::USUARIO,
            'mail.mailers.rele' => ['transport' => 'smtp', 'host' => '127.0.0.1', 'port' => 2612, 'scheme' => 'smtp', 'timeout' => 10],
            'mail.mailers.turnos' => ['transport' => 'roundrobin', 'mailers' => ['rele', 'seguro']],
        ]);

        for ($i = 0; $i < 3; $i++) {
            $this->assertNotNull($this->enviar('turnos'));
        }
        $this->assertEqualsCanonicalizing([2611, 2612], $this->saludos());
        $this->assertSame([], $this->transcript());
    }

    public function test_11_transporte_local_sin_cifrado_autorizado_conserva_su_comportamiento(): void
    {
        // Relé sin usuario (regla previa): entrega sin cifrar, como antes.
        $this->vaciarTranscript();
        $this->gestorNuevo(['mail.origen_smtp' => null, 'mail.mailers.smtp' => ['transport' => 'smtp', 'host' => '127.0.0.1', 'port' => 2612, 'scheme' => 'smtp', 'timeout' => 10]]);
        $this->assertNull($this->enviar('smtp'));
        $this->assertNotSame([], $this->transcript());

        // Servidor de captura con usuario, fuera de producción y autorizado a propósito.
        $this->vaciarTranscript();
        $this->gestorNuevo(['mail.origen_smtp' => null, 'mail.smtp_permitir_sin_cifrado' => true,
            'mail.mailers.smtp' => ['transport' => 'smtp', 'host' => '127.0.0.1', 'port' => 2601, 'scheme' => 'smtp', 'timeout' => 10] + self::USUARIO]);
        $this->assertNull($this->enviar('smtp'));
    }

    public function test_12_transportes_simulados(): void
    {
        $this->vaciarTranscript();
        $this->gestorNuevo(['mail.default' => 'array']);
        $this->assertNull($this->enviar('array'));
        $this->assertNull($this->enviar('log'));
        $this->assertCount(1, Mail::mailer('array')->getSymfonyTransport()->messages());
        $this->assertSame([], $this->transcript());
    }

    public function test_reconexion_no_hereda_el_cifrado_de_la_conexion_anterior(): void
    {
        // Puerto 2614: conexiones impares con STARTTLS válido; pares rechazan EHLO.
        $sonda = stream_socket_client('tcp://127.0.0.1:2614', $n, $m, 5);
        fgets($sonda);
        fwrite($sonda, "EHLO sonda\r\n");
        $siguienteConTls = ! str_starts_with((string) fgets($sonda), '250');
        fwrite($sonda, "QUIT\r\n");
        fclose($sonda);
        if (! $siguienteConTls) {
            $sonda = stream_socket_client('tcp://127.0.0.1:2614', $n, $m, 5);
            fgets($sonda);
            fwrite($sonda, "QUIT\r\n");
            fclose($sonda);
        }

        $this->vaciarTranscript();
        $this->gestorNuevo(['mail.origen_smtp' => null, 'mail.mailers.smtp' => ['transport' => 'smtp', 'host' => '127.0.0.1', 'port' => 2614, 'scheme' => 'smtp', 'timeout' => 10] + self::USUARIO]);

        $this->assertNull($this->enviar('smtp'), 'Primera conexión: STARTTLS válido.');
        $primera = $this->transcript();
        $this->assertNotSame([], $primera);
        $this->sinDatosEnClaro();

        // El mismo transporte se desconecta y vuelve a conectar: ahora el servidor rechaza EHLO.
        Mail::mailer('smtp')->getSymfonyTransport()->stop();
        $this->vaciarTranscript();

        $this->assertSame('cifrado-no-establecido', $this->enviar('smtp'));
        $this->assertSame([2614], $this->saludos(), 'Hubo una conexión nueva.');
        $this->assertSame([], $this->transcript(), 'La segunda conexión no puede usar el TLS de la primera.');
    }
}
