<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function(){
            Route::middleware(['web', 'auth:sanctum', config('jetstream.auth_session')])
                ->prefix('admin')
                ->name('admin.')
                ->group(base_path('routes/admin.php'));
        }
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Fase 6.7.1.1: con una contraseña provisional solo se puede establecer
        // la nueva y cerrar sesión (rutas, Perfil y peticiones de Livewire).
        $middleware->web(append: [\App\Http\Middleware\CambioDeContrasenaObligatorio::class]);

        $middleware->alias([
            'role' => \Spatie\Permission\Middleware\RoleMiddleware::class,
            'permission' => \Spatie\Permission\Middleware\PermissionMiddleware::class,
            'role_or_permission' => \Spatie\Permission\Middleware\RoleOrPermissionMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        /*
         * Fase 6.7.3.1 (T-55). Un fallo del correo que nadie atrapó
         * (restablecer contraseña, cualquier envío futuro) no va al registro
         * con su mensaje ni su traza: el mensaje de Symfony lleva el usuario
         * SMTP y, a veces, la respuesta del servidor con la credencial en
         * base64. Se registra solo el diagnóstico estructurado y se detiene el
         * registro por omisión (return false). El resto de excepciones sigue
         * igual.
         */
        $exceptions->report(function (\Symfony\Component\Mailer\Exception\TransportExceptionInterface $error) {
            \App\Services\Correo\DiagnosticoDeCorreo::registrar($error, 'excepcion-no-controlada');

            return false;
        });
    })->create();
