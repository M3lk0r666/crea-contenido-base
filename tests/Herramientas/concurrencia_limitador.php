<?php

/*
 * Fase 8.0.3 (bloque D) · Concurrencia del contador de fallos con la caché en
 * MariaDB. Lanza N procesos que suman fallos a la MISMA clave HMAC a la vez y
 * comprueba que no se pierde ninguno (DatabaseStore::increment con
 * lockForUpdate) y que el bloqueo llega exactamente al 5.º fallo.
 *
 * Solo contra la base de pruebas: se niega si DB_DATABASE no es
 * «crea_contenido_pruebas». Usa una clave propia («concurrencia-<pid>») y la
 * borra al terminar. No toca usuarios ni la base habitual.
 *
 * Desde el cierre (H-8.0.3-05) cada suma pasa por BloqueoDeLimitador, como en
 * el portal. Con --sin-bloqueo suma como Laravel sin protección, para comparar
 * (en 50 corridas así se perdieron sumas en 4).
 *
 * Uso (con las variables DB_* de la base de pruebas, como en GUIA §4):
 *   php tests/Herramientas/concurrencia_limitador.php [procesos=8] [fallos=5] [--sin-bloqueo]
 * Salida: 0 bien · 1 diferencia · 2 uso o entorno no permitido.
 */

$raiz = dirname(__DIR__, 2);

if (($argv[1] ?? '') === '--hijo') {
    [, , $clave, $fallos, $modo] = $argv;
    $app = arrancar($raiz);
    $limitador = $app->make(Illuminate\Cache\RateLimiter::class);
    for ($i = 0; $i < (int) $fallos; $i++) {
        if ($modo === 'sin-bloqueo') {
            $limitador->hit($clave, 60);    // como Laravel sin H-8.0.3-05: solo para comparar
        } else {
            App\Support\BloqueoDeLimitador::ejecutar($clave, fn () => $limitador->hit($clave, 60));
        }
    }
    exit(0);
}

$sinBloqueo = in_array('--sin-bloqueo', $argv, true);
$argv = array_values(array_filter($argv, fn ($a) => $a !== '--sin-bloqueo'));
$procesos = (int) ($argv[1] ?? 8);
$fallos = (int) ($argv[2] ?? 5);
if (getenv('DB_DATABASE') !== 'crea_contenido_pruebas' || getenv('DB_CONNECTION') !== 'mysql') {
    fwrite(STDERR, "Solo con DB_CONNECTION=mysql y DB_DATABASE=crea_contenido_pruebas.\n");
    exit(2);
}
putenv('CACHE_STORE=database');
$app = arrancar($raiz);
try {
    $app['db']->connection()->getPdo();
    if (! $app['db']->connection()->getSchemaBuilder()->hasTable('cache')) {
        fwrite(STDERR, "La base de pruebas no tiene la tabla cache: corre antes la suite Criticas (GUIA §4).\n");
        exit(2);
    }
} catch (Throwable $e) {
    fwrite(STDERR, 'La base de pruebas no responde: '.get_class($e)."\n");
    exit(2);
}
$clave = App\Support\ClavesDeLimitador::clave('login-fallos', 'concurrencia-'.getmypid().'@ejemplo.test', '127.0.0.1');
$limitador = $app->make(Illuminate\Cache\RateLimiter::class);
$limitador->clear($clave);

$hijos = [];
$inicio = microtime(true);
for ($p = 0; $p < $procesos; $p++) {
    $hijos[] = proc_open([PHP_BINARY, __FILE__, '--hijo', $clave, (string) $fallos, $sinBloqueo ? 'sin-bloqueo' : 'con-bloqueo'], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $tuberias, $raiz, getenv() + ['CACHE_STORE' => 'database']);
}
$errores = 0;
foreach ($hijos as $h) {
    $errores += proc_close($h) === 0 ? 0 : 1;
}
$esperado = $procesos * $fallos;
$contados = $limitador->attempts($clave);
$bloqueado = $limitador->tooManyAttempts($clave, App\Support\ContadorDeFallosDeInicio::MAXIMO);
$limitador->clear($clave);

printf("modo=%s procesos=%d fallos_por_proceso=%d esperados=%d contados=%d bloqueado=%s errores=%d t=%.1fs motor=%s\n",
    $sinBloqueo ? 'sin-bloqueo' : 'con-bloqueo', $procesos, $fallos, $esperado, $contados, $bloqueado ? 'sí' : 'no', $errores, microtime(true) - $inicio,
    $app['db']->connection()->getPdo()->query('select version()')->fetchColumn());
exit($contados === $esperado && $bloqueado === ($esperado >= 5) && $errores === 0 ? 0 : 1);

function arrancar(string $raiz)
{
    require_once $raiz.'/vendor/autoload.php';
    $app = require $raiz.'/bootstrap/app.php';
    $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

    return $app;
}
