<?php

use App\Http\Controllers\Auth\EstablecerContrasenaController;
use App\Http\Controllers\Auth\SolicitudDeRecuperacionController;
use App\Services\Ajustes\AjustesDelSistema;
use App\Services\Media\AlmacenDeLogos;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Laravel\Fortify\Http\Controllers\NewPasswordController;

// La puerta de entrada. El sistema vive bajo /admin (ver routes/admin.php);
// aquí solo se explica qué es y por dónde se entra.
//
// Es una página pública: recibe solo lo que dibuja (fase 6.7.4), el nombre y
// el logotipo de la empresa emisora activa. Antes recibía todos los ajustes,
// incluidos los de correo. Si el archivo del logotipo ya no existe, se trata
// como «sin logotipo» en lugar de pintar una imagen rota.
Route::get('/', function (AjustesDelSistema $ajustes, AlmacenDeLogos $logos) {
    $rutaDelLogo = $ajustes->obtener('empresa_logo');

    return view('bienvenida', [
        'empresa' => trim($ajustes->obtener('empresa_nombre')),
        'logo' => filled($rutaDelLogo) && Storage::disk('public')->exists($rutaDelLogo)
            ? $logos->url($rutaDelLogo)
            : null,
    ]);
})->name('bienvenida');

// Compatibilidad: Jetstream enlaza a la ruta "dashboard".
Route::redirect('/dashboard', '/admin')->name('dashboard');

// «Establece tu contraseña» (fase 6.7.1.1): solo para quien entró con una
// contraseña provisional. CambioDeContrasenaObligatorio (grupo web) lleva aquí
// y no deja hacer nada más hasta cambiarla.
Route::middleware('auth')->group(function () {
    Route::get('/establecer-contrasena', [EstablecerContrasenaController::class, 'mostrar'])
        ->name('password.provisional');
    Route::put('/establecer-contrasena', [EstablecerContrasenaController::class, 'actualizar'])
        ->middleware('throttle:6,1')
        ->name('password.provisional.actualizar');
});

// Recuperación y restablecimiento de contraseña (fase 6.7.5.1, T-60, T-61).
// Reemplazan las dos rutas POST que registra Fortify (mismo método, misma URL,
// mismo nombre; las de la aplicación se cargan después y quedan en su lugar):
// - POST /forgot-password responde siempre lo mismo y atrapa los fallos del
//   correo (SolicitudDeRecuperacionController).
// - POST /reset-password sigue siendo el controlador de Fortify, sin cambios;
//   solo se le añade el límite por IP.
// Las pantallas GET siguen siendo las de Fortify.
Route::middleware(['guest:'.config('fortify.guard'), 'throttle:recuperar-contrasena'])
    ->post('/forgot-password', SolicitudDeRecuperacionController::class)
    ->name('password.email');

Route::middleware(['guest:'.config('fortify.guard'), 'throttle:restablecer-contrasena'])
    ->post('/reset-password', [NewPasswordController::class, 'store'])
    ->name('password.update');
