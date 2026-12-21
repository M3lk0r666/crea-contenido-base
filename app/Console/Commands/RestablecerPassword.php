<?php

namespace App\Console\Commands;

use App\Actions\Fortify\PasswordValidationRules;
use App\Models\User;
use App\Support\CuentaProtegida;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

/**
 * Pone una contraseña provisional nueva desde consola (fase 6.7.1.1).
 *
 * Para cuando no hay correo (SMTP caído o sin configurar) o la cuenta Super
 * Admin perdió su contraseña. La contraseña nunca se pasa como argumento:
 * se genera (recomendado) o se teclea oculta dos veces. Queda como
 * provisional (cambio obligatorio en el siguiente acceso, vence en 72 h) y se
 * cierran las sesiones, la cookie «recordarme» y los enlaces de
 * restablecimiento pendientes. No cambia el rol, los permisos, los datos ni
 * la verificación en dos pasos, y no crea cuentas.
 */
class RestablecerPassword extends Command
{
    use PasswordValidationRules;

    protected $signature = 'user:password
        {correo : Correo de la cuenta}
        {--generar : Generar la contraseña provisional sin preguntar cómo}';

    protected $description = 'Pone una contraseña provisional a una cuenta existente, sin depender del correo';

    public function handle(): int
    {
        if (! $this->input->isInteractive()) {
            $this->components->error('Este comando pide o muestra la contraseña en pantalla: ejecútalo en una terminal interactiva.');

            return self::FAILURE;
        }

        $usuario = User::where('email', \App\Support\CorreoDeUsuario::normalizar((string) $this->argument('correo')))->first(); // T-62

        if (! $usuario) {
            $this->components->error('No existe ninguna cuenta con ese correo. No se creó ninguna.');

            return self::FAILURE;
        }

        $generar = $this->option('generar') || $this->choice(
            "Contraseña provisional para {$usuario->name} <{$usuario->email}>",
            ['generar' => 'Generarla (recomendado)', 'escribir' => 'Escribirla yo'],
            'generar',
        ) === 'generar';

        if ($generar) {
            $nueva = CuentaProtegida::generarPasswordProvisional();
        } else {
            $nueva = $this->secret('Contraseña provisional (no se ve al escribir)');
            $confirmacion = $this->secret('Repítela');

            $validador = Validator::make(
                ['password' => (string) $nueva, 'password_confirmation' => (string) $confirmacion],
                ['password' => $this->passwordRules()],
                ['password.confirmed' => 'Las dos contraseñas no coinciden.', 'password.required' => 'La contraseña es obligatoria.'],
            );

            if ($validador->fails()) {
                $this->components->error($validador->errors()->first('password').' No se cambió nada.');

                return self::FAILURE;
            }
        }

        $vence = now()->addHours(CuentaProtegida::HORAS_PROVISIONAL);

        $cerradas = DB::transaction(function () use ($usuario, $nueva, $vence) {
            $usuario->forceFill(['password' => $nueva]) // el cast «hashed» guarda solo el hash
                ->marcarPasswordProvisional($vence);

            $cerradas = CuentaProtegida::invalidarAccesos($usuario);
            $usuario->save();

            return $cerradas;
        });

        $this->newLine();
        $this->components->info("Contraseña provisional puesta a {$usuario->email}.");

        if ($generar) {
            $this->line('  Se muestra <options=bold>solo esta vez</>:');
            $this->newLine();
            $this->line('      <fg=yellow;options=bold>'.$nueva.'</>');
            $this->newLine();
        }

        $this->line('  · Vence el '.$vence->format('d/m/Y H:i').'. Al entrar se pedirá una contraseña definitiva.');
        $this->line('  · Sesiones cerradas: '.$cerradas.'. «Recordarme» y los enlaces de restablecimiento pendientes ya no sirven.');
        $this->line('  · El rol, los permisos y los datos de la cuenta no cambiaron.');

        if ($usuario->two_factor_confirmed_at) {
            $this->line('  · La verificación en dos pasos sigue activa: al entrar se pedirá su código o un código de recuperación.');
        }

        return self::SUCCESS;
    }
}
