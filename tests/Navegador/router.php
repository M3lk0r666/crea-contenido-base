<?php

/**
 * Fase 8.0.1 (T-68) · Enrutador del servidor de pruebas de navegador.
 *
 * Se usa con el servidor integrado de PHP (no con «php artisan serve», que no
 * pasa las variables de entorno a la aplicación):
 *
 *   php -S 127.0.0.1:8124 -t public tests/Navegador/router.php
 *
 * Lo arranca tests/Navegador/ejecutar.py con LARAVEL_STORAGE_PATH apuntando a
 * una carpeta propia de pruebas: así los logotipos, fotos, sesiones y vistas
 * compiladas de las pruebas no tocan storage/ del portal. Las rutas /storage/…
 * se sirven desde esa carpeta (el enlace public/storage apunta a la real).
 */
$almacen = getenv('LARAVEL_STORAGE_PATH');

if (! $almacen || ! is_dir($almacen)) {
    http_response_code(500);
    exit('Servidor de pruebas sin LARAVEL_STORAGE_PATH: arráncalo con tests/Navegador/ejecutar.py');
}

$_ENV['LARAVEL_STORAGE_PATH'] = $_SERVER['LARAVEL_STORAGE_PATH'] = $almacen;

$uri = urldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? '');

if (str_starts_with($uri, '/storage/')) {
    $base = realpath($almacen.'/app/public');
    $archivo = realpath($almacen.'/app/public/'.substr($uri, strlen('/storage/')));

    if ($base === false || $archivo === false || ! str_starts_with($archivo, $base.DIRECTORY_SEPARATOR) || ! is_file($archivo)) {
        http_response_code(404);

        return true;
    }

    $tipos = ['png' => 'image/png', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'gif' => 'image/gif', 'webp' => 'image/webp', 'pdf' => 'application/pdf'];
    header('Content-Type: '.($tipos[strtolower(pathinfo($archivo, PATHINFO_EXTENSION))] ?? 'application/octet-stream'));
    header('X-Content-Type-Options: nosniff');
    readfile($archivo);

    return true;
}

$publico = $_SERVER['DOCUMENT_ROOT'];

if ($uri !== '/' && file_exists($publico.$uri) && ! is_dir($publico.$uri)) {
    return false;
}

require $publico.'/index.php';
