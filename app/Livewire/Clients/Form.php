<?php

namespace App\Livewire\Clients;

use App\Models\Client;
use App\Services\Media\AlmacenDeLogos;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithFileUploads;
use WireUi\Traits\WireUiActions;

class Form extends Component
{
    use WireUiActions;
    use WithFileUploads;

    /**
     * Qué campo vive en qué pestaña.
     *
     * Sirve para marcar la pestaña que tiene un error y para saltar a ella al
     * guardar. Sin esto, un error en una pestaña escondida dejaría al usuario
     * mirando un botón que no hace nada. Mismo trato que en el de proyectos.
     */
    public const PESTANAS = [
        'datos' => ['name', 'slug', 'contact_name', 'contact_email', 'contact_phone', 'notes', 'is_active'],
        'identidad' => ['logo'],
    ];

    public bool $abierto = false;

    public ?int $clientId = null;

    public string $name = '';

    public string $slug = '';

    public string $contact_name = '';

    public string $contact_email = '';

    public string $contact_phone = '';

    public string $notes = '';

    public bool $is_active = true;


    /** @var \Livewire\Features\SupportFileUploads\TemporaryUploadedFile|null */
    public $logo = null;

    public string $logoActual = '';

    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'slug' => [
                'nullable', 'string', 'max:255', 'alpha_dash',
                Rule::unique('clients', 'slug')->ignore($this->clientId),
            ],
            'contact_name' => ['nullable', 'string', 'max:255'],
            'contact_email' => ['nullable', 'email', 'max:255'],
            'contact_phone' => ['nullable', 'string', 'max:50'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'is_active' => ['boolean'],
            'logo' => app(AlmacenDeLogos::class)->reglaDeValidacion(),
        ];
    }

    protected function validationAttributes(): array
    {
        return [
            'name' => 'nombre',
            'slug' => 'identificador',
            'contact_email' => 'correo de contacto',
            'contact_phone' => 'teléfono',
            'notes' => 'notas',
            'logo' => 'logo',
        ];
    }

    #[On('cliente-crear')]
    public function crear(): void
    {
        $this->authorize('create', Client::class);
        $this->limpiar();
        $this->dispatch('ir-a-pestana', pestana: 'datos');
        $this->abierto = true;
    }

    #[On('cliente-editar')]
    public function editar(int $id): void
    {
        $cliente = Client::findOrFail($id);
        $this->authorize('update', $cliente);

        $this->limpiar();
        $this->dispatch('ir-a-pestana', pestana: 'datos');
        $this->clientId = $cliente->id;
        $this->name = $cliente->name;
        $this->slug = $cliente->slug;
        $this->contact_name = (string) $cliente->contact_name;
        $this->contact_email = (string) $cliente->contact_email;
        $this->contact_phone = (string) $cliente->contact_phone;
        $this->notes = (string) $cliente->notes;
        $this->is_active = $cliente->is_active;
        $this->logoActual = (string) $cliente->logo_path;
        $this->abierto = true;
    }

    /**
     * Se revisa al elegir el archivo, no al guardar: la vista muestra una
     * miniatura y un PDF ahí reventaría la pantalla antes de poder avisar.
     */
    public function updatedLogo(): void
    {
        try {
            $this->validateOnly('logo');
        } catch (ValidationException $error) {
            $this->reset('logo');

            throw $error;
        }
    }

    public function guardar(): void
    {
        $this->authorize($this->clientId ? 'update' : 'create', $this->clientId ? Client::findOrFail($this->clientId) : Client::class);

        try {
            $datos = $this->validate();
        } catch (ValidationException $error) {
            $this->dispatch('ir-a-pestana', pestana: $this->pestanaDelPrimerError($error));

            throw $error;
        }

        unset($datos['logo']);

        if (blank($datos['slug'])) {
            $datos['slug'] = Client::slugUnico($datos['name'], $this->clientId);
        }

        if ($this->logo) {
            $logos = app(AlmacenDeLogos::class);
            $logos->eliminar($this->logoActual);
            $this->logoActual = $logos->guardar($this->logo, 'cliente-'.$datos['slug']);
            $this->logo = null;
        }

        $datos['logo_path'] = $this->logoActual ?: null;


        $cliente = Client::updateOrCreate(['id' => $this->clientId], $datos);

        $this->abierto = false;
        $this->dispatch('refreshDatatable');
        $this->dispatch('clientes-cambiaron');
        $this->notification()->success(
            $this->clientId ? 'Cliente actualizado' : 'Cliente creado',
            $cliente->name
        );
        $this->limpiar();
    }

    public function limpiar(): void
    {
        $this->reset(['clientId', 'name', 'slug', 'contact_name', 'contact_email', 'contact_phone', 'notes', 'logo', 'logoActual']);
        $this->is_active = true;
        $this->resetValidation();
    }

    public function quitarLogo(): void
    {
        app(AlmacenDeLogos::class)->eliminar($this->logoActual);
        $this->logoActual = '';

        if ($this->clientId) {
            Client::whereKey($this->clientId)->update(['logo_path' => null]);
        }
    }

    /**
     * Las pestañas, con los campos que cada una contiene.
     *
     * @return array<string, array{nombre: string, icono: string, campos: array<int, string>}>
     */
    private function pestanas(): array
    {
        $titulos = [
            'datos' => ['nombre' => 'Datos del cliente', 'icono' => 'ri-building-line'],
            'identidad' => ['nombre' => 'Identidad de sus documentos', 'icono' => 'ri-palette-line'],
        ];

        foreach ($titulos as $id => $datos) {
            $titulos[$id]['campos'] = self::PESTANAS[$id];
        }

        return $titulos;
    }

    /** La primera pestaña, en el orden en que se ven, que tenga algo mal. */
    private function pestanaDelPrimerError(ValidationException $error): string
    {
        $fallidos = array_keys($error->validator->errors()->messages());

        foreach (self::PESTANAS as $pestana => $campos) {
            foreach ($fallidos as $campo) {
                foreach ($campos as $patron) {
                    if (Str::is($patron, $campo)) {
                        return $pestana;
                    }
                }
            }
        }

        return 'datos';
    }

    public function render()
    {
        return view('livewire.clients.form', [
            'urlLogo' => app(AlmacenDeLogos::class)->url($this->logoActual),
            'pestanas' => $this->pestanas(),
        ]);
    }
}
