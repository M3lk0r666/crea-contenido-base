<?php

namespace App\Livewire\Roles;

use App\Models\User;
use App\Support\CuentaProtegida;
use App\Support\PermisosDelSistema;
use Illuminate\Support\Str;
use Livewire\Component;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use WireUi\Traits\WireUiActions;

/**
 * Qué puede hacer cada rol. Cada casilla es un permiso que las políticas
 * consultan de verdad: al quitarlo, la acción deja de estar disponible.
 *
 * El rol "admin" no se edita aquí. Puede todo por diseño (Gate::before), y
 * dejarlo editable permitiría que un administrador se cerrara la puerta.
 */
class Permissions extends Component
{
    use WireUiActions;

    public string $rol = '';

    /** @var array<int, string> */
    public array $permisos = [];

    /** @var array<int, string> Lo que está guardado, para avisar de cambios pendientes. */
    public array $originales = [];

    /** El formulario de un rol nuevo, abierto o cerrado. */
    public bool $creando = false;

    public string $nombreNuevo = '';

    /**
     * De dónde salen los permisos del rol nuevo: «_consulta», «_blanco» o el
     * nombre de un rol que se copia.
     *
     * Los dos primeros empiezan con guion bajo porque Str::slug nunca lo deja
     * al principio: así ningún rol que alguien llame «consulta» los pisa.
     */
    public string $partirDe = '_consulta';

    /**
     * Los roles del sistema viven en el guard «web». «super-admin» queda
     * fuera (fase 6.7.1.1): esta pantalla no lo muestra, no lo carga, no le
     * guarda permisos y no lo elimina, aunque alguien mande su nombre en una
     * petición hecha a mano.
     */
    private static function consulta()
    {
        return Role::where('guard_name', 'web')
            ->whereNotIn('name', PermisosDelSistema::ROLES_OCULTOS);
    }

    public function mount(): void
    {
        $this->authorize('administrar-sistema');

        $this->rol = $this->primerRol();

        $this->cargar();
    }

    /** El primero que no es el administrador: es el que se puede editar. */
    private function primerRol(): string
    {
        return self::consulta()
            ->where('name', '!=', PermisosDelSistema::ROL_TOTAL)
            ->orderBy('name')
            ->value('name') ?? PermisosDelSistema::ROL_TOTAL;
    }

    public function updatedRol(): void
    {
        $this->cargar();
    }

    private function cargar(): void
    {
        $rol = self::consulta()->where('name', $this->rol)->first();

        $this->permisos = $this->soloLectura()
            ? PermisosDelSistema::todos()
            : ($rol?->permissions->pluck('name')->all() ?? []);

        $this->originales = $this->permisos;
    }

    /** ¿Hay casillas cambiadas que todavía no se guardan? */
    public function hayCambios(): bool
    {
        $a = $this->permisos;
        $b = $this->originales;
        sort($a);
        sort($b);

        return $a !== $b;
    }

    public function soloLectura(): bool
    {
        return $this->rol === PermisosDelSistema::ROL_TOTAL;
    }

    /** Marca o desmarca de un golpe toda la fila de un módulo. */
    public function alternarModulo(string $modulo): void
    {
        if ($this->soloLectura()) {
            return;
        }

        $delModulo = array_map(fn ($accion) => "{$modulo}.{$accion}", array_keys(PermisosDelSistema::ACCIONES));
        $completo = empty(array_diff($delModulo, $this->permisos));

        $this->permisos = $completo
            ? array_values(array_diff($this->permisos, $delModulo))
            : array_values(array_unique(array_merge($this->permisos, $delModulo)));
    }

    public function guardar(): void
    {
        $this->authorize('administrar-sistema');

        if ($this->soloLectura()) {
            $this->notification()->error(
                'El administrador no se modifica',
                'Este rol puede todo por diseño; si se le pudiera quitar algo, un administrador podría dejarse fuera.'
            );

            return;
        }

        $rol = self::consulta()->where('name', $this->rol)->firstOrFail();

        // Solo se guarda lo que existe en el catálogo.
        $validos = array_values(array_intersect($this->permisos, PermisosDelSistema::todos()));

        $rol->syncPermissions($validos);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->permisos = $validos;
        $this->originales = $validos;

        $this->notification()->success(
            'Permisos guardados',
            'El rol «'.$this->rol.'» tiene ahora '.count($validos).' permisos.'
        );
    }

    public function restablecer(): void
    {
        $this->authorize('administrar-sistema');

        if ($this->soloLectura()) {
            return;
        }

        $this->permisos = PermisosDelSistema::porOmision($this->rol);

        $this->notification()->info(
            'Valores sugeridos',
            'Revisa la pantalla y presiona Guardar para aplicarlos.'
        );
    }

    public function abrirNuevo(): void
    {
        $this->authorize('administrar-sistema');

        $this->resetValidation();
        $this->nombreNuevo = '';
        $this->partirDe = '_consulta';
        $this->creando = true;
    }

    public function cancelarNuevo(): void
    {
        $this->creando = false;
        $this->resetValidation();
    }

    public function crear(): void
    {
        $this->authorize('administrar-sistema');

        $this->validate(
            ['nombreNuevo' => ['required', 'string', 'max:40']],
            [],
            ['nombreNuevo' => 'nombre'],
        );

        // Se guarda «revisor-de-contenido» y no «Revisor de contenido»: este
        // nombre es el que consultan hasRole() y las políticas.
        $nombre = Str::slug($this->nombreNuevo);

        if ($nombre === '') {
            $this->addError('nombreNuevo', 'El nombre necesita al menos una letra o un número.');

            return;
        }

        // Nombres reservados por el sistema, existan o no todavía en la base:
        // un rol «super-admin» creado aquí daría la cuenta protegida a quien
        // se le asignara (fase 6.7.1.1).
        if (in_array($nombre, PermisosDelSistema::ROLES_SEMBRADOS, true)) {
            $this->addError('nombreNuevo', 'El nombre «'.$nombre.'» está reservado por el sistema.');

            return;
        }

        if (self::consulta()->where('name', $nombre)->exists()) {
            $this->addError('nombreNuevo', 'Ya hay un rol que se llama «'.$nombre.'».');

            return;
        }

        $rol = Role::create(['name' => $nombre, 'guard_name' => 'web']);
        $rol->syncPermissions($this->permisosDePartida());
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->creando = false;
        $this->nombreNuevo = '';
        $this->rol = $nombre;
        $this->cargar();

        $this->notification()->success(
            'Rol creado',
            'Revisa las casillas de «'.$nombre.'» y guarda. Todavía no lo tiene nadie.'
        );
    }

    /**
     * Con qué permisos arranca un rol nuevo.
     *
     * @return array<int, string>
     */
    private function permisosDePartida(): array
    {
        return match ($this->partirDe) {
            '_blanco' => [],
            '_consulta' => PermisosDelSistema::porOmision('consulta'),
            default => self::consulta()->where('name', $this->partirDe)->first()
                ?->permissions->pluck('name')->all() ?? [],
        };
    }

    public function sePuedeBorrar(): bool
    {
        return ! in_array($this->rol, PermisosDelSistema::ROLES_SEMBRADOS, true);
    }

    public function confirmarEliminacion(): void
    {
        $this->authorize('administrar-sistema');

        if (! $this->sePuedeBorrar()) {
            return;
        }

        // Confirmación destructiva con el criterio de R-39 (icono de error y botón «negative»).
        $this->dialog()->confirm([
            'title' => '¿Eliminar el rol «'.Str::ucfirst(str_replace('-', ' ', $this->rol)).'»?',
            'description' => 'Los permisos de este rol se pierden. No se puede deshacer.',
            'icon' => 'error',
            'accept' => ['label' => 'Sí, eliminar', 'method' => 'eliminar', 'color' => 'negative'],
            'reject' => ['label' => 'Cancelar'],
        ]);
    }

    public function eliminar(): void
    {
        $this->authorize('administrar-sistema');

        if (! $this->sePuedeBorrar()) {
            $this->notification()->error(
                'Este rol no se elimina',
                'El sistema lo da por existente: el alta de usuarios y los permisos de arranque lo usan.'
            );

            return;
        }

        $personas = User::role($this->rol)->count();

        if ($personas > 0) {
            $this->notification()->error(
                'Todavía hay quien lo tiene',
                $personas.' '.($personas === 1 ? 'persona lo tiene' : 'personas lo tienen')
                    .'. Cámbiales el rol antes de eliminarlo.'
            );

            return;
        }

        $borrado = $this->rol;

        self::consulta()->where('name', $borrado)->first()?->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->rol = $this->primerRol();
        $this->cargar();

        $this->notification()->success('Rol eliminado', 'Se quitó «'.$borrado.'».');
    }

    public function render()
    {
        return view('livewire.roles.permissions', [
            'roles' => self::consulta()->orderBy('name')->pluck('name', 'name')->all(),
            // Por rol y no con withCount('users'): la relación de Spatie depende del
            // guard de la petición y falla al dibujar la página completa.
            'personasPorRol' => self::consulta()->pluck('name')
                ->mapWithKeys(fn (string $nombre) => [$nombre => User::role($nombre)->count()])->all(),
            // Copiar del administrador daría un rol que lo puede todo sin ser
            // administrador: más confuso que útil, así que no se ofrece.
            'rolesCopiables' => self::consulta()
                ->where('name', '!=', PermisosDelSistema::ROL_TOTAL)
                ->orderBy('name')->pluck('name')->all(),
            // Solo para mostrarla (fase 6.7.2): la cuenta protegida no es un rol
            // elegible ni entra en la matriz; esto no cambia ninguna autorización.
            'cuentaProtegida' => User::query()
                ->where('cuenta_protegida', true)
                ->orWhereHas('roles', fn ($q) => $q->where('name', CuentaProtegida::ROL))
                ->first(['id', 'name', 'email']),
            'modulos' => PermisosDelSistema::MODULOS,
            'acciones' => PermisosDelSistema::ACCIONES,
            'especiales' => PermisosDelSistema::ESPECIALES,
        ]);
    }
}
