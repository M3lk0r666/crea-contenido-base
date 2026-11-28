<?php

namespace App\Livewire\Builds;

use App\Enums\BuildStatus;
use App\Enums\OutputMode;
use App\Models\Build;
use App\Models\Project;
use App\Services\Build\ConstructorDeDocumento;
use App\Services\Build\OpcionesDeConstruccion;
use App\Services\Build\Revision;
use App\Services\Build\RevisorDelDocumento;
use Livewire\Attributes\On;
use Livewire\Component;
use WireUi\Traits\WireUiActions;

/**
 * El botón Construir: primero enseña qué se va a entregar y qué conviene
 * revisar, y solo después genera el archivo.
 *
 * La construcción se va a la cola. Un documento con muchas capturas —y sobre
 * todo un PDF— tarda más de lo que conviene tener a un navegador esperando,
 * así que aquí solo se registra y se despacha: la fila queda «en cola» y esta
 * pantalla pregunta cada dos segundos hasta que cambie. Se puede cerrar la
 * ventana sin perder nada; la construcción sigue y queda en el historial.
 */
class Launcher extends Component
{
    use WireUiActions;

    public Project $project;

    public bool $abierto = false;

    public string $modo = '';

    public bool $comprimirImagenes = false;

    public ?int $ultimaConstruccion = null;

    /** Para no repetir el aviso en cada vuelta del sondeo. */
    public bool $avisado = false;

    /** @var array<int, string> */
    public array $impedimentos = [];

    /** @var array<int, string> */
    public array $advertencias = [];

    /** @var array<string, int> */
    public array $resumen = [];

    public function mount(Project $project): void
    {
        $this->project = $project;
        $this->modo = $project->output_mode->value;
    }

    /**
     * Revisar arma el documento entero, así que se hace al abrir y al terminar
     * de construir, no en cada dibujado de la pantalla.
     */
    #[On('construccion-abrir')]
    public function abrir(RevisorDelDocumento $revisor): void
    {
        $this->authorize('build', $this->project);

        $this->ultimaConstruccion = null;
        $this->avisado = false;
        $this->tomarRevision($revisor->revisar($this->project));
        $this->abierto = true;
    }

    private function tomarRevision(Revision $revision): void
    {
        $this->impedimentos = $revision->impedimentos;
        $this->advertencias = $revision->advertencias;
        $this->resumen = $revision->resumen;
    }

    public function sePuedeConstruir(): bool
    {
        return $this->impedimentos === [];
    }

    public function construir(ConstructorDeDocumento $constructor): void
    {
        $this->authorize('build', $this->project);

        $construccion = $constructor->encolar(
            $this->project,
            new OpcionesDeConstruccion(
                modo: OutputMode::from($this->modo),
                comprimirImagenes: $this->comprimirImagenes,
            ),
            auth()->user(),
        );

        $this->ultimaConstruccion = $construccion->id;
        $this->avisado = false;
        $this->advertencias = [];
    }

    /**
     * El sondeo mientras la construcción está en la cola.
     *
     * No hace nada hasta que termina: entonces recoge los avisos, suelta la
     * notificación una sola vez y deja de sondear, porque la vista solo pone
     * el wire:poll mientras el estado sigue en proceso.
     */
    public function refrescar(): void
    {
        $construccion = $this->ultimaConstruccion ? Build::find($this->ultimaConstruccion) : null;

        if (! $construccion || $construccion->status->enProceso() || $this->avisado) {
            return;
        }

        $this->avisado = true;
        $this->advertencias = $construccion->avisos();

        if ($construccion->status === BuildStatus::Fallida) {
            $this->notification()->error(
                'No se pudo construir',
                $construccion->error ?: 'No quedó un motivo registrado.'
            );

            return;
        }

        $this->notification()->success(
            'Documento construido',
            $construccion->filename.' · '.$construccion->tamanoLegible()
        );
    }

    /**
     * El PDF solo se ofrece si la librería está instalada: más vale no
     * mostrarlo que ofrecer un botón que falla.
     *
     * @return array<int, OutputMode>
     */
    private function modosDisponibles(): array
    {
        return array_values(array_filter(
            OutputMode::cases(),
            fn (OutputMode $modo) => $modo !== OutputMode::Pdf || class_exists(\Dompdf\Dompdf::class)
        ));
    }

    /** El modo seleccionado, o null si todavía no se elige ninguno. */
    public function modoElegido(): ?OutputMode
    {
        return OutputMode::tryFrom($this->modo);
    }

    /**
     * Separados en dos: lo que se le manda al cliente y el fuente que
     * guardamos nosotros. No son alternativas del mismo tipo.
     *
     * @return array<string, array<int, array{name: string, id: string, description: string}>>
     */
    private function modosAgrupados(): array
    {
        $modos = $this->modosDisponibles();

        return [
            'cliente' => OutputMode::options(array_values(array_filter(
                $modos, fn (OutputMode $modo) => $modo->paraElCliente()
            ))),
            'fuente' => OutputMode::options(array_values(array_filter(
                $modos, fn (OutputMode $modo) => ! $modo->paraElCliente()
            ))),
        ];
    }

    public function render()
    {
        return view('livewire.builds.launcher', [
            'modos' => $this->modosAgrupados(),
            'construccion' => $this->ultimaConstruccion ? Build::find($this->ultimaConstruccion) : null,
            'ultimas' => $this->project->builds()
                ->with('user')
                ->latest()
                ->take(3)
                ->get(),
        ]);
    }
}
