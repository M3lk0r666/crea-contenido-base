<?php

namespace Tests\Feature;

use Symfony\Component\Process\Process;
use Tests\Soporte\VerificadorDeAislamiento;
use Tests\TestCase;

/**
 * Fase 6.7.5.1 (K.5): el verificador de aislamiento se prueba a sí mismo.
 *
 * Las decisiones se comprueban con configuraciones escritas a mano, y el
 * corte real se demuestra lanzando PHPUnit en otro proceso con una
 * configuración incorrecta: debe detenerse con el código 70 antes de migrar,
 * y el archivo «canario» debe quedar intacto. Ninguna de estas pruebas se
 * conecta a una base de datos real: los casos de MariaDB se rechazan por
 * configuración, antes de abrir la conexión.
 */
class VerificadorDeAislamientoTest extends TestCase
{
    private function decide(array $conexion): array
    {
        return VerificadorDeAislamiento::evaluarConexion('prueba', $conexion, base_path())['problemas'];
    }

    public function test_destinos_autorizados(): void
    {
        $this->assertSame([], $this->decide(['driver' => 'sqlite', 'database' => ':memory:']));
        $this->assertSame([], $this->decide(['driver' => 'sqlite', 'database' => sys_get_temp_dir().'/c3-prueba.sqlite']));
        $this->assertSame([], $this->decide(['driver' => 'mysql', 'host' => '127.0.0.1', 'port' => 3306, 'database' => 'c3_pruebas_6751']));
        $this->assertSame([], $this->decide(['driver' => 'mariadb', 'host' => 'localhost', 'database' => 'crea_contenido_pruebas']));
    }

    public function test_destinos_rechazados(): void
    {
        $casos = [
            'base de desarrollo' => ['driver' => 'mysql', 'host' => '127.0.0.1', 'database' => 'crea_contenido'],
            'base parecida' => ['driver' => 'mysql', 'host' => '127.0.0.1', 'database' => 'crea_contenido_pruebas_copia'],
            'prefijo en mayúsculas' => ['driver' => 'mysql', 'host' => '127.0.0.1', 'database' => 'C3_PRUEBAS'],
            'otra base cualquiera' => ['driver' => 'mysql', 'host' => '127.0.0.1', 'database' => 'produccion'],
            'servidor remoto' => ['driver' => 'mysql', 'host' => '10.0.0.5', 'database' => 'c3_pruebas'],
            'DB_URL' => ['driver' => 'mysql', 'url' => 'mysql://u:p@127.0.0.1/c3_x', 'host' => '127.0.0.1', 'database' => 'c3_x'],
            'SQLite del proyecto' => ['driver' => 'sqlite', 'database' => base_path('database/database.sqlite')],
            'SQLite vacío' => ['driver' => 'sqlite', 'database' => ''],
            'otro motor' => ['driver' => 'pgsql', 'host' => '127.0.0.1', 'database' => 'c3_x'],
            'sin definir' => [],
        ];

        foreach ($casos as $caso => $conexion) {
            $this->assertNotSame([], $this->decide($conexion), "Debía rechazar: {$caso}.");
        }
    }

    public function test_el_informe_de_esta_suite_es_correcto_y_no_muestra_secretos(): void
    {
        $informe = VerificadorDeAislamiento::informe($this->app);

        $this->assertSame([], $informe['problemas']);
        $this->assertSame('testing', $informe['entorno']);
        $this->assertFalse($informe['config_cacheada']);
        $texto = json_encode($informe).VerificadorDeAislamiento::resumen($informe);
        $this->assertStringNotContainsString((string) config('app.key'), $texto);
        $this->assertStringNotContainsStringIgnoringCase('password', $texto);
        $this->assertStringContainsString(config('database.default') === 'sqlite' ? 'SQLite' : 'MariaDB', $texto);
    }

    public function test_revisa_tambien_las_conexiones_de_sesiones_cache_y_colas(): void
    {
        config([
            'session.driver' => 'database', 'session.connection' => 'otra',
            'cache.default' => 'database', 'queue.default' => 'database',
            'database.connections.otra' => ['driver' => 'mysql', 'host' => '127.0.0.1', 'database' => 'crea_contenido'],
        ]);

        $informe = VerificadorDeAislamiento::informe($this->app, false);

        $this->assertNotSame([], $informe['problemas']);
        $this->assertStringContainsString('sesiones', implode(' ', $informe['problemas']));
    }

    /**
     * Lanza PHPUnit en otro proceso con el entorno indicado, sobre una prueba
     * que usa RefreshDatabase: sin el verificador, migraría y vaciaría la base.
     */
    private function phpunitCon(array $entorno): Process
    {
        $p = new Process([PHP_BINARY, 'vendor/bin/phpunit', '--filter', 'test_reset_password_link_screen_can_be_rendered', 'tests/Feature/PasswordResetTest.php'],
            base_path(), $entorno + ['PRUEBAS_MOSTRAR_ENTORNO' => '0'], null, 120);
        $p->run();

        return $p;
    }

    public function test_detiene_la_suite_si_apunta_a_un_sqlite_no_autorizado(): void
    {
        $canario = base_path('storage/app/canario-verificador-6751.sqlite');
        @mkdir(dirname($canario), 0777, true);
        file_put_contents($canario, 'CANARIO');
        $md5 = md5_file($canario);

        try {
            $p = $this->phpunitCon(['DB_CONNECTION' => 'sqlite', 'DB_DATABASE' => $canario]);

            $this->assertSame(70, $p->getExitCode(), $p->getOutput().$p->getErrorOutput());
            $this->assertStringContainsString('Pruebas DETENIDAS', $p->getErrorOutput());
            $this->assertSame($md5, md5_file($canario), 'El archivo no debe haberse tocado.');
        } finally {
            @unlink($canario);
        }
    }

    public function test_detiene_la_suite_si_apunta_a_la_base_de_desarrollo(): void
    {
        $p = $this->phpunitCon(['DB_CONNECTION' => 'mysql', 'DB_HOST' => '127.0.0.1', 'DB_PORT' => '1',
            'DB_DATABASE' => 'crea_contenido', 'DB_USERNAME' => 'nadie', 'DB_PASSWORD' => 'nada']);

        $this->assertSame(70, $p->getExitCode(), $p->getOutput().$p->getErrorOutput());
        $this->assertStringContainsString('crea_contenido', $p->getErrorOutput());
        $this->assertStringNotContainsString('nada', $p->getErrorOutput(), 'Nunca muestra la contraseña.');
    }

    public function test_detiene_la_suite_si_hay_configuracion_cacheada(): void
    {
        // Fase 8.0.3 (T-77): el archivo vive dentro del proyecto y se pasa con ruta
        // RELATIVA. Laravel solo toma como absoluta una ruta de APP_CONFIG_CACHE que
        // empieza con «/» o «\\»; una de Windows («C:\\…») la uniría a la carpeta del
        // proyecto y la prueba no encontraría el archivo. Así funciona igual en
        // Windows y en Linux, sin omitirse en ninguno.
        [$relativa, $cache] = $this->rutaDeConfiguracionCacheada();
        $canario = base_path('storage/app/canario-cache-6751.sqlite');
        file_put_contents($canario, 'CANARIO');
        $md5 = md5_file($canario);

        try {
            // Una configuración cacheada que apunta al canario, como quedaría
            // tras un «config:cache». Se arma desde la configuración de esta
            // prueba sin ningún secreto (no se ejecuta config:cache, que
            // volcaría a un archivo los valores del .env de la máquina).
            $cfg = $this->sinSecretos(config()->all());
            $cfg['app']['key'] = 'base64:'.base64_encode(str_repeat('6', 32));
            $cfg['app']['previous_keys'] = [];
            foreach ($cfg['services'] ?? [] as $servicio => $datos) {
                if (is_array($datos) && array_key_exists('key', $datos)) {
                    $cfg['services'][$servicio]['key'] = null;
                }
            }
            $cfg['database']['default'] = 'sqlite';
            $cfg['database']['connections']['sqlite']['database'] = $canario;
            file_put_contents($cache, '<?php return '.var_export($cfg, true).';');
            $this->assertStringNotContainsString((string) config('app.key'), file_get_contents($cache));

            $this->assertFileExists(base_path($relativa), 'Laravel resuelve la ruta relativa contra la carpeta del proyecto');
            $p = $this->phpunitCon(['APP_CONFIG_CACHE' => $relativa]);

            $this->assertSame(70, $p->getExitCode(), $p->getOutput().$p->getErrorOutput());
            $this->assertStringContainsString('configuración cacheada', $p->getErrorOutput());
            $this->assertSame($md5, md5_file($canario));
        } finally {
            @unlink($cache);
            @unlink($canario);
        }
    }

    /**
     * Fase 8.0.3 (T-77), prueba negativa: la misma ruta relativa, sin archivo,
     * no detiene nada. Demuestra que el corte de la prueba anterior se debe a la
     * configuración cacheada y no a la variable o a la ruta.
     */
    public function test_sin_archivo_de_configuracion_cacheada_la_suite_corre(): void
    {
        [$relativa, $cache] = $this->rutaDeConfiguracionCacheada();
        @unlink($cache);

        $p = $this->phpunitCon(['APP_CONFIG_CACHE' => $relativa]);

        $this->assertSame(0, $p->getExitCode(), $p->getOutput().$p->getErrorOutput());
        $this->assertStringNotContainsString('DETENIDAS', $p->getErrorOutput());
    }

    /** @return array{0: string, 1: string}  [ruta relativa con «/», ruta completa] */
    private function rutaDeConfiguracionCacheada(): array
    {
        $relativa = 'storage/framework/testing/config-cacheada-6751-'.getmypid().'.php';
        $completa = base_path($relativa);
        @mkdir(dirname($completa), 0777, true);

        return [$relativa, $completa];
    }

    private function sinSecretos(array $config): array
    {
        foreach ($config as $clave => $valor) {
            if (is_array($valor)) {
                $config[$clave] = $this->sinSecretos($valor);
            } elseif (is_string($clave) && preg_match('/password|secret|^token$/i', $clave)) {
                $config[$clave] = null;
            } elseif (is_object($valor)) {
                $config[$clave] = null;
            }
        }

        return $config;
    }
}
