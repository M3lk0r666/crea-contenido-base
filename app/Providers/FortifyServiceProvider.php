<?php

namespace App\Providers;

use App\Actions\Fortify\CreateNewUser;
use App\Actions\Fortify\ResetUserPassword;
use App\Actions\Fortify\UpdateUserPassword;
use App\Actions\Fortify\UpdateUserProfileInformation;
use App\Http\Responses\RespuestaNeutraDeRecuperacion;
use App\Support\RecuperacionDeContrasena;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Laravel\Fortify\Actions\RedirectIfTwoFactorAuthenticatable;
use Laravel\Fortify\Contracts\FailedPasswordResetLinkRequestResponse;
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

        RateLimiter::for('login', function (Request $request) {
            $throttleKey = Str::transliterate(Str::lower($request->input(Fortify::username())).'|'.$request->ip());

            return Limit::perMinute(5)->by($throttleKey);
        });

        /*
         * Fase 6.7.5.1 (T-60b). Recuperación: 5 por minuto por IP y 3 cada 15
         * minutos por correo (identificador derivado con HMAC, igual para
         * correos con y sin cuenta). Restablecimiento: 10 por minuto por IP.
         * Se aplican antes de buscar la cuenta, así que no dependen de que
         * exista. Login y dos pasos conservan los suyos.
         */
        RateLimiter::for('recuperar-contrasena', function (Request $request) {
            $responder = fn (Request $request, array $headers) => $this->limiteAlcanzado($request, $headers, 'auth.forgot-password');

            return [
                Limit::perMinute(5)->by('ip|'.$request->ip())->response($responder),
                Limit::perMinutes(15, 3)->by('correo|'.RecuperacionDeContrasena::claveDeCorreo($request->input(Fortify::email())))->response($responder),
            ];
        });

        RateLimiter::for('restablecer-contrasena', function (Request $request) {
            return Limit::perMinute(10)->by('ip|'.$request->ip())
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
