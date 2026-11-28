<?php

use App\Services\Ajustes\AjustesDelSistema;
use App\Services\Media\AlmacenDeLogos;
use Illuminate\Support\Facades\Route;

// La puerta de entrada. El sistema vive bajo /admin (ver routes/admin.php);
// aquí solo se explica qué es y por dónde se entra.
Route::get('/', function (AjustesDelSistema $ajustes, AlmacenDeLogos $logos) {
    return view('bienvenida', [
        'ajustes' => $ajustes->todos(),
        'logo' => $logos->url($ajustes->obtener('empresa_logo')),
    ]);
})->name('bienvenida');

// Compatibilidad: Jetstream enlaza a la ruta "dashboard".
Route::redirect('/dashboard', '/admin')->name('dashboard');
