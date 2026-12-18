<?php

namespace App\Http\Controllers\Auth;

use App\Actions\Fortify\PasswordValidationRules;
use App\Http\Controllers\Controller;
use App\Support\CuentaProtegida;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

/**
 * «Establece tu contraseña»: el cambio obligatorio de una contraseña
 * provisional (fase 6.7.1.1).
 *
 * Pide la actual (la provisional), la nueva y su confirmación, con las
 * mismas reglas que Perfil (PasswordValidationRules), y no acepta repetir la
 * provisional. Al guardar retira el indicador, cierra todas las sesiones y
 * la cookie «recordarme» de la cuenta y pide entrar otra vez con la nueva.
 * Fortify y Jetstream no cambian: esta pantalla solo existe para quien tiene
 * una provisional (CambioDeContrasenaObligatorio).
 */
class EstablecerContrasenaController extends Controller
{
    use PasswordValidationRules;

    public function mostrar(Request $request): View|RedirectResponse
    {
        if (! $request->user()->debeCambiarPassword()) {
            return redirect(config('fortify.home'));
        }

        return view('auth.establecer-contrasena');
    }

    public function actualizar(Request $request): RedirectResponse
    {
        $usuario = $request->user();

        if (! $usuario->debeCambiarPassword()) {
            return redirect(config('fortify.home'));
        }

        Validator::make($request->only('current_password', 'password', 'password_confirmation'), [
            'current_password' => ['required', 'string', 'current_password:web'],
            'password' => $this->passwordRules(),
        ], [
            'current_password.required' => 'Escribe tu contraseña actual (la provisional).',
            'current_password.current_password' => 'La contraseña actual no es correcta.',
            'password.required' => 'Escribe tu nueva contraseña.',
            'password.confirmed' => 'La confirmación no coincide con la nueva contraseña.',
        ], [
            'current_password' => 'contraseña actual',
            'password' => 'nueva contraseña',
        ])->after(function ($validador) use ($request, $usuario) {
            if (filled($request->input('password')) && Hash::check((string) $request->input('password'), $usuario->password)) {
                $validador->errors()->add('password', 'La nueva contraseña no puede ser la provisional. Elige una distinta.');
            }
        })->validate();

        DB::transaction(function () use ($usuario, $request) {
            $usuario->forceFill(['password' => (string) $request->input('password')]) // cast «hashed»
                ->retirarPasswordProvisional();

            CuentaProtegida::invalidarAccesos($usuario);
            $usuario->save();
        });

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')
            ->with('status', 'Tu contraseña quedó actualizada. Inicia sesión con la nueva.');
    }
}
