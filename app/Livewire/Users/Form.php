<?php

namespace App\Livewire\Users;

use App\Models\Project;
use App\Models\User;
use App\Services\Correo\DiagnosticoDeCorreo;
use App\Support\CorreoDeUsuario;
use App\Support\CuentaProtegida;
use App\Support\PermisosDelSistema;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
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

    /**
     * Solo para dibujar el formulario: se está editando la cuenta Super Admin
     * (fase 6.7.1.1). guardar() no confía en este valor —viene del
     * navegador— y vuelve a preguntarle a la base.
     */
    public bool $protegida = false;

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
            // «super-admin» no se asigna desde el portal (fase 6.7.1.1): solo desde consola.
            'rol' => ['required', Rule::exists('roles', 'name'), Rule::notIn(PermisosDelSistema::ROLES_OCULTOS)],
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
        $this->protegida = $usuario->esSuperAdmin();
        $this->rol = $usuario->getRoleNames()->reject(fn ($r) => in_array($r, PermisosDelSistema::ROLES_OCULTOS, true))->first() ?? 'creador';
        $this->proyectos = $usuario->projects->pluck('id')->all();
        $this->abierto = true;
    }

    /**
     * La cuenta Super Admin editándose a sí misma (la única que puede, por
     * UserPolicy): solo nombre y correo. El rol, los proyectos y la
     * contraseña no se cambian desde aquí; la contraseña se cambia en Perfil.
     */
    private function guardarCuentaProtegida(User $usuario): void
    {
        $this->email = CorreoDeUsuario::normalizar($this->email); // Fase 8.0.3 (T-62)
        $datos = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($usuario->id)],
        ]);

        $usuario->forceFill(['name' => $datos['name'], 'email' => $datos['email']])->save();

        $this->abierto = false;
        $this->dispatch('refreshDatatable');
        $this->notification()->success('Usuario actualizado', $usuario->name);
        $this->limpiar();
    }

    public function guardar(): void
    {
        $usuario = $this->userId ? User::findOrFail($this->userId) : null;
        $this->authorize($usuario ? 'update' : 'create', $usuario ?? User::class);

        if ($usuario?->esSuperAdmin()) {
            $this->guardarCuentaProtegida($usuario);

            return;
        }

        // Fase 8.0.3 (T-62): se valida (unicidad incluida) y se guarda normalizado.
        $this->email = CorreoDeUsuario::normalizar($this->email);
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

        /*
         * Contraseña provisional (fase 6.7.1.1): la que un administrador teclea
         * para otra persona —al darla de alta sin invitación o al cambiársela—
         * la conoce alguien más, así que se cambia en el primer acceso. La
         * invitación por correo no: ahí la persona elige la suya.
         */
        $provisional = filled($datos['password']) && ! ($usuario && $usuario->is(auth()->user()));

        DB::transaction(function () use (&$usuario, $atributos, $datos, $provisional) {
            /*
             * T-51: ninguna edición deja el sistema sin administradores. Con
             * Super Admin no puede pasar (también es admin y no se edita aquí);
             * sin ella, la última cuenta de administrador conserva su rol.
             * serializar() hace que dos ediciones simultáneas no se adelanten.
             */
            if ($usuario && $datos['rol'] !== PermisosDelSistema::ROL_TOTAL) {
                CuentaProtegida::serializar();

                if (CuentaProtegida::quedariaSinAdministradores($usuario)) {
                    throw ValidationException::withMessages([
                        'rol' => 'Es la única cuenta de administrador: si cambia de rol, nadie podría administrar el portal. Da primero el rol de administrador a otra persona.',
                    ]);
                }
            }

            $usuario = User::updateOrCreate(['id' => $this->userId], $atributos);

            if ($provisional) {
                $usuario->marcarPasswordProvisional()->save();
            }

            $usuario->syncRoles([$datos['rol']]);

            // El administrador ve todos los proyectos; no hace falta asignarlos.
            $usuario->projects()->sync($datos['rol'] === 'admin' ? [] : ($datos['proyectos'] ?? []));
        });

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
            /*
             * Fase 6.7.3.1 (T-55): el mensaje del transporte lleva el usuario
             * SMTP (y a veces la credencial en base64). Al aviso y al
             * registro solo va el diagnóstico estructurado.
             */
            if (! DiagnosticoDeCorreo::esDeCorreo($error)) {
                report($error);

                return 'No se pudo enviar la invitación.';
            }

            $diagnostico = DiagnosticoDeCorreo::registrar($error, 'invitacion');

            return $diagnostico['recomendacion'].($diagnostico['codigo'] ? ' (Código SMTP '.$diagnostico['codigo'].'.)' : '');
        }
    }

    public function limpiar(): void
    {
        $this->reset(['userId', 'name', 'email', 'password', 'proyectos', 'invitar', 'protegida']);
        $this->rol = 'creador';
        $this->resetValidation();
    }

    public function render()
    {
        return view('livewire.users.form', [
            'roles' => Role::whereNotIn('name', PermisosDelSistema::ROLES_OCULTOS)->orderBy('name')->get(['id', 'name'])
                // Solo textos de presentación (fase 6.7.1, T-50): los roles que se
                // crean en Roles y permisos salen con su nombre, en vez de repetir
                // «Creador de contenido». Los valores (id) y las reglas no cambian.
                ->map(fn (Role $r) => [
                    'id' => $r->name,
                    'name' => match ($r->name) {
                        'admin' => 'Administrador',
                        'creador' => 'Creador de contenido',
                        default => Str::ucfirst(str_replace('-', ' ', $r->name)),
                    },
                    'description' => match ($r->name) {
                        'admin' => 'Acceso total: clientes, proyectos, usuarios y configuración.',
                        'creador' => 'Edita y construye el contenido de todos los proyectos, según sus permisos.',
                        default => 'Rol personalizado: lo que puede hacer se define en Roles y permisos.',
                    },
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
