<?php

namespace Tests\Soporte;

use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Verificador de aislamiento de pruebas (fase 6.7.5.1, R-77).
 *
 * Antes de que una prueba pueda migrar, vaciar o borrar tablas, comprueba
 * con la configuración que Laravel ya cargó en ESTE proceso —no leyendo
 * archivos aparte— a qué base apunta de verdad cada conexión que usarán las
 * pruebas (la principal, sesiones, caché, colas y tokens), y pregunta al
 * propio motor qué base tiene abierta. Si algo no es un destino de pruebas
 * autorizado, detiene toda la ejecución antes de la primera migración.
 *
 * Destinos autorizados (no hay forma de ampliarlos por variables de entorno):
 * - SQLite «:memory:».
 * - SQLite en archivo dentro de la carpeta temporal del sistema o de
 *   storage/framework/testing.
 * - MariaDB/MySQL en 127.0.0.1, localhost o ::1, con base «c3_…» (entorno
 *   aislado) o «crea_contenido_pruebas» (XAMPP).
 *
 * Nunca muestra contraseñas, APP_KEY ni el contenido del .env.
 */
final class VerificadorDeAislamiento
{
    public const BASES_PERMITIDAS = ['/^c3_[a-z0-9_]+$/', '/^crea_contenido_pruebas$/'];

    public const HOSTS_PERMITIDOS = ['127.0.0.1', 'localhost', '::1'];

    /** Huellas de configuración ya verificadas en este proceso. */
    private static array $verificadas = [];

    /** Para que la propia prueba del verificador vea qué decidió sin abortar. */
    public static bool $abortar = true;

    /**
     * Punto de entrada desde Tests\TestCase::createApplication(): corre antes
     * de RefreshDatabase, DatabaseMigrations o cualquier otro rasgo.
     */
    public static function verificar(Application $app): array
    {
        // La huella sale solo de la configuración: el motor se consulta una
        // vez por proceso y por configuración distinta.
        $huella = md5(json_encode(self::informe($app, false)));

        if (isset(self::$verificadas[$huella])) {
            return self::$verificadas[$huella];
        }

        $informe = self::informe($app);

        if ($informe['problemas'] !== []) {
            self::detener($informe);
        }

        self::$verificadas[$huella] = $informe;
        self::publicar($informe);

        return $informe;
    }

    /**
     * Arma el informe: configuración efectiva más lo que responde cada motor.
     *
     * @return array{entorno:string, php:string, laravel:string, config_cacheada:bool, cache:string, sesiones:string, colas:string, conexiones:array, problemas:list<string>}
     */
    public static function informe(Application $app, bool $consultarMotor = true): array
    {
        $config = $app['config'];
        $problemas = [];

        if ($app->configurationIsCached()) {
            $problemas[] = 'Hay configuración cacheada (bootstrap/cache/config.php): las pruebas no usarían la configuración de PHPUnit. Ejecuta «php artisan config:clear».';
        }

        if ($app->environment() !== 'testing') {
            $problemas[] = "El entorno es «{$app->environment()}», no «testing».";
        }

        $usos = ['principal' => $config->get('database.default')];
        if ($config->get('session.driver') === 'database') {
            $usos['sesiones'] = $config->get('session.connection') ?: $config->get('database.default');
        }
        if ($config->get('cache.default') === 'database') {
            $usos['cache'] = $config->get('cache.stores.database.connection') ?: $config->get('database.default');
            $usos['cache-bloqueos'] = $config->get('cache.stores.database.lock_connection') ?: $usos['cache'];
        }
        if ($config->get('queue.default') === 'database') {
            $usos['colas'] = $config->get('queue.connections.database.connection') ?: $config->get('database.default');
        }
        $usos['tokens-de-contrasena'] = $config->get('auth.passwords.users.connection') ?: $config->get('database.default');

        $conexiones = [];
        foreach (array_unique(array_values($usos)) as $nombre) {
            $datos = self::evaluarConexion((string) $nombre, (array) $config->get("database.connections.{$nombre}"), $app->basePath());
            $datos['usos'] = array_keys($usos, $nombre, true);

            if ($consultarMotor && $datos['problemas'] === []) {
                $datos = self::consultarMotor($nombre, $datos);
            }

            foreach ($datos['problemas'] as $p) {
                $problemas[] = "Conexión «{$nombre}» (".implode(', ', $datos['usos'])."): {$p}";
            }

            $conexiones[$nombre] = $datos;
        }

        return [
            'entorno' => $app->environment(),
            'php' => PHP_VERSION,
            'laravel' => $app->version(),
            'config_cacheada' => $app->configurationIsCached(),
            'cache' => (string) $config->get('cache.default'),
            'sesiones' => (string) $config->get('session.driver'),
            'colas' => (string) $config->get('queue.default'),
            'conexiones' => $conexiones,
            'problemas' => $problemas,
        ];
    }

    /** Decide con la configuración de una conexión, sin tocar el motor. */
    public static function evaluarConexion(string $nombre, array $c, string $base): array
    {
        $driver = (string) ($c['driver'] ?? '');
        $datos = ['driver' => $driver, 'host' => null, 'puerto' => null, 'base' => null, 'problemas' => []];

        if ($c === []) {
            $datos['problemas'][] = 'no está definida.';

            return $datos;
        }

        if (! empty($c['url'])) {
            $datos['problemas'][] = 'usa DB_URL; las pruebas deben indicar motor, servidor y base por separado.';
        }

        if ($driver === 'sqlite') {
            $archivo = (string) ($c['database'] ?? '');
            $datos['base'] = $archivo;

            if ($archivo !== ':memory:' && ! self::sqlitePermitido($archivo, $base)) {
                $datos['problemas'][] = "el archivo SQLite «{$archivo}» no está en una carpeta de pruebas autorizada.";
            }

            return $datos;
        }

        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            $datos['host'] = (string) ($c['host'] ?? '');
            $datos['puerto'] = (string) ($c['port'] ?? '');
            $datos['base'] = (string) ($c['database'] ?? '');

            if (! in_array($datos['host'], self::HOSTS_PERMITIDOS, true)) {
                $datos['problemas'][] = "el servidor «{$datos['host']}» no está autorizado para pruebas.";
            }

            if (! self::basePermitida($datos['base'])) {
                $datos['problemas'][] = "la base «{$datos['base']}» no es una base de pruebas autorizada (c3_… o crea_contenido_pruebas).";
            }

            return $datos;
        }

        $datos['problemas'][] = "el motor «{$driver}» no está autorizado para pruebas.";

        return $datos;
    }

    public static function basePermitida(string $base): bool
    {
        foreach (self::BASES_PERMITIDAS as $patron) {
            if (preg_match($patron, $base)) {
                return true;
            }
        }

        return false;
    }

    public static function sqlitePermitido(string $archivo, string $base): bool
    {
        if ($archivo === '') {
            return false;
        }

        $carpeta = realpath(dirname($archivo));
        if ($carpeta === false) {
            return false;
        }

        foreach ([sys_get_temp_dir(), $base.'/storage/framework/testing'] as $permitida) {
            $permitida = realpath($permitida);
            if ($permitida !== false && ($carpeta === $permitida || str_starts_with($carpeta.DIRECTORY_SEPARATOR, $permitida.DIRECTORY_SEPARATOR))) {
                return true;
            }
        }

        return false;
    }

    /** Pregunta al motor qué base tiene abierta de verdad y su versión. */
    private static function consultarMotor(string $nombre, array $datos): array
    {
        try {
            $db = DB::connection($nombre);

            if ($datos['driver'] === 'sqlite') {
                $datos['version'] = 'SQLite '.$db->scalar('select sqlite_version()');
                $real = (string) ($db->selectOne('PRAGMA database_list')->file ?? '');
                $datos['base_real'] = $real === '' ? ':memory:' : $real;

                if ($datos['base'] !== ':memory:' && ! self::sqlitePermitido($real, base_path())) {
                    $datos['problemas'][] = "el motor abrió «{$real}», fuera de las carpetas autorizadas.";
                }
            } else {
                $datos['version'] = (string) $db->scalar('select version()');
                $datos['base_real'] = (string) $db->scalar('select database()');

                if ($datos['base_real'] !== $datos['base'] || ! self::basePermitida($datos['base_real'])) {
                    $datos['problemas'][] = "el motor tiene abierta la base «{$datos['base_real']}», que no es la autorizada.";
                }
            }
        } catch (Throwable $e) {
            // El mensaje de PDO puede llevar el usuario: solo se informa la clase.
            $datos['problemas'][] = 'no se pudo consultar el motor ('.class_basename($e).').';
        }

        return $datos;
    }

    private static function detener(array $informe): void
    {
        $texto = "\n[verificador de aislamiento] Pruebas DETENIDAS antes de tocar ninguna base de datos.\n";
        foreach ($informe['problemas'] as $p) {
            $texto .= "  - {$p}\n";
        }
        $texto .= "  Revisa la configuración de pruebas (phpunit.xml, phpunit.mariadb.xml o variables de entorno).\n";

        if (! self::$abortar) {
            throw new \RuntimeException($texto);
        }

        fwrite(STDERR, $texto);
        exit(70);
    }

    /** Escribe el informe en el archivo que indique PRUEBAS_INFORME_ENTORNO, una vez. */
    private static function publicar(array $informe): void
    {
        $archivo = getenv('PRUEBAS_INFORME_ENTORNO') ?: null;

        if ($archivo && ! is_file($archivo)) {
            @file_put_contents($archivo, json_encode($informe, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        }

        if (getenv('PRUEBAS_MOSTRAR_ENTORNO') === '1' && count(self::$verificadas) === 1) {
            fwrite(STDERR, self::resumen($informe)."\n");
        }
    }

    public static function resumen(array $informe): string
    {
        $l = ["[verificador de aislamiento] Verificación correcta · PHP {$informe['php']} · Laravel {$informe['laravel']} · entorno {$informe['entorno']}"];
        foreach ($informe['conexiones'] as $nombre => $c) {
            $l[] = sprintf('  %s (%s): %s %s%s · base %s', $nombre, implode(', ', $c['usos']), $c['driver'],
                $c['version'] ?? '', $c['host'] ? " · servidor {$c['host']}:{$c['puerto']}" : '', $c['base_real'] ?? $c['base']);
        }
        $l[] = "  caché {$informe['cache']} · sesiones {$informe['sesiones']} · colas {$informe['colas']} · configuración cacheada: ".($informe['config_cacheada'] ? 'sí' : 'no');

        return implode("\n", $l);
    }
}
