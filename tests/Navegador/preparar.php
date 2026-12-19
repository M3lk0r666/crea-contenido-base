<?php

/**
 * Fase 8.0.1 (T-68) · Datos propios de las pruebas de navegador.
 *
 * Uso (lo llama tests/Navegador/ejecutar.py; no hace falta usarlo a mano):
 *   php tests/Navegador/preparar.php base <carpeta-de-pruebas>
 *   php tests/Navegador/preparar.php token <carpeta-de-pruebas> <correo>
 *
 * «base» crea desde cero, dentro de <carpeta-de-pruebas>:
 *   - base.sqlite: migraciones, sembradores de instalación (roles, ajustes,
 *     plantillas) y datos ficticios (cuentas, clientes, proyecto de la
 *     referencia documental);
 *   - almacen/: el storage propio del servidor de pruebas (logotipos, imágenes).
 * Nunca usa la base del portal: se niega si la carpeta no está dentro de
 * storage/framework/testing ni de la carpeta temporal del sistema, o si la
 * configuración está en caché.
 *
 * Cuentas ficticias (solo existen en base.sqlite): ver CUENTAS y la guía.
 */
$raiz = dirname(__DIR__, 2);
[$accion, $carpeta] = [$argv[1] ?? '', $argv[2] ?? ''];

if (! in_array($accion, ['base', 'token'], true) || $carpeta === '') {
    fwrite(STDERR, "Uso: php tests/Navegador/preparar.php base|token <carpeta-de-pruebas> [correo]\n");
    exit(2);
}

@mkdir($carpeta, 0777, true);
$carpeta = realpath($carpeta);
$permitidas = array_filter([realpath($raiz.'/storage/framework/testing'), realpath(sys_get_temp_dir())]);
$dentro = array_filter($permitidas, fn ($p) => str_starts_with($carpeta.DIRECTORY_SEPARATOR, $p.DIRECTORY_SEPARATOR));

if ($carpeta === false || $dentro === []) {
    fwrite(STDERR, "Carpeta no permitida: debe estar dentro de storage/framework/testing o de la carpeta temporal.\n");
    exit(70);
}
if (file_exists($raiz.'/bootstrap/cache/config.php')) {
    fwrite(STDERR, "La configuración está en caché (bootstrap/cache/config.php): php artisan config:clear antes de probar.\n");
    exit(70);
}

$almacen = $carpeta.DIRECTORY_SEPARATOR.'almacen';
// «token» escribe en la base que está usando el servidor (actual.sqlite).
$base = $carpeta.DIRECTORY_SEPARATOR.($accion === 'token' ? 'actual.sqlite' : 'base.sqlite');

// El storage de pruebas tiene que existir antes de arrancar (vistas compiladas, sesiones).
foreach (['app/public/logos', 'app/private', 'app/builds', 'framework/cache/data', 'framework/sessions', 'framework/views', 'framework/testing', 'logs'] as $d) {
    @mkdir($almacen.'/'.$d, 0777, true);
}

// El entorno se fija ANTES de arrancar Laravel: estas variables ganan a .env.
$entorno = [
    'APP_ENV' => 'local', 'DB_CONNECTION' => 'sqlite', 'DB_DATABASE' => $base, 'DB_URL' => '',
    'CACHE_STORE' => 'database', 'SESSION_DRIVER' => 'database', 'QUEUE_CONNECTION' => 'sync',
    'MAIL_MAILER' => 'array', 'LARAVEL_STORAGE_PATH' => $almacen,
];
foreach ($entorno as $k => $v) {
    putenv("{$k}={$v}");
    $_ENV[$k] = $_SERVER[$k] = $v;
}

require $raiz.'/vendor/autoload.php';
$app = require $raiz.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Client;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Tests\Soporte\ReferenciaDocumental\DatosDeReferencia;
use Tests\Soporte\ReferenciaDocumental\ImagenesDeReferencia;

// Comprobación después de arrancar: la conexión real es la de pruebas.
if (DB::connection()->getDriverName() !== 'sqlite' || config('database.connections.sqlite.database') !== $base || storage_path() !== $almacen) {
    fwrite(STDERR, "La aplicación no quedó apuntando a la base o al storage de pruebas; se detiene.\n");
    exit(70);
}

if ($accion === 'token') {
    $usuario = User::where('email', $argv[3] ?? '')->firstOrFail();
    echo Password::createToken($usuario), PHP_EOL;
    exit(0);
}

const CLAVE = 'Clave-De-Prueba-2026';

// Desde cero: storage de pruebas y base vacía.
@unlink($base);
touch($base);
DB::purge();
if (realpath(DB::connection()->getDatabaseName()) !== realpath($base)) {
    fwrite(STDERR, "La base de pruebas no es la esperada; se detiene.\n");
    exit(70);
}

Artisan::call('migrate:fresh', ['--force' => true]);
foreach (['RolesSeeder', 'SettingsSeeder', 'PageTemplatesSeeder'] as $sembrador) {   // los de instalación, sin los de demostración
    Artisan::call('db:seed', ['--class' => 'Database\\Seeders\\'.$sembrador, '--force' => true]);
}

$imagenes = $carpeta.'/imagenes';
@mkdir($imagenes, 0777, true);
$proyecto = DatosDeReferencia::crear($imagenes);   // emisoras, cliente, proyecto y páginas de la referencia

$cuentas = [
    ['admin.navegador@ejemplo.test', 'Administración Ficticia', 'admin'],
    ['creador.navegador@ejemplo.test', 'Creador Ficticio', 'creador'],
    ['perfil.navegador@ejemplo.test', 'Perfil Ficticio', 'creador'],
    ['limite.navegador@ejemplo.test', 'Límite Ficticio', 'creador'],
    ['dospasos.navegador@ejemplo.test', 'Dos Pasos Ficticio', 'creador'],
    ['provisional.navegador@ejemplo.test', 'Provisional Ficticia', 'creador'],
    ['vencida.navegador@ejemplo.test', 'Vencida Ficticia', 'creador'],
    ['foto.perdida@ejemplo.test', 'Foto Perdida', 'creador'],
    ['una.palabra@ejemplo.test', 'Ana', 'creador'],                 // iniciales de una sola palabra
    ['nandu.oster@ejemplo.test', 'Ñandú Öster', 'creador'],          // iniciales con ñ y diéresis
];
foreach ($cuentas as [$correo, $nombre, $rol]) {
    $u = User::create(['name' => $nombre, 'email' => $correo, 'password' => bcrypt(CLAVE), 'email_verified_at' => now()]);
    $u->assignRole($rol);
}

User::where('email', 'dospasos.navegador@ejemplo.test')->first()->forceFill([
    'two_factor_secret' => encrypt('JBSWY3DPEHPK3PXP'),
    'two_factor_recovery_codes' => encrypt(json_encode(['ficticio-0001-aaaa', 'ficticio-0002-bbbb', 'ficticio-0003-cccc'])),
    'two_factor_confirmed_at' => now(),
])->save();
User::where('email', 'provisional.navegador@ejemplo.test')->first()->marcarPasswordProvisional(now()->addDays(3))->save();
User::where('email', 'vencida.navegador@ejemplo.test')->first()->marcarPasswordProvisional(now()->subDay())->save();
User::where('email', 'foto.perdida@ejemplo.test')->first()->forceFill(['profile_photo_path' => 'profile-photos/no-existe.png'])->save();

// Clientes con los casos de logotipo (T-14). El de la referencia ya es «cuadrado».
$logos = app(App\Services\Media\AlmacenDeLogos::class);
$subir = function (string $imagen) use ($imagenes) {
    $ruta = "{$imagenes}/{$imagen}.png";
    file_put_contents($ruta, ImagenesDeReferencia::png($imagen));

    return new UploadedFile($ruta, "{$imagen}.png", 'image/png', null, true);
};
foreach ([
    ['Logotipo Claro Ficticio', 'logo-claro'], ['Logotipo Horizontal Ficticio', 'logo-horizontal'],
    ['Logotipo Vertical Ficticio', 'logo-vertical'], ['Sin Logotipo Ficticio', null], ['Archivo Perdido Ficticio', 'falta'],
] as [$nombre, $imagen]) {
    Client::create([
        'name' => $nombre, 'slug' => str($nombre)->slug()->value(), 'is_active' => true,
        'logo_path' => match ($imagen) { null => null, 'falta' => 'logos/no-existe.png', default => $logos->guardar($subir($imagen), 'cliente') },
        'contact_name' => 'Contacto Ficticio', 'contact_email' => str($nombre)->slug().'@ejemplo.test',
    ]);
}

echo json_encode([
    'base' => $base, 'almacen' => $almacen, 'proyecto' => $proyecto->id,
    'pagina' => $proyecto->sections()->first()->pages()->orderBy('position')->first()->id,
    'clientes' => Client::count(), 'usuarios' => User::count(),
], JSON_UNESCAPED_SLASHES), PHP_EOL;
