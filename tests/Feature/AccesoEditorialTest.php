<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\FrasesEditoriales;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Password;
use Livewire\Features\SupportAutoInjectedAssets\SupportAutoInjectedAssets;
use Tests\TestCase;

/**
 * Fase 6.7.5: pantallas de acceso con Editorial Sand, tema compartido y
 * panel editorial con frases. Solo presentación: las garantías de Fortify,
 * de la contraseña provisional y del registro desactivado tienen sus
 * propias pruebas, que siguen igual.
 */
class AccesoEditorialTest extends TestCase
{
    use RefreshDatabase;

    private const CATALOGO = 'data/frases-autenticacion.json';

    protected function setUp(): void
    {
        parent::setUp();
        FrasesEditoriales::olvidar();
    }

    protected function tearDown(): void
    {
        FrasesEditoriales::olvidar();
        parent::tearDown();
    }

    /** Un catálogo de prueba en un archivo temporal. */
    private function catalogoTemporal(array|string $frases): string
    {
        $ruta = tempnam(sys_get_temp_dir(), 'frases');
        file_put_contents($ruta, is_string($frases) ? $frases : json_encode(['frases' => $frases]));

        return $ruta;
    }

    private function usarCatalogo(string $ruta, ?array $indices = null): void
    {
        $this->app->instance(FrasesEditoriales::class, $indices === null
            ? new FrasesEditoriales($ruta)
            : new class($ruta, $indices) extends FrasesEditoriales
            {
                public function __construct(string $ruta, private array $indices)
                {
                    parent::__construct($ruta);
                }

                protected function azar(int $cuantas): int
                {
                    return min(array_shift($this->indices) ?? 0, $cuantas - 1);
                }
            });
    }

    private function entrada(string $id, string $texto): array
    {
        return ['id' => $id, 'texto' => $texto, 'categoria' => 'documentacion', 'tipo' => 'original', 'autor' => null];
    }

    // ---------------------------------------------------------------- Catálogo

    public function test_el_catalogo_tiene_50_frases_validas_y_bien_repartidas(): void
    {
        $datos = json_decode(file_get_contents(resource_path(self::CATALOGO)), true, flags: JSON_THROW_ON_ERROR);
        $frases = $datos['frases'];

        $this->assertCount(50, $frases);
        $this->assertCount(50, (new FrasesEditoriales)->catalogo(), 'Todas deben pasar la validación del servicio');
        $this->assertCount(50, array_unique(array_column($frases, 'id')));
        $this->assertCount(50, array_unique(array_map(fn ($f) => mb_strtolower(trim($f['texto'])), $frases)));

        $porCategoria = array_count_values(array_column($frases, 'categoria'));
        $this->assertSame(['aprendizaje' => 10, 'creatividad' => 5, 'documentacion' => 15, 'escritura' => 10, 'excelencia' => 5, 'perseverancia' => 5], collect($porCategoria)->sortKeys()->all());
        $this->assertSame(['historica' => 20, 'original' => 30], collect(array_count_values(array_column($frases, 'tipo')))->sortKeys()->all());
        $this->assertEqualsCanonicalizing(FrasesEditoriales::CATEGORIAS, array_keys($datos['categorias']));
    }

    public function test_las_originales_no_se_atribuyen_y_las_historicas_traen_fuente(): void
    {
        $frases = json_decode(file_get_contents(resource_path(self::CATALOGO)), true)['frases'];

        foreach ($frases as $f) {
            $this->assertNotSame('', trim($f['texto']), $f['id']);
            $this->assertStringNotContainsString('<', $f['texto'], $f['id']);

            if ($f['tipo'] === 'original') {
                $this->assertNull($f['autor'], "{$f['id']}: una reflexión original no lleva autor");
                $this->assertSame('Reflexiones de Doc’s Studio', $f['firma']);
            } else {
                foreach (['autor', 'obra', 'original', 'idioma_original', 'traduccion', 'verificacion'] as $campo) {
                    $this->assertNotEmpty($f[$campo] ?? null, "{$f['id']}: falta {$campo}");
                }
                $this->assertStringStartsWith('https://', $f['verificacion']);
            }
        }

        // La frase de Will Durant no se atribuye a Aristóteles.
        $this->assertEmpty(array_filter($frases, fn ($f) => str_contains(mb_strtolower($f['texto']), 'excelencia') && ($f['autor'] ?? '') === 'Aristóteles'));
    }

    public function test_la_seleccion_no_repite_la_frase_anterior(): void
    {
        $ruta = $this->catalogoTemporal([$this->entrada('a', 'Primera.'), $this->entrada('b', 'Segunda.')]);
        $this->usarCatalogo($ruta, [0, 0, 0, 0]);

        $vistas = [];
        foreach (range(1, 4) as $_) {
            preg_match('/data-frase="([^"]+)"/', $this->get('/login')->assertOk()->getContent(), $m);
            $vistas[] = $m[1];
        }

        $this->assertSame(['a', 'b', 'a', 'b'], $vistas);
        $this->assertSame('b', session(FrasesEditoriales::CLAVE_SESION), 'En la sesión solo queda el identificador');
    }

    public function test_con_una_sola_frase_se_repite_sin_fallar(): void
    {
        $this->usarCatalogo($this->catalogoTemporal([$this->entrada('unica', 'La única frase.')]));

        $this->get('/login')->assertOk()->assertSee('La única frase.');
        $this->get('/login')->assertOk()->assertSee('La única frase.');
    }

    public function test_la_misma_frase_aparece_en_el_panel_y_en_el_celular(): void
    {
        $this->usarCatalogo($this->catalogoTemporal([$this->entrada('a', 'Frase visible.'), $this->entrada('b', 'Otra.')]), [0]);

        $html = $this->get('/login')->getContent();

        $this->assertSame(2, substr_count($html, 'data-frase="a"'));
        $this->assertSame(0, substr_count($html, 'data-frase="b"'));
    }

    public function test_sin_catalogo_o_con_catalogo_danado_se_puede_entrar_igual(): void
    {
        foreach ([sys_get_temp_dir().'/no-existe-'.uniqid().'.json', $this->catalogoTemporal('{esto no es json'), $this->catalogoTemporal(['frases' => [['id' => '', 'texto' => '']]])] as $ruta) {
            FrasesEditoriales::olvidar();
            $this->usarCatalogo($ruta);

            $this->assertNull(app(FrasesEditoriales::class)->elegir());
            $this->get('/login')->assertOk()->assertSee('Iniciar sesión')->assertDontSee('data-frase=', false);
            $this->get('/forgot-password')->assertOk()->assertDontSee('data-frase=', false);
        }

        $this->seed(RolesSeeder::class);
        $usuario = User::factory()->create()->assignRole('admin');
        $this->post('/login', ['email' => $usuario->email, 'password' => 'password'])->assertRedirect('/admin');
        $this->assertAuthenticatedAs($usuario);
    }

    public function test_el_texto_del_catalogo_se_escapa(): void
    {
        $this->usarCatalogo($this->catalogoTemporal([
            ['id' => 'x', 'texto' => '<script>alert(1)</script><b>negrita</b>', 'categoria' => 'escritura', 'tipo' => 'historica', 'autor' => '<i>Autor</i>', 'obra' => '<img src=x>'],
        ]));

        $html = $this->get('/login')->getContent();

        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
        $this->assertStringNotContainsString('<b>negrita</b>', $html);
        $this->assertStringNotContainsString('<img src=x>', $html);
        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $html);
    }

    public function test_la_frase_es_una_cita_y_no_un_aviso(): void
    {
        $html = $this->get('/login')->getContent();

        $this->assertMatchesRegularExpression('/<figure[^>]*data-frase="[^"]+"[^>]*>\s*<blockquote>/', $html);
        $this->assertStringContainsString('<figcaption', $html);
        preg_match_all('/<figure[^>]*data-frase[^>]*>.*?<\/figure>/s', $html, $figuras);
        foreach ($figuras[0] as $figura) {
            $this->assertStringNotContainsString('role="alert"', $figura);
            $this->assertStringNotContainsString('aria-live', $figura);
        }
    }

    public function test_las_frases_no_aparecen_fuera_del_acceso(): void
    {
        $this->get('/')->assertOk()->assertDontSee('data-frase=', false);

        $this->seed(RolesSeeder::class);
        $this->actingAs(User::factory()->create()->assignRole('admin'))
            ->get('/admin')->assertOk()->assertDontSee('data-frase=', false);
    }

    // ---------------------------------------------------------------- Pantallas

    public function test_cada_pantalla_activa_usa_la_familia_de_acceso(): void
    {
        $this->seed(RolesSeeder::class);
        $usuario = User::factory()->create()->assignRole('creador');
        $token = Password::createToken($usuario);

        $pantallas = [
            ['/login', 'Iniciar sesión'],
            ['/forgot-password', 'Recuperar contraseña'],
            ["/reset-password/{$token}?email=".urlencode($usuario->email), 'Restablecer contraseña'],
        ];

        foreach ($pantallas as [$url, $titulo]) {
            $this->assertPantallaDeAcceso($this->get($url)->assertOk()->getContent(), $titulo, $url);
        }

        $this->actingAs($usuario);
        $this->assertPantallaDeAcceso($this->get('/user/confirm-password')->assertOk()->getContent(), 'Confirma tu contraseña', 'confirmar');
    }

    public function test_la_verificacion_en_dos_pasos_usa_la_familia_de_acceso(): void
    {
        $this->seed(RolesSeeder::class);
        $usuario = User::factory()->create()->assignRole('creador');
        $usuario->forceFill([
            'two_factor_secret' => encrypt('JBSWY3DPEHPK3PXP'),
            'two_factor_recovery_codes' => encrypt(json_encode(['ficticio-1', 'ficticio-2'])),
            'two_factor_confirmed_at' => now(),
        ])->save();

        $this->post('/login', ['email' => $usuario->email, 'password' => 'password'])->assertRedirect('/two-factor-challenge');
        $html = $this->get('/two-factor-challenge')->assertOk()->getContent();

        $this->assertPantallaDeAcceso($html, 'Verificación en dos pasos', '2FA');
        $this->assertMatchesRegularExpression('/<input[^>]*name="code"[^>]*autocomplete="one-time-code"/', $html);
        $this->assertMatchesRegularExpression('/<input[^>]*name="code"[^>]*inputmode="numeric"/', $html);
        $this->assertStringContainsString('name="recovery_code"', $html);
        $this->assertStringNotContainsString('ficticio-1', $html, 'Los códigos guardados nunca se muestran');
        $this->assertGuest();
    }

    public function test_la_contrasena_provisional_usa_la_familia_sin_salidas_ni_livewire(): void
    {
        $this->seed(RolesSeeder::class);
        $usuario = User::factory()->create()->assignRole('creador');
        $usuario->marcarPasswordProvisional(now()->addDay())->save();

        // Bandera estática de Livewire que otra prueba del mismo proceso pudo dejar encendida.
        SupportAutoInjectedAssets::$hasRenderedAComponentThisRequest = false;
        $html = $this->actingAs($usuario)->get('/establecer-contrasena')->assertOk()->getContent();

        $this->assertPantallaDeAcceso($html, 'Establece tu contraseña', 'provisional');
        $this->assertStringNotContainsString('Volver al inicio', $html);
        $this->assertStringNotContainsString('/livewire/livewire', $html, 'Sin los scripts de Livewire');
        $this->assertStringNotContainsString('data-update-uri', $html);
        $this->assertStringNotContainsString(route('admin.dashboard'), $html);
        $this->assertStringContainsString('action="'.route('logout').'"', $html);
    }

    public function test_el_login_conserva_los_campos_de_fortify(): void
    {
        $html = $this->get('/login')->getContent();

        $this->assertMatchesRegularExpression('/<form method="POST" action="'.preg_quote(route('login'), '/').'"/', $html);
        $this->assertStringContainsString('name="_token"', $html);
        $this->assertMatchesRegularExpression('/<input[^>]*name="email"[^>]*type="email"[^>]*autocomplete="username"/', $html);
        $this->assertMatchesRegularExpression('/<input[^>]*name="password"[^>]*type="password"[^>]*autocomplete="current-password"/', $html);
        $this->assertMatchesRegularExpression('/<input type="checkbox" id="remember_me" name="remember"/', $html);
        $this->assertStringNotContainsString('onpaste', $html);
        $this->assertDoesNotMatchRegularExpression('/<input[^>]*name="(email|password)"[^>]*autocomplete="off"/', $html);
        $this->assertMatchesRegularExpression('/<button type="button" data-ver-contrasena="campo-password"[^>]*aria-pressed="false"/', $html);
        $this->assertStringContainsString(route('password.request'), $html);
    }

    public function test_tras_un_error_el_correo_se_conserva_y_la_contrasena_no(): void
    {
        $this->from('/login')->post('/login', ['email' => 'nadie@ejemplo.test', 'password' => 'Secreta-que-no-debe-volver'])->assertRedirect('/login');

        $html = $this->get('/login')->getContent();

        $this->assertStringContainsString('value="nadie@ejemplo.test"', $html);
        $this->assertStringNotContainsString('Secreta-que-no-debe-volver', $html);
        $this->assertMatchesRegularExpression('/<input[^>]*name="email"[^>]*aria-invalid="true"[^>]*aria-describedby="campo-email-error"/', $html);
        $this->assertStringContainsString('role="alert"', $html);
    }

    public function test_el_restablecimiento_no_muestra_el_token_fuera_de_su_campo(): void
    {
        $this->seed(RolesSeeder::class);
        $usuario = User::factory()->create()->assignRole('creador');
        $token = Password::createToken($usuario);

        $html = $this->get("/reset-password/{$token}?email=".urlencode($usuario->email))->getContent();

        $this->assertSame(1, substr_count($html, $token), 'El token solo va en el campo oculto que pide Fortify');
        $this->assertStringContainsString('<input type="hidden" name="token" value="'.$token.'">', $html);
    }

    public function test_sin_registro_publico_ni_proveedores_externos(): void
    {
        $this->get('/register')->assertNotFound();

        foreach (['/login', '/forgot-password'] as $url) {
            $html = $this->get($url)->getContent();
            foreach (['/register', 'Crear cuenta', 'Registrarse', 'Prueba gratuita', 'Solicitar acceso', 'Google', 'Microsoft', 'GitHub'] as $texto) {
                $this->assertStringNotContainsString($texto, $html, "{$url}: {$texto}");
            }
        }
    }

    private function assertPantallaDeAcceso(string $html, string $titulo, string $donde): void
    {
        $cabeza = substr($html, 0, strpos($html, '</head>'));

        $this->assertSame(1, substr_count($html, '<h1'), "{$donde}: un solo H1");
        $this->assertMatchesRegularExpression('/<h1 class="text-ui-headline-lg[^"]*">'.preg_quote($titulo, '/').'<\/h1>/', $html, "{$donde}: título funcional en Inter");
        $this->assertStringContainsString(' | Doc’s Studio</title>', $cabeza, $donde); // convención de títulos de la 6.7.7 (antes «· Doc’s Studio»)
        $this->assertStringContainsString('Doc<span class="text-ui-primary">’</span>s Studio', $html, $donde);
        $this->assertStringNotContainsString(config('app.name').'</', $html, "{$donde}: sin el nombre anterior");
        $this->assertStringNotContainsString('Creador Studio', $html, $donde);
        $this->assertStringContainsString("localStorage.getItem('portal-tema') === 'oscuro'", $cabeza, "{$donde}: tema antes de pintar");
        $this->assertLessThan(strpos($cabeza, '/build/assets/'), strpos($cabeza, 'portal-tema'), $donde);
        $this->assertStringContainsString('id="cambiar-tema"', $html, $donde);
        $this->assertStringContainsString("localStorage.setItem('portal-tema', oscuro ? 'oscuro' : 'claro')", $html, $donde);
        $this->assertStringContainsString('data-frase=', $html, "{$donde}: panel editorial");
        $this->assertDoesNotMatchRegularExpression('/(src|href)="https?:\/\/(?!'.preg_quote(parse_url(config('app.url'), PHP_URL_HOST), '/').')/', $html, "{$donde}: sin recursos externos");
    }
}
