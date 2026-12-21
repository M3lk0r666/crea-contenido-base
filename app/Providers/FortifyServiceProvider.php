<?php

namespace App\Providers;

use App\Actions\Fortify\CreateNewUser;
use App\Actions\Fortify\ResetUserPassword;
use App\Actions\Fortify\UpdateUserPassword;
use App\Actions\Fortify\UpdateUserProfileInformation;
use App\Http\Responses\BloqueoDeInicioDeSesion;
use App\Http\Responses\RespuestaNeutraDeRecuperacion;
use App\Http\Responses\RestablecimientoFallido;
use App\Support\ClavesDeLimitador;
use App\Support\ContadorDeFallosDeInicio;
use App\Support\InicioDeSesion;
use App\Support\RecuperacionDeContrasena;
use Illuminate\Auth\Events\Login;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Laravel\Fortify\Actions\AttemptToAuthenticate;
use Laravel\Fortify\Actions\CanonicalizeUsername;
use Laravel\Fortify\Actions\EnsureLoginIsNotThrottled;
use Laravel\Fortify\Actions\PrepareAuthenticatedSession;
use Laravel\Fortify\Actions\RedirectIfTwoFactorAuthenticatable;
use Laravel\Fortify\Contracts\LockoutResponse;
use Laravel\Fortify\Contracts\RedirectsIfTwoFactorAuthenticatable;
use Laravel\Fortify\Events\TwoFactorAuthenticationChallenged;
use Laravel\Fortify\Features;
use Laravel\Fortify\LoginRateLimiter;
use Laravel\Fortify\Contracts\FailedPasswordResetLinkRequestResponse;
use Laravel\Fortify\Contracts\FailedPasswordResetResponse;
use Laravel\Fortify\Contracts\SuccessfulPasswordResetLinkRequestResponse;
use Laravel\Fortify\Fortify;

class FortifyServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Fase 6.7.5.1 (T-60a): la misma respuesta neutra para el resultado
        // «enviado» y para «sin cuenta» o «espera», también si respondiera el
        // controlador original de Fortify.
        $this->app->bind(SuccessfulPasswordResetLinkRequestResponse::class, RespuestaNeutraDeRecuperacion::class);
        $this->app->bind(FailedPasswordResetLinkRequestResponse::class, RespuestaNeutraDeRecuperacion::class);
        // Fase 8.0.3 (H-8.0.3-03): restablecer con un enlace que no sirve responde igual exista o no la cuenta.
        $this->app->bind(FailedPasswordResetResponse::class, RestablecimientoFallido::class);
        // H-8.0.3-05: «throttle:login» con admisión atómica (los demás limitadores, como en Laravel).
        $this->app->bind(\Illuminate\Routing\Middleware\ThrottleRequests::class, \App\Http\Middleware\LimiteDeSolicitudesAtomico::class);
        // H-8.0.3-06: restablecer con el correo normalizado (igual que al guardar las cuentas, T-62).
        $this->app->bind(\Laravel\Fortify\Http\Controllers\NewPasswordController::class, \App\Http\Controllers\RestablecerContrasena::class);

        // Fase 8.0.3 (T-69, T-70): el contador de fallos de Fortify, con clave HMAC,
        // y su bloqueo con la misma respuesta que el límite de solicitudes.
        $this->app->singleton(ContadorDeFallosDeInicio::class);
        $this->app->bind(LoginRateLimiter::class, ContadorDeFallosDeInicio::class);
        $this->app->bind(LockoutResponse::class, BloqueoDeInicioDeSesion::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Fortify::createUsersUsing(CreateNewUser::class);
        Fortify::updateUserProfileInformationUsing(UpdateUserProfileInformation::class);
        Fortify::updateUserPasswordsUsing(UpdateUserPassword::class);
        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);
        Fortify::redirectUserForTwoFactorAuthenticationUsing(RedirectIfTwoFactorAuthenticatable::class);

        /*
         * Fase 8.0.3 (T-69, T-70). Inicio de sesión con dos controles
         * independientes (App\Support\InicioDeSesion):
         *  1. «login»: límite de solicitudes, 5 por minuto por correo + IP, también
         *     las correctas; no se reinicia al entrar.
         *  2. Contador de fallos (ContadorDeFallosDeInicio): EnsureLoginIsNotThrottled
         *     va explícito en el pipeline (Fortify lo quita cuando hay limitador de
         *     ruta). Se reinicia al completar la autenticación: sin dos pasos,
         *     PrepareAuthenticatedSession; con dos pasos, al iniciar la sesión tras
         *     el segundo factor o un código de recuperación (evento Login).
         * Las claves son HMAC por propósito (ClavesDeLimitador), sin correo ni IP.
         */
        RateLimiter::for('login', function (Request $request) {
            return Limit::perMinute(5)
                ->by(ClavesDeLimitador::correoEIp('login-solicitudes', $request->input(Fortify::username()), $request->ip()))
                ->response(fn (Request $request, array $headers) => InicioDeSesion::respuestaDeBloqueo($request, (int) ($headers['Retry-After'] ?? 60)));
        });

        Fortify::authenticateThrough(fn (Request $request) => array_filter([
            // H-8.0.3-05: consulta, validación y suma/reinicio del contador de fallos bajo un bloqueo de su clave.
            \App\Actions\Fortify\ProtegerContadorDeFallos::class,
            EnsureLoginIsNotThrottled::class,
            config('fortify.lowercase_usernames') ? CanonicalizeUsername::class : null,
            Features::enabled(Features::twoFactorAuthentication()) ? RedirectsIfTwoFactorAuthenticatable::class : null,
            AttemptToAuthenticate::class,
            PrepareAuthenticatedSession::class,
        ]));

        Event::listen(TwoFactorAuthenticationChallenged::class, fn () => InicioDeSesion::recordarContadorPendiente(request()));
        Event::listen(Login::class, fn () => InicioDeSesion::reiniciarTrasDosPasos(request()));

        /*
         * Fase 6.7.5.1 (T-60b). Recuperación: 5 por minuto por IP y 3 cada 15
         * minutos por correo (identificador derivado con HMAC, igual para
         * correos con y sin cuenta). Restablecimiento: 10 por minuto por IP.
         * Fase 8.0.3 (T-70): las claves por IP también son HMAC, cada una con su
         * propósito (antes «ip|<IP>», legible).
         * Se aplican antes de buscar la cuenta, así que no dependen de que
         * exista. Login y dos pasos conservan los suyos.
         */
        RateLimiter::for('recuperar-contrasena', function (Request $request) {
            $responder = fn (Request $request, array $headers) => $this->limiteAlcanzado($request, $headers, 'auth.forgot-password');

            return [
                Limit::perMinute(5)->by(ClavesDeLimitador::clave('recuperar-ip', ClavesDeLimitador::ip($request->ip())))->response($responder),
                Limit::perMinutes(15, 3)->by('correo|'.RecuperacionDeContrasena::claveDeCorreo($request->input(Fortify::email())))->response($responder),
            ];
        });

        RateLimiter::for('restablecer-contrasena', function (Request $request) {
            return Limit::perMinute(10)->by(ClavesDeLimitador::clave('restablecer-ip', ClavesDeLimitador::ip($request->ip())))
                ->response(fn (Request $request, array $headers) => $this->limiteAlcanzado($request, $headers, 'auth.reset-password'));
        });

        RateLimiter::for('two-factor', function (Request $request) {
            return Limit::perMinute(5)->by($request->session()->get('login.id'));
        });

        RateLimiter::for('passkeys', function (Request $request) {
            $credentialId = $request->input('credential.id');

            return Limit::perMinute(10)->by(
                ($credentialId ?: $request->session()->getId()).'|'.$request->ip()
            );
        });
    }

    /**
     * Respuesta al pasar un límite de recuperación o restablecimiento: 429 con
     * Retry-After y la misma pantalla con un aviso claro. No dice nada de la
     * cuenta.
     */
    private function limiteAlcanzado(Request $request, array $headers, string $vista)
    {
        if ($request->expectsJson()) {
            return response()->json(['message' => RecuperacionDeContrasena::MENSAJE_LIMITE], 429, $headers);
        }

        return response()->view($vista, ['request' => $request, 'limiteAlcanzado' => true], 429, $headers);
    }
}
