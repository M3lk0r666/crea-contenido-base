<?php

namespace Tests\Feature;

use App\Livewire\Settings\Form as ConfiguracionForm;
use App\Livewire\Users\Form as UsuariosForm;
use App\Models\User;
use App\Services\Ajustes\AjustesDelSistema;
use App\Services\Correo\ConfiguradorDeCorreo;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Fase 8.0.3 (bloque F, P-04) · Los envíos de correo de la administración y de
 * la recuperación ante fallos REALES del servidor SMTP, con el servidor
 * controlado (tests/Herramientas/smtp_controlado.py, GUIA §17).
 *
 * Solo corre con SMTP_PRUEBAS_LOCAL=1 y el servidor escuchando; si no, se omite
 * (como SeguridadSmtpLocalTest). Para cada escenario comprueba: sin error 500 ni
 * excepción, sin informar éxito si el envío falló, el estado de los datos
 * coherente (una sola cuenta, sin duplicados al reintentar), el diagnóstico
 * técnico registrado y ningún usuario, contraseña ni base64 de ellos en el
 * registro ni en la pantalla. Credenciales ficticias.
 */
class FallosDeCorreoAdministrativoTest extends TestCase
{
    use RefreshDatabase;

    private const USUARIO = 'usuario-ficticio-6731@prueba.test';

    private const CLAVE = 'ClaveFicticia-6731-NoReal';

    /** @var list<array{nivel: string, mensaje: string, contexto: array}> */
    private array $registro = [];

    protected function setUp(): void
    {
        parent::setUp();

        if (getenv('SMTP_PRUEBAS_LOCAL') !== '1') {
            $this->markTestSkipped('Necesita el servidor SMTP controlado (SMTP_PRUEBAS_LOCAL=1, GUIA §17).');
        }

        $this->seed(RolesSeeder::class);
        Event::listen(MessageLogged::class, function (MessageLogged $e) {
            $this->registro[] = ['nivel' => $e->level, 'mensaje' => $e->message, 'contexto' => $e->context];
        });
    }

    /**
     * puerto, cifrado del portal, ¿se acepta?, categoría esperada del diagnóstico.
     *
     * @return array<string, array{int, string, bool, ?string}>
     */
    public static function escenarios(): array
    {
        return [
            'aceptado (STARTTLS válido)' => [2701, 'tls', true, null],
            'servidor inaccesible' => [2699, 'tls', false, null],
            'autenticación rechazada' => [2705, 'tls', false, 'autenticacion'],
            'destinatario rechazado (550)' => [2703, 'tls', false, null],
            'mensaje rechazado (554)' => [2710, 'tls', false, null],
            'certificado no confiable' => [2708, 'tls', false, 'certificado'],
            'certificado caducado' => [2605, 'tls', false, 'certificado'],
            'certificado de otro nombre' => [2606, 'tls', false, 'certificado-nombre'],
            'STARTTLS no disponible' => [2709, 'tls', false, 'starttls-no-disponible'],
            'STARTTLS que falla' => [2603, 'tls', false, null],
            'TLS implícito no confiable' => [2608, 'ssl', false, 'certificado'],
            'corte durante DATA' => [2707, 'tls', false, null],
            'corte tras el punto final' => [2711, 'tls', false, null],
            'servidor que no responde (tiempo agotado)' => [2706, 'tls', false, 'tiempo-agotado'],
        ];
    }

    private function portalCon(int $puerto, string $cifrado): void
    {
        app(AjustesDelSistema::class)->guardar([
            'correo_activo' => '1',
            'correo_servidor' => '127.0.0.1',
            'correo_puerto' => (string) $puerto,
            'correo_cifrado' => $cifrado,
            'correo_usuario' => self::USUARIO,
            'correo_clave' => self::CLAVE,
            'correo_remitente' => 'portal@prueba.test',
            'correo_remitente_nombre' => 'Portal de pruebas',
        ]);
        app(ConfiguradorDeCorreo::class)->aplicar();
    }

    private function admin(): User
    {
        return User::factory()->create(['email' => 'admin-p04@ejemplo.test'])->assignRole('admin');
    }

    private function assertSinSecretos(string $texto, string $donde, bool $conUsuario = true): void
    {
        foreach ([...($conUsuario ? [self::USUARIO] : []), self::CLAVE, base64_encode(self::USUARIO), base64_encode(self::CLAVE),
            base64_encode("\0".self::USUARIO."\0".self::CLAVE)] as $secreto) {
            $this->assertStringNotContainsString($secreto, $texto, "{$donde} no repite credenciales");
        }
    }

    private function assertDiagnostico(string $flujo, bool $aceptado, ?string $categoria): void
    {
        $avisos = array_values(array_filter($this->registro, fn ($r) => $r['mensaje'] === 'Fallo del correo saliente'));
        $this->assertSinSecretos(json_encode($this->registro, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 'el registro');
        if ($aceptado) {
            $this->assertSame([], $avisos, 'sin fallos registrados');

            return;
        }
        $this->assertCount(1, $avisos, 'un diagnóstico técnico por envío fallido');
        $this->assertSame($flujo, $avisos[0]['contexto']['flujo']);
        if ($categoria !== null) {
            $this->assertSame($categoria, $avisos[0]['contexto']['categoria']);
        }
        $this->assertNotSame('error', self::tipo($avisos[0]['contexto']['categoria']), 'clasificado como fallo del correo');
    }

    private static function tipo(string $categoria): string
    {
        return in_array($categoria, ['otro', 'desconocido'], true) ? 'error' : $categoria;
    }

    #[DataProvider('escenarios')]
    public function test_invitacion(int $puerto, string $cifrado, bool $aceptado, ?string $categoria): void
    {
        $this->portalCon($puerto, $cifrado);
        $inicio = microtime(true);

        $c = Livewire::actingAs($this->admin())->test(UsuariosForm::class)->call('crear')
            ->set('name', 'Invitada P04')->set('email', 'invitada.p04@ejemplo.test')
            ->set('invitar', true)->set('rol', 'creador')
            ->call('guardar')->assertHasNoErrors()->assertStatus(200);

        $this->assertLessThan(ConfiguradorDeCorreo::TIEMPO_DE_ESPERA + 8, microtime(true) - $inicio, 'termina a tiempo');
        $this->assertSame(1, User::where('email', 'invitada.p04@ejemplo.test')->count(), 'la cuenta queda creada una sola vez');

        $avisos = collect($c->effects['dispatches'] ?? [])->where('name', 'wireui:notification')->pluck('params.0.options');
        $this->assertCount(1, $avisos);
        $titulo = (string) $avisos->first()['title'];
        $this->assertSame($aceptado ? 'Usuario creado' : 'Usuario creado, pero la invitación no salió', $titulo, 'no informa éxito si falló');
        $this->assertSinSecretos(json_encode($avisos->first(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 'el aviso');
        $this->assertDiagnostico('invitacion', $aceptado, $categoria);

        // Reintentar (guardar otra vez la cuenta) no crea otra ni vuelve a invitar.
        $u = User::where('email', 'invitada.p04@ejemplo.test')->first();
        $this->registro = [];
        Livewire::actingAs(User::where('email', 'admin-p04@ejemplo.test')->first())->test(UsuariosForm::class)
            ->call('editar', $u->id)->call('guardar')->assertHasNoErrors();
        $this->assertSame(1, User::where('email', 'invitada.p04@ejemplo.test')->count());
        $this->assertSame([], array_filter($this->registro, fn ($r) => $r['mensaje'] === 'Fallo del correo saliente'), 'editar no reenvía');
    }

    #[DataProvider('escenarios')]
    public function test_correo_de_prueba(int $puerto, string $cifrado, bool $aceptado, ?string $categoria): void
    {
        $this->portalCon($puerto, $cifrado);

        $c = Livewire::actingAs($this->admin())->test(ConfiguracionForm::class)
            ->set('correoDePrueba', 'destino.p04@ejemplo.test')
            ->call('probarCorreo')->assertHasNoErrors()->assertStatus(200);

        $resultado = $c->get('resultadoPrueba');
        $aceptado
            ? $this->assertSame('aceptado', $resultado['tipo'])
            : $this->assertNotSame('aceptado', $resultado['tipo'], 'no informa éxito si falló');
        $this->assertSinSecretos(json_encode($resultado, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES).$c->html(), 'la pantalla', false);
        // El usuario SMTP sí se ve en la pantalla: es el campo «usuario» de la propia configuración.
        $this->assertStringNotContainsString(self::USUARIO, json_encode($resultado, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 'el resultado no repite el usuario');
        $this->assertDiagnostico('prueba-de-envio', $aceptado, $categoria);
    }

    #[DataProvider('escenarios')]
    public function test_recuperacion(int $puerto, string $cifrado, bool $aceptado, ?string $categoria): void
    {
        $this->portalCon($puerto, $cifrado);
        User::factory()->create(['email' => 'recupera.p04@ejemplo.test']);

        $r = $this->post(route('password.email'), ['email' => 'recupera.p04@ejemplo.test']);

        $r->assertStatus(302)->assertSessionHasNoErrors();
        $this->assertSame(\App\Support\RecuperacionDeContrasena::MENSAJE_NEUTRO, session('status'), 'la respuesta pública es la misma');
        $this->assertLessThanOrEqual(1, DB::table('password_reset_tokens')->count());
        $this->assertDiagnostico('restablecer', $aceptado, $categoria);
    }
}
