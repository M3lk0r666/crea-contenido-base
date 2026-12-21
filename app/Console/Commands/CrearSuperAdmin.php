<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Support\CuentaProtegida;
use App\Support\PermisosDelSistema;
use Illuminate\Console\Command;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Crea la cuenta Super Admin de la instalación (fase 6.7.1.1).
 *
 * Es la única manera de crearla: el portal no ofrece ese rol. Pide nombre y
 * correo, genera una contraseña provisional aleatoria, la muestra **una sola
 * vez** y guarda solo su hash; la cuenta queda obligada a cambiarla en el
 * primer acceso y la provisional vence en 72 horas.
 *
 * Con --promover=<correo> convierte en Super Admin a un administrador que ya
 * existe, conservando su contraseña y sus datos (instalaciones que ya están
 * en uso). Nunca elige a nadie por su cuenta.
 *
 * Si ya hay una cuenta Super Admin, no hace nada: no sobrescribe ni duplica.
 */
class CrearSuperAdmin extends Command
{
    protected $signature = 'user:super-admin
        {--promover= : Correo de un administrador existente que pasará a ser la cuenta Super Admin}';

    protected $description = 'Crea la cuenta Super Admin protegida (solo una por instalación)';

    public function handle(): int
    {
        if (! $this->input->isInteractive()) {
            $this->components->error('Este comando pide datos y muestra la contraseña provisional en pantalla: ejecútalo en una terminal interactiva.');

            return self::FAILURE;
        }

        if (! $this->rolesListos()) {
            return self::FAILURE;
        }

        if (CuentaProtegida::existe()) {
            $this->components->error('Esta instalación ya tiene una cuenta '.CuentaProtegida::NOMBRE.'. No se creó otra ni se cambió la existente.');
            $this->line('  Si se perdió su contraseña: php artisan user:password <correo>');

            return self::FAILURE;
        }

        return $this->option('promover') !== null
            ? $this->promover((string) $this->option('promover'))
            : $this->crear();
    }

    private function rolesListos(): bool
    {
        $faltan = collect([PermisosDelSistema::ROL_TOTAL, CuentaProtegida::ROL])
            ->reject(fn ($rol) => Role::where('name', $rol)->where('guard_name', 'web')->exists());

        if ($faltan->isNotEmpty()) {
            $this->components->error('Faltan los roles '.$faltan->implode(', ').'. Siembra primero los roles y permisos:');
            $this->line('  php artisan db:seed --class=RolesSeeder --force');

            return false;
        }

        return true;
    }

    private function crear(): int
    {
        $this->components->info('Cuenta '.CuentaProtegida::NOMBRE.' de esta instalación');

        $nombre = $this->preguntar('Nombre de la persona', ['required', 'string', 'max:255']);
        if ($nombre === null) {
            return self::FAILURE;
        }

        $correo = $this->preguntar('Correo electrónico (con él inicia sesión)', ['required', 'email', 'max:255', 'unique:users,email']);
        if ($correo === null) {
            return self::FAILURE;
        }

        if (! $this->confirm("¿Crear la cuenta {$this->etiqueta()} para {$nombre} <{$correo}>?", true)) {
            $this->components->warn('No se creó nada.');

            return self::FAILURE;
        }

        $provisional = CuentaProtegida::generarPasswordProvisional();
        $vence = now()->addHours(CuentaProtegida::HORAS_PROVISIONAL);

        try {
            DB::transaction(function () use ($nombre, $correo, $provisional, $vence) {
                CuentaProtegida::serializar();

                if (CuentaProtegida::existe()) {
                    throw new \RuntimeException('ya-existe');
                }

                $usuario = new User;
                $usuario->forceFill([
                    'name' => $nombre,
                    'email' => $correo,
                    'password' => $provisional, // el cast «hashed» guarda solo el hash
                    'email_verified_at' => now(),
                    'cuenta_protegida' => true,
                ])->marcarPasswordProvisional($vence)->save();

                $usuario->assignRole(PermisosDelSistema::ROL_TOTAL, CuentaProtegida::ROL);
            });
        } catch (\RuntimeException|QueryException $error) {
            // Otro proceso la creó al mismo tiempo (o el índice único lo impidió).
            $this->components->error('Mientras tanto se creó otra cuenta '.CuentaProtegida::NOMBRE.' (o el correo ya está en uso). No se creó esta.');

            return self::FAILURE;
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->newLine();
        $this->components->info("Cuenta {$this->etiqueta()} creada para {$correo}.");
        $this->line('  Contraseña provisional (se muestra <options=bold>solo esta vez</>; no se guarda en ningún archivo):');
        $this->newLine();
        $this->line('      <fg=yellow;options=bold>'.$provisional.'</>');
        $this->newLine();
        $this->line('  · Vence el '.$vence->format('d/m/Y H:i').' ('.CuentaProtegida::HORAS_PROVISIONAL.' horas).');
        $this->line('  · Al iniciar sesión se pedirá elegir una contraseña definitiva.');
        $this->line('  · Si vence o se pierde: php artisan user:password '.$correo);
        $this->line('  · Entrar: '.rtrim((string) config('app.url'), '/').'/login');

        return self::SUCCESS;
    }

    private function promover(string $correo): int
    {
        $usuario = User::where('email', \App\Support\CorreoDeUsuario::normalizar($correo))->first();

        if (! $usuario) {
            $this->components->error("No existe ninguna cuenta con el correo {$correo}. No se creó ninguna.");

            return self::FAILURE;
        }

        if (! $usuario->hasRole(PermisosDelSistema::ROL_TOTAL)) {
            $this->components->error("{$correo} no es administrador. Solo un administrador puede pasar a ser la cuenta {$this->etiqueta()}.");

            return self::FAILURE;
        }

        $this->line("  {$usuario->name} <{$usuario->email}> pasará a ser la cuenta {$this->etiqueta()}:");
        $this->line('  conserva su contraseña, sus datos y su acceso; nadie podrá eliminarla ni cambiarle el rol desde el portal.');

        if (! $this->confirm('¿Continuar?', false)) {
            $this->components->warn('No se cambió nada.');

            return self::FAILURE;
        }

        try {
            DB::transaction(function () use ($usuario) {
                CuentaProtegida::serializar();

                if (CuentaProtegida::existe()) {
                    throw new \RuntimeException('ya-existe');
                }

                $usuario->forceFill(['cuenta_protegida' => true])->save();
                $usuario->assignRole(CuentaProtegida::ROL);
            });
        } catch (\RuntimeException|QueryException $error) {
            $this->components->error('Mientras tanto se creó otra cuenta '.CuentaProtegida::NOMBRE.'. No se cambió nada.');

            return self::FAILURE;
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->components->info("{$correo} es ahora la cuenta {$this->etiqueta()}. Su contraseña no cambió.");

        return self::SUCCESS;
    }

    /** Pregunta hasta 3 veces; null si no se obtuvo un valor válido. */
    private function preguntar(string $pregunta, array $reglas): ?string
    {
        for ($intento = 1; $intento <= 3; $intento++) {
            $valor = trim((string) $this->ask($pregunta));
            if (in_array('email', $reglas, true)) {
                $valor = (string) \App\Support\CorreoDeUsuario::normalizar($valor); // Fase 8.0.3 (T-62)
            }
            $validador = Validator::make(['valor' => $valor], ['valor' => $reglas], [
                'valor.required' => 'Es obligatorio.',
                'valor.email' => 'No es un correo válido.',
                'valor.unique' => 'Ya hay una cuenta con ese correo.',
                'valor.max' => 'Es demasiado largo.',
            ]);

            if ($validador->passes()) {
                return $valor;
            }

            $this->components->error($validador->errors()->first('valor'));
        }

        $this->components->error('No se creó nada.');

        return null;
    }

    private function etiqueta(): string
    {
        return CuentaProtegida::NOMBRE;
    }
}
