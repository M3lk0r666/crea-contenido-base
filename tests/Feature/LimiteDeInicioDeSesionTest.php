<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * Fase 8.0.1 (T-65) · Cobertura del límite de intentos de inicio de sesión.
 *
 * Describe la política vigente, sin cambiarla (FortifyServiceProvider, limitador
 * «login»): 5 peticiones por minuto con la clave
 * transliterar(minúsculas(correo)) + «|» + IP. Fortify aplica ese limitador
 * como middleware «throttle:login» de POST /login; como está configurado,
 * EnsureLoginIsNotThrottled no participa (AuthenticatedSessionController).
 *
 * Esta clase corre con la caché de la suite (array). La subclase
 * LimiteDeInicioDeSesionConCacheEnBaseDeDatosTest repite todo con la caché
 * persistente en la base de datos, como en XAMPP y producción.
 */
class LimiteDeInicioDeSesionTest extends TestCase
{
    use RefreshDatabase;

    private const CORREO = 'limite@ejemplo.test';

    private const CLAVE = 'Clave-Correcta-2026';

    protected function setUp(): void
    {
        parent::setUp();

        /*
         * Fase 8.0.3 (validación de Windows, 20/12/2026): reloj fijo. Sin él, travel(59)
         * cuenta desde el momento en que termina el 6.º intento y no desde el 1.º: si los
         * intentos tardan más de 1 s en total (equipo más lento, bloqueos en la base),
         * la ventana ya venció a los «59 s» y la prueba falla sin que falle el límite.
         */
        $this->travelTo('2026-12-01 10:00:00');
        User::factory()->create(['email' => self::CORREO, 'password' => bcrypt(self::CLAVE)]);
    }

    protected function tearDown(): void
    {
        $this->travelBack();
        parent::tearDown();
    }

    private function intento(string $correo = self::CORREO, string $clave = 'equivocada', string $ip = '10.20.0.1'): TestResponse
    {
        return $this->withServerVariables(['REMOTE_ADDR' => $ip])
            ->post('/login', ['email' => $correo, 'password' => $clave]);
    }

    /** Un intento rechazado normal: vuelve al formulario con el error de credenciales. */
    private function assertRechazoNormal(TestResponse $r): void
    {
        $r->assertStatus(302)->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    private function assertBloqueado(TestResponse $r): void
    {
        $r->assertStatus(429)->assertHeader('Retry-After')->assertHeader('X-RateLimit-Limit', '5');
        $this->assertGuest();
    }

    public function test_el_primer_intento_equivocado_es_un_rechazo_normal(): void
    {
        $r = $this->intento();

        $this->assertRechazoNormal($r);
        $r->assertHeader('X-RateLimit-Remaining', '4');
    }

    public function test_cinco_intentos_dentro_del_limite_y_el_sexto_bloqueado(): void
    {
        for ($i = 1; $i <= 5; $i++) {
            $r = $this->intento();
            $this->assertRechazoNormal($r);
            $r->assertHeader('X-RateLimit-Remaining', (string) (5 - $i));
        }

        $sexto = $this->intento();
        $this->assertBloqueado($sexto);
        $this->assertLessThanOrEqual(60, (int) $sexto->headers->get('Retry-After'));
        $this->assertGreaterThan(0, (int) $sexto->headers->get('Retry-After'));
    }

    public function test_bloqueado_ni_la_clave_correcta_entra(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->intento();
        }

        $this->assertBloqueado($this->intento(clave: self::CLAVE));
    }

    public function test_al_vencer_la_ventana_se_puede_volver_a_intentar(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->intento();
        }
        $this->assertBloqueado($this->intento());

        $this->travel(59)->seconds();
        $this->assertBloqueado($this->intento());

        $this->travel(2)->seconds();
        $this->intento(clave: self::CLAVE)->assertRedirect();
        $this->assertAuthenticated();
    }

    public function test_correos_distintos_no_comparten_contador(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->intento();
        }
        $this->assertBloqueado($this->intento());

        $this->assertRechazoNormal($this->intento('otra.persona@ejemplo.test'));
    }

    public function test_direcciones_ip_distintas_no_comparten_contador(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->intento(ip: '10.20.0.1');
        }
        $this->assertBloqueado($this->intento(ip: '10.20.0.1'));

        $this->assertRechazoNormal($this->intento(ip: '10.20.0.2'));
    }

    public function test_la_clave_normaliza_mayusculas_y_acentos_del_correo(): void
    {
        // Str::transliterate(Str::lower(correo)): estas variantes son la misma clave.
        foreach (['LIMITE@EJEMPLO.TEST', 'Limite@Ejemplo.Test', 'límite@ejemplo.test', 'LÍMITE@ejemplo.test', self::CORREO] as $variante) {
            $this->intento($variante)->assertStatus(302);
        }

        $this->assertBloqueado($this->intento('Límite@Ejemplo.TEST'));
    }

    /**
     * Fase 8.0.3 (T-80): el reloj de la prueba está fijo. Antes se comparaba el
     * Retry-After de dos bloqueos con el reloj real y, si el segundo cambiaba entre
     * uno y otro, salía «60» frente a «59». Con el reloj fijo los dos bloqueos ocurren
     * en el mismo instante, el valor es exacto (60) y la expiración se comprueba
     * avanzando el reloj de forma controlada. El reloj se restaura al terminar
     * (travelBack aquí y Carbon::setTestNow() en el tearDown de Laravel).
     */
    public function test_la_respuesta_publica_no_distingue_si_la_cuenta_existe(): void
    {
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-12-01 10:00:00'));

        try {
            $this->respuestaPublicaSinDistinguirCuentas();
        } finally {
            $this->travelBack();
        }
    }

    private function respuestaPublicaSinDistinguirCuentas(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->intento(ip: '10.20.0.3');
            $this->intento('nadie@ejemplo.test', ip: '10.20.0.4');
        }

        $conCuenta = $this->intento(ip: '10.20.0.3');
        $sinCuenta = $this->intento('nadie@ejemplo.test', ip: '10.20.0.4');

        $this->assertBloqueado($conCuenta);
        $this->assertBloqueado($sinCuenta);
        $this->assertSame($conCuenta->headers->get('Retry-After'), $sinCuenta->headers->get('Retry-After'));
        $this->assertSame('60', $conCuenta->headers->get('Retry-After'), 'con el reloj fijo, la ventana completa');

        // Un segundo antes de que venza la ventana, los dos siguen bloqueados y con el mismo Retry-After.
        $this->travel(59)->seconds();
        $a = $this->intento(ip: '10.20.0.3');
        $b = $this->intento('nadie@ejemplo.test', ip: '10.20.0.4');
        $this->assertBloqueado($a);
        $this->assertBloqueado($b);
        $this->assertSame('1', $a->headers->get('Retry-After'));
        $this->assertSame($a->headers->get('Retry-After'), $b->headers->get('Retry-After'));

        // Vencida la ventana, los dos vuelven a ser rechazos normales e iguales.
        $this->travel(2)->seconds();
        $this->assertRechazoNormal($this->intento(ip: '10.20.0.3'));
        $this->assertRechazoNormal($this->intento('nadie@ejemplo.test', ip: '10.20.0.4'));

        // Lo que sigue compara el contenido de las dos respuestas bloqueadas.
        $this->contenidoBloqueado($conCuenta, $sinCuenta);
    }

    private function contenidoBloqueado(TestResponse $conCuenta, TestResponse $sinCuenta): void
    {
        // Fase 8.0.3 (T-69): el formulario de inicio de sesión con el aviso de bloqueo,
        // el mismo texto para la cuenta que existe y para la que no.
        // (El campo puede conservar el último correo escrito en la sesión: en esta prueba las dos
        // «personas» comparten la sesión del cliente de pruebas, así que se iguala abajo.)
        foreach ([$conCuenta, $sinCuenta] as $r) {
            $r->assertSee(\App\Support\InicioDeSesion::MENSAJE_BLOQUEO)
                ->assertSee('data-bloqueo', false)
                ->assertSee('name="email"', false)
                ->assertDontSee('Estas credenciales no coinciden');
        }
        // Desde el aviso hasta el final del formulario, la respuesta es idéntica (sin el token CSRF
        // ni el correo escrito; la frase del panel lateral es aleatoria y no forma parte de la respuesta).
        $normal = function (string $html): string {
            $html = substr($html, (int) strpos($html, 'data-bloqueo'));
            $html = substr($html, 0, (int) strpos($html, '</form>'));

            return (string) preg_replace(['/name="_token" value="[^"]+"/', '/value="[^"]*@[^"]*"/', '/\s+/'], ['', '', ' '], $html);
        };
        $this->assertNotSame('', $normal($conCuenta->getContent()));
        $this->assertSame($normal($conCuenta->getContent()), $normal($sinCuenta->getContent()), 'la misma página para las dos');
    }

    public function test_el_inicio_de_sesion_correcto_sigue_funcionando_dentro_del_limite(): void
    {
        for ($i = 0; $i < 4; $i++) {
            $this->assertRechazoNormal($this->intento());
        }

        $this->intento(clave: self::CLAVE)->assertRedirect(config('fortify.home'));
        $this->assertAuthenticated();
    }

    /**
     * Comportamiento vigente, documentado y sin cambiar (T-69): el limitador de la
     * ruta cuenta peticiones, también la que entra bien, y entrar no lo reinicia.
     * Fortify sí limpia su propio contador (PrepareAuthenticatedSession), pero ese
     * es el de EnsureLoginIsNotThrottled, que aquí no se usa.
     */
    public function test_entrar_bien_no_reinicia_el_contador_de_la_ruta(): void
    {
        for ($i = 0; $i < 4; $i++) {
            $this->intento();
        }
        $this->intento(clave: self::CLAVE)->assertRedirect();
        $this->assertAuthenticated();

        $this->post('/logout');
        $this->assertGuest();

        $this->assertBloqueado($this->intento(clave: self::CLAVE));
    }
}
