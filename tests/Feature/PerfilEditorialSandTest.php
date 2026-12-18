<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\Iniciales;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Storage;
use Laravel\Jetstream\Http\Livewire\UpdateProfileInformationForm;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Fase 6.7.6: Perfil con Editorial Sand y avatares locales (T-52).
 * Solo presentación: las funciones de Jetstream las cubren sus propias pruebas
 * (ProfileInformationTest, UpdatePasswordTest, TwoFactorAuthenticationSettingsTest,
 * BrowserSessionsTest), que siguen igual.
 */
class PerfilEditorialSandTest extends TestCase
{
    use RefreshDatabase;

    public function test_iniciales_de_casos_habituales_y_limite(): void
    {
        $this->assertSame('A', Iniciales::de('Administrador'));
        $this->assertSame('LP', Iniciales::de('Lucía Pérez'));
        $this->assertSame('MJ', Iniciales::de('María José Núñez de la Vega'));
        $this->assertSame('ML', Iniciales::de('María de la Luz'));
        $this->assertSame('ÑÖ', Iniciales::de('ñandú ölander'));
        $this->assertSame('ÉÁ', Iniciales::de("  \u{0065}\u{0301}lodie   \u{00C1}lvarez  "), 'Acentos combinados (NFD) se unen');
        $this->assertSame('JP', Iniciales::de('(Juan) Pérez'));
        $this->assertSame('D', Iniciales::de('de'), 'Si todo son partículas, se usan igual');
        $this->assertSame('', Iniciales::de(''));
        $this->assertSame('', Iniciales::de('   '));
        $this->assertSame('', Iniciales::de(null));
        $this->assertSame('', Iniciales::de('— ·'));
    }

    public function test_la_imagen_predeterminada_es_local_y_no_usa_servicios_externos(): void
    {
        $usuario = User::factory()->create(['name' => 'Lucía Pérez', 'email' => 'lucia@empresa-ficticia.test']);

        $url = $usuario->profile_photo_url;
        $this->assertStringStartsWith('data:image/svg+xml;base64,', $url);
        $this->assertStringNotContainsString('ui-avatars', $url);
        $svg = base64_decode(substr($url, strlen('data:image/svg+xml;base64,')));
        $this->assertStringContainsString('>LP</text>', $svg);
        $this->assertStringNotContainsString('lucia@', $svg);
        $this->assertStringNotContainsString('ui-avatars', json_encode($usuario->toArray()));
    }

    public function test_el_avatar_pinta_iniciales_icono_o_foto_y_nunca_el_correo(): void
    {
        Storage::fake('public');

        $conNombre = User::factory()->create(['name' => 'Ana', 'email' => 'ana@empresa-ficticia.test']);
        $html = Blade::render('<x-avatar :usuario="$u" tamano="lg" />', ['u' => $conNombre]);
        $this->assertStringContainsString('data-avatar="iniciales"', $html);
        $this->assertStringContainsString('ui-avatar-lg', $html);
        $this->assertMatchesRegularExpression('/>\s*A\s*<\/span>/', $html);
        $this->assertStringNotContainsString('ana@', $html);
        $this->assertStringContainsString('aria-hidden="true"', $html);

        $sinNombre = new User(['name' => '', 'email' => 'sin-nombre@empresa-ficticia.test']);
        $html = Blade::render('<x-avatar :usuario="$u" />', ['u' => $sinNombre]);
        $this->assertStringContainsString('data-avatar="icono"', $html);
        $this->assertStringContainsString('ri-user-3-line', $html);
        $this->assertStringNotContainsString('sin-nombre@', $html);

        $perdida = User::factory()->create(['name' => 'Foto Perdida', 'profile_photo_path' => 'profile-photos/no-existe.png']);
        $html = Blade::render('<x-avatar :usuario="$u" />', ['u' => $perdida]);
        $this->assertStringContainsString('data-avatar="iniciales"', $html, 'Archivo inexistente: iniciales, no una imagen rota');
        $this->assertStringNotContainsString('<img', $html);

        Storage::disk('public')->put('profile-photos/real.png', 'x');
        $perdida->forceFill(['profile_photo_path' => 'profile-photos/real.png'])->save();
        $html = Blade::render('<x-avatar :usuario="$u" />', ['u' => $perdida->fresh()]);
        $this->assertStringContainsString('data-avatar="foto"', $html);
        $this->assertStringContainsString('<img', $html);
    }

    public function test_perfil_con_editorial_sand_solo_con_las_funciones_activas(): void
    {
        $usuario = User::factory()->create(['name' => 'Lucía Pérez']);

        $html = $this->actingAs($usuario)->get('/user/profile')->assertOk()->getContent();

        $this->assertStringNotContainsString('ui-avatars.com', $html);
        $this->assertStringContainsString('aria-label="Secciones de perfil"', $html);
        foreach (['#informacion', '#contrasena', '#dos-pasos', '#sesiones'] as $ancla) {
            $this->assertStringContainsString('href="'.$ancla.'"', $html);
        }
        $this->assertStringNotContainsString('href="#eliminar"', $html, 'Eliminar la cuenta sigue apagado');
        $this->assertStringNotContainsString('api-tokens', $html, 'Tokens de API siguen apagados');
        $this->assertStringContainsString('data-seccion-perfil="informacion"', $html);
        $this->assertStringContainsString('Información personal', $html);
        $this->assertStringContainsString('Verificación en dos pasos', $html);
        // Avatares locales en Perfil, menú lateral y barra superior
        $this->assertGreaterThanOrEqual(3, substr_count($html, 'data-avatar="iniciales"'));
        // Sin estilos de Jetstream en las tarjetas
        // (el aviso global de Jetstream, x-banner del marco, sigue igual y no cuenta)
        $perfil = substr($html, strpos($html, 'aria-label="Secciones de perfil"'));
        $this->assertDoesNotMatchRegularExpression('/\bbg-gray-50\b(?!0)|\btext-gray-600\b|\bbg-indigo-600\b|\bbg-white\b/', $perfil);
    }

    public function test_la_foto_se_sigue_guardando_y_quitando_como_antes(): void
    {
        Storage::fake('public');
        $usuario = User::factory()->create(['name' => 'Lucía Pérez']);
        $this->actingAs($usuario);

        Livewire::test(UpdateProfileInformationForm::class)
            ->set('photo', UploadedFile::fake()->image('ficticia.png', 120, 120))
            ->call('updateProfileInformation');

        $ruta = $usuario->fresh()->profile_photo_path;
        $this->assertNotNull($ruta);
        Storage::disk('public')->assertExists($ruta);

        $html = $this->get('/user/profile')->getContent();
        $this->assertGreaterThanOrEqual(3, substr_count($html, 'data-avatar="foto"'));

        Livewire::test(UpdateProfileInformationForm::class)
            ->call('deleteProfilePhoto');
        $this->assertNull($usuario->fresh()->profile_photo_path);
    }
}
