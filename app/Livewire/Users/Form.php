<?php

namespace App\Livewire\Users;

use App\Models\Project;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\On;
use Livewire\Component;
use Spatie\Permission\Models\Role;
use WireUi\Traits\WireUiActions;

class Form extends Component
{
    use WireUiActions;

    public bool $abierto = false;

    public ?int $userId = null;

    public string $name = '';

    public string $email = '';

    public string $password = '';

    /**
     * Al dar de alta: mandar un enlace para que la persona elija su
     * contraseña, en vez de ponerle una aquí.
     *
     * Es lo normal. Teclear una contraseña sigue estando disponible para
     * cuando no hay correo a la mano o hay que entregar el acceso en
     * persona.
     */
    public bool $invitar = true;

    public string $rol = 'creador';

    /** @var array<int, int> */
    public array $proyectos = [];

    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required', 'email', 'max:255',
                Rule::unique('users', 'email')->ignore($this->userId),
            ],
            /*
             * Obligatoria solo si se está creando y no se va a invitar. Al
             * editar nunca lo es: en blanco significa «déjala como está».
             */
            'password' => [
                ($this->userId || $this->invitar) ? 'nullable' : 'required',
                'string', 'min:8',
            ],
            'invitar' => ['boolean'],
            'rol' => ['required', Rule::exists('roles', 'name')],
            'proyectos' => ['array'],
            'proyectos.*' => ['exists:projects,id'],
        ];
    }

    protected function validationAttributes(): array
    {
        return [
            'name' => 'nombre',
            'email' => 'correo',
            'password' => 'contraseña',
            'invitar' => 'invitación',
            'rol' => 'rol',
            'proyectos' => 'proyectos',
        ];
    }

    #[On('usuario-crear')]
    public function crear(): void
    {
        $this->authorize('create', User::class);
        $this->limpiar();
        $this->abierto = true;
    }

    #[On('usuario-editar')]
    public function editar(int $id): void
    {
        $usuario = User::with('projects')->findOrFail($id);
        $this->authorize('update', $usuario);

        $this->limpiar();
        $this->userId = $usuario->id;
        $this->name = $usuario->name;
        $this->email = $usuario->email;
        $this->rol = $usuario->getRoleNames()->first() ?? 'creador';
        $this->proyectos = $usuario->projects->pluck('id')->all();
        $this->abierto = true;
    }

    public function guardar(): void
    {
        $usuario = $this->userId ? User::findOrFail($this->userId) : null;
        $this->authorize($usuario ? 'update' : 'create', $usuario ?? User::class);

        $datos = $this->validate();

        $atributos = [
            'name' => $datos['name'],
            'email' => $datos['email'],
        ];

        $esAlta = ! $usuario;
        $seInvita = $esAlta && $this->invitar;

        if (filled($datos['password'])) {
            $atributos['password'] = Hash::make($datos['password']);
        }

        if ($esAlta) {
            $atributos['email_verified_at'] = now();

            /*
             * Una cuenta recién invitada tiene que tener algo en el campo
             * de contraseña —la columna no admite nulo—, y ese algo no lo
             * sabe nadie: la persona entra por el enlace del correo.
             */
            if ($seInvita) {
                $atributos['password'] = Hash::make(Str::random(40));
            }
        }

        $usuario = User::updateOrCreate(['id' => $this->userId], $atributos);
        $usuario->syncRoles([$datos['rol']]);

        // El administrador ve todos los proyectos; no hace falta asignarlos.
        $usuario->projects()->sync($datos['rol'] === 'admin' ? [] : ($datos['proyectos'] ?? []));

        $falloElCorreo = $seInvita ? $this->invitar($usuario) : null;

        $this->abierto = false;
        $this->dispatch('refreshDatatable');

        if ($falloElCorreo) {
            /*
             * La cuenta quedó creada: deshacerla sería peor, porque el
             * administrador tendría que capturarla otra vez. Lo que hace
             * falta es que sepa que el correo no salió y por qué.
             */
            $this->notification()->error(
                'Usuario creado, pero la invitación no salió',
                $falloElCorreo.' Puede entrar con «olvidé mi contraseña».'
            );
        } else {
            $this->notification()->success(
                $this->userId ? 'Usuario actualizado' : 'Usuario creado',
                $seInvita ? "Se envió la invitación a {$usuario->email}." : $usuario->name
            );
        }

        $this->limpiar();
    }

    /** @return string|null el motivo, si el correo no pudo salir */
    private function invitar(User $usuario): ?string
    {
        try {
            $usuario->enviarInvitacion();

            return null;
        } catch (\Throwable $error) {
            report($error);

            return $error->getMessage();
        }
    }

    public function limpiar(): void
    {
        $this->reset(['userId', 'name', 'email', 'password', 'proyectos', 'invitar']);
        $this->rol = 'creador';
        $this->resetValidation();
    }

    public function render()
    {
        return view('livewire.users.form', [
            'roles' => Role::orderBy('name')->get(['id', 'name'])
                ->map(fn (Role $r) => [
                    'id' => $r->name,
                    'name' => $r->name === 'admin' ? 'Administrador' : 'Creador de contenido',
                    'description' => $r->name === 'admin'
                        ? 'Acceso total: clientes, proyectos, temas y usuarios.'
                        : 'Edita y construye el contenido de los proyectos que se le asignen.',
                ])->all(),
            'listaProyectos' => Project::with('client')->orderBy('name')->get()
                ->map(fn (Project $p) => [
                    'id' => $p->id,
                    'name' => $p->name,
                    'description' => $p->client->name,
                ])->all(),
        ]);
    }
}
