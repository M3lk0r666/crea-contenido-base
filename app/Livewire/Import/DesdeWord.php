<?php

namespace App\Livewire\Import;

use App\Models\Client;
use App\Models\Project;
use App\Models\User;
use App\Services\Import\ImportadorDeCarpeta;
use App\Services\Import\Word\ConvertidorDeWord;
use App\Services\Import\Word\Hallazgo;
use App\Services\Import\Word\ValidadorDeWord;
use Illuminate\Support\Str;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithFileUploads;
use Throwable;
use WireUi\Traits\WireUiActions;

/**
 * Importar una guía de Word desde el portal.
 *
 * Lo mismo que hacen contenido:validar-word, contenido:convertir-word y
 * contenido:importar, pero sin consola: los usuarios que redactan no tienen
 * por qué abrir una terminal para traer un documento.
 *
 * La revisión se guarda como arreglo, no como RevisionDelDocumento: Livewire
 * serializa las propiedades públicas entre peticiones y los objetos de valor
 * no sobreviven ese viaje.
 */
class DesdeWord extends Component
{
    use WireUiActions;
    use WithFileUploads;

    public bool $abierto = false;

    public ?int $clientId = null;

    /** @var array<int, int> */
    public array $creadores = [];

    /** @var \Livewire\Features\SupportFileUploads\TemporaryUploadedFile|null */
    public $archivo = null;

    /** La revisión del documento, aplanada para la vista. @var array<string, mixed>|null */
    public ?array $revision = null;

    /** Lo que salió de importar. @var array<string, mixed>|null */
    public ?array $resultado = null;

    public ?string $error = null;

    protected function rules(): array
    {
        return [
            'clientId' => ['required', 'exists:clients,id'],
            'archivo' => ['required', 'file', 'max:61440', new \App\Rules\ContenidoReal(['docx'])],
            'creadores' => ['array'],
            'creadores.*' => ['exists:users,id'],
        ];
    }

    protected function validationAttributes(): array
    {
        return [
            'clientId' => 'cliente',
            'archivo' => 'documento',
        ];
    }

    protected function messages(): array
    {
        return [
            'archivo.max' => 'El documento pesa más de 60 MB.',
            'clientId.required' => 'Elige a qué cliente pertenece la guía.',
        ];
    }

    #[On('importar-word')]
    public function abrir(): void
    {
        $this->authorize('create', Project::class);
        $this->limpiar();
        $this->abierto = true;
    }

    public function limpiar(): void
    {
        $this->reset(['clientId', 'creadores', 'archivo', 'revision', 'resultado', 'error']);
        $this->resetValidation();
    }

    /** En cuanto se sube el archivo se revisa: no hay que pedir nada más. */
    public function updatedArchivo(): void
    {
        $this->resultado = null;
        $this->error = null;
        $this->revision = null;

        if (! $this->archivo) {
            return;
        }

        if (strtolower((string) $this->archivo->getClientOriginalExtension()) !== 'docx') {
            $this->error = 'Solo se pueden importar documentos .docx. Si tu archivo es .doc, '
                .'ábrelo en Word y guárdalo como .docx.';
            $this->archivo = null;

            return;
        }

        // Que por dentro sea un .docx de verdad y no una bomba de compresión (6.6.6.1).
        if ($motivo = (new \App\Rules\ContenidoReal(['docx']))->motivo((string) $this->archivo->getRealPath(), 'docx')) {
            $this->error = $motivo;
            $this->archivo = null;

            return;
        }

        $this->revisar();
    }

    /**
     * Livewire rechazó el archivo antes de llegar aquí (extensión o tamaño;
     * 6.6.6.1). Mismo aviso que para un archivo que no es .docx.
     */
    public function subidaRechazada(): void
    {
        $this->resetErrorBag('archivo');
        $this->archivo = null;
        $this->revision = null;
        $this->error = 'Solo se pueden importar documentos .docx de hasta 12 MB. Si tu archivo es .doc, '
            .'ábrelo en Word y guárdalo como .docx.';
    }

    public function revisar(): void
    {
        if (! $this->archivo) {
            return;
        }

        try {
            $revision = app(ValidadorDeWord::class)->revisar($this->archivo->getRealPath(), $this->nombreDelArchivo());
        } catch (Throwable $e) {
            $this->error = $e->getMessage();
            $this->revision = null;

            return;
        }

        $this->revision = [
            'titulo' => $revision->titulo,
            'tituloPropio' => $revision->tituloPropio,
            'sirve' => $revision->sirve(),
            'paginas' => $revision->totalDePaginas(),
            'arbol' => $revision->arbol,
            'imagenes' => $revision->imagenes,
            'hallazgos' => array_map(fn (Hallazgo $h) => [
                'nivel' => $h->nivel,
                'mensaje' => $h->mensaje,
                'donde' => $h->donde,
                'ubicacion' => $h->ubicacion(),
            ], $revision->hallazgos),
        ];
    }

    /**
     * Convierte e importa de una vez.
     *
     * La carpeta intermedia se sigue escribiendo en disco —es el punto de
     * revisión que justifica todo el diseño— pero desde el portal no hace
     * falta verla: el árbol de arriba es la misma información.
     */
    public function importar(): void
    {
        $this->authorize('create', Project::class);
        $this->validate();

        if (! ($this->revision['sirve'] ?? false)) {
            $this->error = 'El documento todavía tiene errores. Corrígelos y vuelve a subirlo.';

            return;
        }

        $cliente = Client::findOrFail($this->clientId);

        $carpeta = storage_path('app/importar/'.Str::slug($this->revision['titulo'] ?: 'guia')
            .'-'.now()->format('Ymd-His'));

        try {
            app(ConvertidorDeWord::class)->convertir($this->archivo->getRealPath(), $carpeta, $this->nombreDelArchivo());

            // Siempre un proyecto nuevo, como dice la pantalla: con un identificador
            // libre para ese cliente, nunca encima de uno que ya existe (T-41).
            $importado = app(ImportadorDeCarpeta::class)->importar(
                $carpeta,
                $cliente,
                auth()->id(),
                $this->creadores,
                Project::slugUnico($this->revision['titulo'] ?: 'guia', $cliente->id),
            );
        } catch (Throwable $e) {
            $this->error = 'No se pudo importar: '.$e->getMessage();

            return;
        }

        $proyecto = $importado['proyecto'];

        $this->resultado = [
            'id' => $proyecto->id,
            'nombre' => $proyecto->name,
            'secciones' => $importado['secciones'],
            'paginas' => $importado['paginas'],
            'medios' => $importado['medios'],
            'avisos' => $importado['avisos'],
            'carpeta' => $carpeta,
        ];

        $this->dispatch('refreshDatatable');
        $this->notification()->success(
            'Guía importada',
            $proyecto->name.': '.$importado['paginas'].' páginas y '.$importado['medios'].' archivos.'
        );
    }

    /**
     * El nombre original del documento, sin extensión, para cuando no trae
     * estilo «Título» (T-41). Es un dato del navegador: solo se usa como
     * texto (título del proyecto y de su sección); los identificadores salen
     * de él con Str::slug y la carpeta física nunca lo usa tal cual.
     */
    private function nombreDelArchivo(): string
    {
        $nombre = pathinfo((string) $this->archivo?->getClientOriginalName(), PATHINFO_FILENAME);

        // Sin caracteres de control ni los que no van en un nombre; espacios simples.
        $nombre = preg_replace('/[\x00-\x1F\x7F\/\\\\:*?"<>|]+/u', ' ', $nombre) ?? '';
        $nombre = trim(preg_replace('/\s+/u', ' ', $nombre) ?? '');

        return Str::limit($nombre, 120, '') ?: 'Guía importada';
    }

    public function render()
    {
        return view('livewire.import.desde-word', [
            'clientes' => Client::orderBy('name')->get(['id', 'name']),
            'usuarios' => User::orderBy('name')->get(['id', 'name', 'email']),
        ]);
    }
}
