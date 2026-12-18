<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Contraseña provisional (fase 6.7.1.1).
 *
 * Va en el grupo «web», así que alcanza a todas las rutas con sesión: las
 * del panel, Perfil (Jetstream) y las peticiones de Livewire
 * (/livewire/update). Mientras la contraseña de la persona sea provisional,
 * solo deja establecer la nueva y cerrar sesión:
 *
 * - una página (GET) lleva a «Establece tu contraseña»;
 * - cualquier otra petición (Livewire, formularios, JSON) responde 403.
 *
 * Una provisional vencida no sirve ni para eso: se cierra la sesión y se
 * vuelve al inicio de sesión con el aviso de pedir una nueva.
 */
class CambioDeContrasenaObligatorio
{
    /** Lo único que se puede hacer con una contraseña provisional. */
    private const PERMITIDAS = ['password.provisional', 'password.provisional.actualizar', 'logout'];

    public function handle(Request $request, Closure $next): Response
    {
        $usuario = $request->user();

        if (! $usuario || ! $usuario->debeCambiarPassword()) {
            return $next($request);
        }

        if ($usuario->passwordProvisionalVencida()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            $aviso = 'Tu contraseña provisional venció. Pide una nueva a quien administra el portal.';

            return $this->esPeticionDePagina($request)
                ? redirect()->route('login')->withErrors(['email' => $aviso])
                : response($aviso, 403);
        }

        if ($request->routeIs(...self::PERMITIDAS)) {
            return $next($request);
        }

        if (! $this->esPeticionDePagina($request)) {
            abort(403, 'Antes de seguir, establece tu contraseña.');
        }

        return redirect()->route('password.provisional');
    }

    private function esPeticionDePagina(Request $request): bool
    {
        return $request->isMethod('GET')
            && ! $request->expectsJson()
            && ! $request->hasHeader('X-Livewire');
    }
}
