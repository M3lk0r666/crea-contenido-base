<?php

namespace App\Livewire\Paquete;

use App\Enums\BuildStatus;
use App\Models\Build;
use App\Models\Client;
use App\Models\Project;
use App\Services\Paquete\ConstructorDePaquete;
use Livewire\Attributes\On;
use Livewire\Component;
use WireUi\Traits\WireUiActions;

/**
 * Entregar todo lo del cliente en un archivo.
 *
 * El cliente no debería tener que adivinar en cuál de tres archivos está lo
 * que busca: abre uno y se mueve por todo.
 *
 * Es la construcción más pesada del sistema, así que se va a la cola igual
 * que la de un documento suelto: aquí solo se registra y se despacha, y esta
 * pantalla pregunta cada dos segundos hasta que la fila cambie de estado.
 */
class Constructor extends Component
{
    use WireUiActions;

    public Client $client;

    public bool $abierto = false;

    /** @var array<int, int> */
    public array $elegidos = [];

    public bool $comprimirImagenes = true;

    /**
     * Con qué estilo sale el paquete.
     *
     * Vacío = el predeterminado. Se elige aquí y no se hereda de nadie: un
     * paquete reúne documentos que pueden tener estilos distintos y un solo
     * archivo no puede verse de tres maneras.
     */
    public string $estilo = '';

    public ?int $ultimaConstruccion = null;

    /** Para no repetir el aviso en cada vuelta del sondeo. */
    public bool $avisado = false;

    public function mount(Client $client): void
    {
        $this->client = $client;
    }

    #[On('paquete-abrir')]
    public function abrir(): void
    {
        $this->authorize('view', $this->client);

        $this->ultimaConstruccion = null;
        $this->avisado = false;
        $this->estilo = '';

        // Por omisión entran los documentos que tienen algo publicado.
        $this->elegidos = $this->documentos()
            ->filter(fn (array $d) => $d['publicadas'] > 0)
            ->pluck('id')
            ->all();

        $this->abierto = true;
    }

    /** @return \Illuminate\Support\Collection<int, array<string, mixed>> */
    public function documentos()
    {
        $usuario = auth()->user();

        return Project::query()
            ->where('client_id', $this->client->id)
            ->when(
                $usuario && ! $usuario->veTodoElContenido(),
                fn ($q) => $q->whereIn('id', $usuario->projects()->select('projects.id'))
            )
            ->orderBy('name')
            ->get()
            ->map(fn (Project $proyecto) => [
                'id' => $proyecto->id,
                'nombre' => $proyecto->name,
                'subtitulo' => $proyecto->subtitle,
                'publicadas' => $proyecto->pages()->where('pages.status', 'publicada')->count(),
                'borradores' => $proyecto->pages()->where('pages.status', 'borrador')->count(),
            ]);
    }

    public function construir(ConstructorDePaquete $constructor): void
    {
        $this->authorize('view', $this->client);

        if (! $this->elegidos) {
            $this->notification()->error('Nada que entregar', 'Elige al menos un documento.');

            return;
        }

        $proyectos = Project::where('client_id', $this->client->id)
            ->whereIn('id', $this->elegidos)
            ->orderBy('name')
            ->get();

        foreach ($proyectos as $proyecto) {
            $this->authorize('build', $proyecto);
        }

        $construccion = $constructor->encolar(
            $this->client,
            $proyectos->all(),
            $this->comprimirImagenes,
            auth()->user(),
            $this->estilo ?: null,
        );

        $this->ultimaConstruccion = $construccion->id;
        $this->avisado = false;
    }

    /** El sondeo mientras el paquete está en la cola. */
    public function refrescar(): void
    {
        $construccion = $this->ultimaConstruccion ? Build::find($this->ultimaConstruccion) : null;

        if (! $construccion || $construccion->status->enProceso() || $this->avisado) {
            return;
        }

        $this->avisado = true;

        if ($construccion->status === BuildStatus::Fallida) {
            $this->notification()->error(
                'No se pudo construir',
                $construccion->error ?: 'No quedó un motivo registrado.'
            );

            return;
        }

        $this->notification()->success(
            'Paquete listo',
            $construccion->filename.' · '.$construccion->tamanoLegible()
        );
    }

    public function render()
    {
        $construccion = $this->ultimaConstruccion ? Build::find($this->ultimaConstruccion) : null;

        return view('livewire.paquete.constructor', [
            'documentos' => $this->documentos(),
            // Solo los que saben mostrar varios documentos en un archivo.
            'estilos' => app(\App\Services\Estilo\CatalogoDeEstilos::class)->conPaquete(),
            'construccion' => $construccion,
            'pesado' => $construccion
                && $construccion->size > ConstructorDePaquete::PESADO_MB * 1024 * 1024,
        ]);
    }
}
