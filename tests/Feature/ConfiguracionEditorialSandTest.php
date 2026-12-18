<?php

namespace Tests\Feature;

use App\Livewire\Settings\Form as ConfiguracionForm;
use App\Models\Setting;
use App\Models\User;
use App\Notifications\CorreoDePrueba;
use App\Services\Ajustes\AjustesDelSistema;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Fase 6.7.3: Configuración en Editorial Sand, confirmación al quitar un
 * logotipo guardado (R-39), resultado de la prueba de envío en la pantalla y
 * aviso de contraseña SMTP ilegible. Las reglas de guardado, cifrado y
 * subida las cubren CorreoTest, EmisoresTest, IdentidadTest y
 * SeguridadDeSubidasTest.
 */
class ConfiguracionEditorialSandTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $this->seed(RolesSeeder::class);

        return User::factory()->create()->assignRole('admin');
    }

    private function vista(): string
    {
        return file_get_contents(resource_path('views/livewire/settings/form.blade.php'));
    }

    private function correoGuardado(array $extra = []): void
    {
        app(AjustesDelSistema::class)->guardar(array_merge([
            'correo_activo' => '1',
            'correo_servidor' => 'smtp.empresa.test',
            'correo_puerto' => '587',
            'correo_cifrado' => 'tls',
            'correo_usuario' => 'buzon@empresa.test',
            'correo_clave' => 'clave-desechable-de-prueba',
        ], $extra));
    }

    public function test_la_vista_no_usa_colores_sueltos_ni_title_nativo(): void
    {
        $vista = $this->vista();

        $this->assertDoesNotMatchRegularExpression('/\b(?:bg|text|border|ring|divide|from|to)-(?:slate|gray|indigo|amber|green|red|blue|emerald|rose|white|black)\b/', $vista);
        $this->assertDoesNotMatchRegularExpression('/\[(?:#|rgba?\()/', $vista);
        $this->assertDoesNotMatchRegularExpression('/\stitle=/', $vista);
        $this->assertStringContainsString('ui-pestanas', $vista);
        $this->assertStringContainsString('ui-check', $vista);
    }

    public function test_las_dos_pestanas_siguen_y_son_accesibles(): void
    {
        $this->actingAs($this->admin())
            ->get(route('admin.settings.index'))
            ->assertOk()
            ->assertSee('id="pestana-empresa"', false)
            ->assertSee('id="pestana-correo"', false)
            ->assertSee('aria-controls="panel-correo"', false)
            ->assertSee('Quién emite')
            ->assertSee('Correo (SMTP)')
            ->assertSee('Destinatarios de alertas');
    }

    public function test_quitar_un_logo_guardado_pide_confirmacion_con_r39(): void
    {
        Storage::fake('public');
        $admin = $this->admin();

        $componente = Livewire::actingAs($admin)->test(ConfiguracionForm::class)
            ->set('emisores.1.nombre', 'Netjer')
            ->set('logo1', UploadedFile::fake()->image('logo.png', 400, 200))
            ->call('guardar');

        $ruta = app(AjustesDelSistema::class)->obtener('emisor1_logo');
        $this->assertNotSame('', $ruta);

        $componente->call('confirmarQuitarLogo', 1)
            ->assertDispatched('wireui:confirm-dialog', function (string $evento, array $datos) {
                $o = $datos[0]['options'] ?? $datos['options'] ?? [];

                return $o['title'] === '¿Quitar el logotipo?'
                    && $o['icon'] === 'error'
                    && $o['accept']['color'] === 'negative'
                    && $o['accept']['method'] === 'quitarLogo'
                    && $o['accept']['params'] === 1
                    && str_contains($o['description'], 'sin esperar a «Guardar cambios»')
                    && str_contains($o['description'], 'ya construidos no cambian');
            });

        // Pedir la confirmación no quita nada.
        $this->assertSame($ruta, app(AjustesDelSistema::class)->obtener('emisor1_logo'));
        Storage::disk('public')->assertExists($ruta);

        $componente->call('quitarLogo', 1);
        $this->assertSame('', app(AjustesDelSistema::class)->obtener('emisor1_logo'));
        Storage::disk('public')->assertMissing($ruta);
    }

    public function test_sin_logo_guardado_no_hay_confirmacion(): void
    {
        Livewire::actingAs($this->admin())->test(ConfiguracionForm::class)
            ->call('confirmarQuitarLogo', 2)
            ->assertNotDispatched('wireui:confirm-dialog');
    }

    public function test_descartar_una_seleccion_no_toca_lo_guardado(): void
    {
        Storage::fake('public');

        $componente = Livewire::actingAs($this->admin())->test(ConfiguracionForm::class)
            ->set('emisores.1.nombre', 'Netjer')
            ->set('logo1', UploadedFile::fake()->image('a.png', 300, 100))
            ->call('guardar');
        $ruta = app(AjustesDelSistema::class)->obtener('emisor1_logo');

        $componente->set('logo1', UploadedFile::fake()->image('b.png', 300, 100))
            ->assertSee('Descartar selección')
            ->set('logo1', null)
            ->assertDontSee('Descartar selección')
            ->assertNotDispatched('wireui:confirm-dialog');

        $this->assertSame($ruta, app(AjustesDelSistema::class)->obtener('emisor1_logo'));
        Storage::disk('public')->assertExists($ruta);
    }

    public function test_la_ayuda_del_logo_dice_los_limites_reales(): void
    {
        $vista = $this->vista();

        $this->assertStringContainsString('PNG, JPG o WebP de hasta 2 MB (SVG no)', $vista);
        $this->assertStringContainsString('accept="image/png,image/jpeg,image/webp"', $vista);
    }

    public function test_la_prueba_aceptada_dice_aceptado_y_no_recibido(): void
    {
        Notification::fake();
        $this->correoGuardado();

        $html = Livewire::actingAs($this->admin())->test(ConfiguracionForm::class)
            ->set('correoDePrueba', 'destino@empresa.test')
            ->call('probarCorreo')
            ->assertSet('resultadoPrueba.tipo', 'aceptado')
            ->html();

        Notification::assertSentOnDemand(CorreoDePrueba::class);
        $this->assertStringContainsString('El servidor aceptó el mensaje', $html);
        $this->assertStringNotContainsString('recibid', mb_strtolower($html));
    }

    public function test_sin_configurar_la_prueba_lo_dice_en_la_pantalla(): void
    {
        Notification::fake();

        Livewire::actingAs($this->admin())->test(ConfiguracionForm::class)
            ->set('correoDePrueba', 'destino@empresa.test')
            ->call('probarCorreo')
            ->assertSet('resultadoPrueba.tipo', 'sin-configurar')
            ->assertSee('No se envió: el correo no está listo');

        Notification::assertNothingSent();
    }

    public function test_un_error_de_conexion_se_clasifica_sin_mostrar_la_contrasena(): void
    {
        // Puerto 1 de la propia máquina: cerrado, sin salir a ningún servidor.
        $this->correoGuardado(['correo_servidor' => '127.0.0.1', 'correo_puerto' => '1']);

        $componente = Livewire::actingAs($this->admin())->test(ConfiguracionForm::class)
            ->set('correoDePrueba', 'destino@empresa.test')
            ->call('probarCorreo')
            ->assertSet('resultadoPrueba.tipo', 'conexion')
            ->assertSee('No se pudo conectar con el servidor');

        $this->assertStringNotContainsString('clave-desechable-de-prueba', $componente->html());
        $this->assertStringNotContainsString('clave-desechable-de-prueba', json_encode($componente->get('resultadoPrueba')));
    }

    public function test_los_errores_del_transporte_se_agrupan(): void
    {
        $tipo = fn (string $m) => (new \ReflectionMethod(ConfiguracionForm::class, 'tipoDeFallo'))->invoke(null, $m);

        $this->assertSame('autenticacion', $tipo('Failed to authenticate on SMTP server with username "x". Expected response code "235" but got code "535"'));
        $this->assertSame('conexion', $tipo('Connection could not be established with host "127.0.0.1:1": stream_socket_client(): Connection refused'));
        $this->assertSame('error', $tipo('Expected response code "250" but got code "554"'));
    }

    public function test_guardar_borra_el_resultado_de_una_prueba_anterior(): void
    {
        Notification::fake();
        $this->correoGuardado();

        Livewire::actingAs($this->admin())->test(ConfiguracionForm::class)
            ->set('correoDePrueba', 'destino@empresa.test')
            ->call('probarCorreo')
            ->assertSet('resultadoPrueba.tipo', 'aceptado')
            ->call('guardarCorreo')
            ->assertSet('resultadoPrueba', null);
    }

    public function test_contrasena_configurada_sin_mostrarla(): void
    {
        $this->correoGuardado();

        $html = Livewire::actingAs($this->admin())->test(ConfiguracionForm::class)->html();

        $this->assertStringContainsString('Contraseña configurada', $html);
        $this->assertStringContainsString('Nueva contraseña', $html);
        $this->assertStringNotContainsString('clave-desechable-de-prueba', $html);
        $this->assertStringNotContainsString(Setting::where('key', 'correo_clave')->value('value'), $html);
    }

    public function test_una_contrasena_ilegible_se_avisa(): void
    {
        $this->correoGuardado();
        // Cifrada con otra APP_KEY: no se puede descifrar.
        Setting::where('key', 'correo_clave')->update(['value' => 'eyJpdiI6ImludmFsaWRvIiwidmFsdWUiOiJ4In0=']);
        app(AjustesDelSistema::class)->olvidar();

        Livewire::actingAs($this->admin())->test(ConfiguracionForm::class)
            ->assertSee('no se puede descifrar')
            ->assertSee('Guardado: encendido, incompleto')
            ->assertSet('hayClaveGuardada', false);
    }

    public function test_apagado_explica_que_se_sigue_con_el_env(): void
    {
        $html = Livewire::actingAs($this->admin())->test(ConfiguracionForm::class)->html();

        $this->assertStringContainsString('Guardado: apagado', $html);
        $this->assertStringContainsString('configuración del servidor', $html);
        $this->assertStringContainsString('lo que esté escrito sin guardar no se usa', $html);
    }

    public function test_un_creador_no_entra_ni_pide_confirmaciones(): void
    {
        $this->seed(RolesSeeder::class);
        $creador = User::factory()->create()->assignRole('creador');

        $this->actingAs($creador)->get(route('admin.settings.index'))->assertForbidden();
    }
}
