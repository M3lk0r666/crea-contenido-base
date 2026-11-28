<?php

namespace Tests\Feature;

use App\Enums\BuildStatus;
use App\Enums\OutputMode;
use App\Jobs\ConstruirDocumento;
use App\Jobs\ConstruirPaquete;
use App\Livewire\Builds\AvisoDeLaCola;
use App\Models\Build;
use App\Services\Build\ConstructorDeDocumento;
use App\Services\Build\OpcionesDeConstruccion;
use App\Services\Build\VigilanteDeLaCola;
use App\Services\Avisos\Avisador;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Las construcciones no se quedan en el limbo.
 *
 * El caso de origen: se pide un documento sin tener corriendo «queue:work».
 * El trabajo no se ejecuta y la fila se queda en «En cola» para siempre, sin
 * que nada diga por qué.
 *
 * Lo que de verdad se cuida aquí es lo contrario de cancelar: que NO se
 * cancele lo que está tardando por buenas razones. Un PDF de muchas páginas
 * o un paquete ZIP grande ocupan al worker minutos de forma legítima, y
 * matarlos costaría un documento. De los dos errores posibles, avisar tarde
 * es barato y cancelar de más es caro.
 */
class VigilarLaColaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // En pruebas la cola es «sync»; el vigilante solo mira la tabla
        // cuando el driver es «database», que es como corre de verdad.
        config(['queue.default' => 'database']);
    }

    private function vigilante(): VigilanteDeLaCola
    {
        return app(VigilanteDeLaCola::class);
    }

    private function construccion(BuildStatus $estado, int $minutosDeAntiguedad): Build
    {
        return Build::factory()->create([
            'status' => $estado,
            'created_at' => now()->subMinutes($minutosDeAntiguedad),
        ]);
    }

    /** Un trabajo en la tabla de la cola. Reservado = un worker lo tomó. */
    private function trabajoEnCola(?int $reservadoHaceSegundos, int $disponibleHaceSegundos = 300): void
    {
        DB::table('jobs')->insert([
            'queue' => 'default',
            'payload' => '{}',
            'attempts' => 0,
            'reserved_at' => $reservadoHaceSegundos === null
                ? null
                : now()->subSeconds($reservadoHaceSegundos)->getTimestamp(),
            'available_at' => now()->subSeconds($disponibleHaceSegundos)->getTimestamp(),
            'created_at' => now()->subSeconds($disponibleHaceSegundos)->getTimestamp(),
        ]);
    }

    public function test_una_construccion_olvidada_en_la_cola_se_da_por_perdida(): void
    {
        $construccion = $this->construccion(BuildStatus::EnCola, 15);

        $this->assertSame(1, $this->vigilante()->rescatarOlvidadas());

        $construccion->refresh();
        $this->assertSame(BuildStatus::Fallida, $construccion->status);
        $this->assertStringContainsString('queue:work', (string) $construccion->error);
    }

    public function test_una_construccion_recien_encolada_no_se_toca(): void
    {
        $construccion = $this->construccion(BuildStatus::EnCola, 2);

        $this->assertSame(0, $this->vigilante()->rescatarOlvidadas());
        $this->assertSame(BuildStatus::EnCola, $construccion->refresh()->status);
    }

    /**
     * El caso que importa: un PDF pesado tarda por las páginas que tiene, no
     * porque falte el worker. En cuanto alguien lo recoge pasa a
     * «construyendo», y ahí no se toca aunque lleve horas.
     */
    public function test_lo_que_se_esta_construyendo_no_se_cancela_nunca(): void
    {
        $construccion = $this->construccion(BuildStatus::Construyendo, 180);

        $this->assertSame(0, $this->vigilante()->rescatarOlvidadas());
        $this->assertSame(BuildStatus::Construyendo, $construccion->refresh()->status);
    }

    /**
     * El otro caso que importa: el worker está ocupado media hora con un
     * paquete, y lo que se pidió después espera en cola con el worker
     * perfectamente vivo. Eso no se cancela.
     */
    public function test_nada_se_cancela_mientras_un_worker_esta_ocupado(): void
    {
        $this->trabajoEnCola(reservadoHaceSegundos: 1500);
        $construccion = $this->construccion(BuildStatus::EnCola, 20);

        $this->assertTrue($this->vigilante()->hayWorkerTrabajando());
        $this->assertSame(0, $this->vigilante()->rescatarOlvidadas());
        $this->assertSame(BuildStatus::EnCola, $construccion->refresh()->status);
    }

    public function test_una_reserva_abandonada_no_cuenta_como_worker_vivo(): void
    {
        // Un worker que murió sosteniendo la reserva: nadie la suelta.
        $this->trabajoEnCola(reservadoHaceSegundos: VigilanteDeLaCola::RESERVA_MAXIMA + 60);
        $construccion = $this->construccion(BuildStatus::EnCola, 20);

        $this->assertFalse($this->vigilante()->hayWorkerTrabajando());
        $this->assertSame(1, $this->vigilante()->rescatarOlvidadas());
        $this->assertSame(BuildStatus::Fallida, $construccion->refresh()->status);
    }

    /**
     * El margen de la reserva tiene que cubrir al job más largo; si no, un
     * paquete legítimo en marcha se leería como un worker muerto. Esta
     * prueba está para que nadie suba un «timeout» y lo rompa sin enterarse.
     */
    public function test_el_margen_de_reserva_cubre_al_job_mas_largo(): void
    {
        $masLargo = max(
            (new \ReflectionClass(ConstruirDocumento::class))->getDefaultProperties()['timeout'],
            (new \ReflectionClass(ConstruirPaquete::class))->getDefaultProperties()['timeout'],
        );

        $this->assertGreaterThan(
            $masLargo,
            VigilanteDeLaCola::RESERVA_MAXIMA,
            'RESERVA_MAXIMA tiene que ser mayor que el tiempo límite más largo de los jobs.'
        );
    }

    public function test_la_cola_se_ve_detenida_cuando_nadie_recoge(): void
    {
        $this->trabajoEnCola(reservadoHaceSegundos: null, disponibleHaceSegundos: 300);

        $this->assertTrue($this->vigilante()->colaDetenida());
    }

    public function test_la_cola_no_se_ve_detenida_si_hay_un_worker_ocupado(): void
    {
        $this->trabajoEnCola(reservadoHaceSegundos: 100);
        $this->trabajoEnCola(reservadoHaceSegundos: null, disponibleHaceSegundos: 300);

        $this->assertFalse($this->vigilante()->colaDetenida());
    }

    public function test_la_cola_no_se_ve_detenida_si_esta_vacia(): void
    {
        $this->assertFalse($this->vigilante()->colaDetenida());
    }

    public function test_con_otro_driver_el_vigilante_no_mira_la_tabla(): void
    {
        config(['queue.default' => 'sync']);
        $this->trabajoEnCola(reservadoHaceSegundos: null);

        $this->assertFalse($this->vigilante()->colaDetenida());
        $this->assertFalse($this->vigilante()->hayWorkerTrabajando());
    }

    /**
     * Si el worker arranca tarde y encuentra un trabajo que la pantalla ya
     * dio por perdido, no lo construye a destiempo: la fila dice «fallida» y
     * así se queda.
     */
    public function test_el_job_no_reconstruye_lo_que_ya_se_dio_por_perdido(): void
    {
        $construccion = $this->construccion(BuildStatus::Fallida, 20);

        $constructor = $this->mock(ConstructorDeDocumento::class);
        $constructor->shouldNotReceive('construir');

        (new ConstruirDocumento($construccion, new OpcionesDeConstruccion(OutputMode::SelfContained)))
            ->handle($constructor, app(Avisador::class));

        $this->assertSame(BuildStatus::Fallida, $construccion->refresh()->status);
    }

    public function test_el_aviso_cuenta_lo_que_rescato(): void
    {
        $this->construccion(BuildStatus::EnCola, 15);

        Livewire::test(AvisoDeLaCola::class)
            ->assertSet('rescatadas', 1)
            ->assertSee('se dio por perdida');
    }

    public function test_el_aviso_senala_el_worker_cuando_la_cola_esta_detenida(): void
    {
        $this->trabajoEnCola(reservadoHaceSegundos: null, disponibleHaceSegundos: 300);

        Livewire::test(AvisoDeLaCola::class)
            ->assertSee('La cola está detenida')
            ->assertSee('queue:work');
    }

    public function test_sin_nada_que_decir_el_aviso_no_se_ve(): void
    {
        Livewire::test(AvisoDeLaCola::class)
            ->assertSet('rescatadas', 0)
            ->assertDontSee('La cola está detenida');
    }

    public function test_el_comando_rescata_y_avisa(): void
    {
        $this->construccion(BuildStatus::EnCola, 15);
        $this->trabajoEnCola(reservadoHaceSegundos: null, disponibleHaceSegundos: 300);

        $this->artisan('contenido:revisar-cola')
            ->expectsOutputToContain('fallida')
            ->assertFailed();   // falla a propósito: la cola sigue detenida
    }

    public function test_el_comando_con_la_cola_sana_no_falla(): void
    {
        $this->artisan('contenido:revisar-cola')->assertSuccessful();
    }
}
