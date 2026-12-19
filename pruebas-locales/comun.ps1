# Fase 6.7.5.1 (R-77) · Funciones comunes de los procedimientos de pruebas locales.
# Compatible con Windows PowerShell 5.1 y PowerShell 7. No modifica .env, no usa
# la base crea_contenido, no ejecuta Artisan y no guarda contraseñas en archivos.

$ErrorActionPreference = 'Stop'
$Raiz = Split-Path -Parent $PSScriptRoot
Set-Location $Raiz

function Limpiar-EntornoDePruebas {
    # Variables que podrían heredarse de la sesión y ganarle a PHPUnit (PHPUnit no
    # sobrescribe variables que ya existen en el sistema).
    foreach ($v in 'APP_ENV','APP_CONFIG_CACHE','DB_CONNECTION','DB_HOST','DB_PORT','DB_DATABASE','DB_USERNAME',
                   'DB_PASSWORD','DB_URL','DB_SOCKET','CACHE_STORE','SESSION_DRIVER','QUEUE_CONNECTION','MAIL_MAILER',
                   'PRUEBAS_INFORME_ENTORNO','PRUEBAS_MOSTRAR_ENTORNO','SMTP_PRUEBAS_LOCAL',
                   # Fase 8.0.1: variables de la referencia documental y del storage de pruebas de navegador.
                   'REFERENCIA_DOCUMENTAL_SALIDA','REFERENCIA_DOCUMENTAL_CANDIDATA','LARAVEL_STORAGE_PATH') {
        Remove-Item "Env:$v" -ErrorAction SilentlyContinue
    }
}

function Comprobar-Previos {
    if (Test-Path (Join-Path $Raiz 'bootstrap\cache\config.php')) {
        throw 'Hay configuración cacheada (bootstrap\cache\config.php). Ejecuta «php artisan config:clear» y vuelve a intentarlo.'
    }
    if (-not (Test-Path (Join-Path $Raiz 'vendor\bin\phpunit'))) { throw 'No se encontró vendor\bin\phpunit.' }
}

function Obtener-Versiones {
    $php = (& php -r 'echo PHP_VERSION;')
    $laravel = (& php -r "require 'vendor/autoload.php'; echo Illuminate\Foundation\Application::VERSION;")
    $sqlite = (& php -r "echo (new PDO('sqlite::memory:'))->query('select sqlite_version()')->fetchColumn();")
    $phpBin = (& php -r 'echo PHP_BINARY;')
    [ordered]@{ php = "$php"; php_ejecutable = "$phpBin"; laravel = "$laravel"; sqlite_pdo = "$sqlite" }
}

function Ejecutar-Suite([string]$Nombre, [string[]]$ArgumentosPhpunit) {
    $fecha = Get-Date -Format 'yyyy-MM-dd_HHmmss'
    $carpeta = Join-Path $Raiz "storage\logs\pruebas-locales\$fecha-$Nombre"
    New-Item -ItemType Directory -Force -Path $carpeta | Out-Null
    $junit = Join-Path $carpeta 'junit.xml'
    $entorno = Join-Path $carpeta 'entorno.json'
    $salida = Join-Path $carpeta 'salida.txt'
    $env:PRUEBAS_INFORME_ENTORNO = $entorno
    $env:PRUEBAS_MOSTRAR_ENTORNO = '1'

    $versiones = Obtener-Versiones
    Write-Host "PHP $($versiones.php) ($($versiones.php_ejecutable)) · Laravel $($versiones.laravel) · SQLite $($versiones.sqlite_pdo)"
    if (-not $versiones.php.StartsWith('8.5')) {
        Write-Warning "Se esperaba PHP 8.5.x en la consola; se encontró $($versiones.php). Se continúa y se anota en el informe."
    }

    $inicio = Get-Date
    # PHPUnit y el verificador escriben en stderr: en Windows PowerShell 5.1 eso no
    # debe tratarse como error del script. La salida va a pantalla y a salida.txt,
    # no al valor de retorno de la función.
    $anterior = $ErrorActionPreference; $ErrorActionPreference = 'Continue'
    & php vendor\bin\phpunit --log-junit $junit @ArgumentosPhpunit 2>&1 | ForEach-Object { "$_" } | Tee-Object -FilePath $salida | Out-Host
    $codigo = $LASTEXITCODE
    $ErrorActionPreference = $anterior
    $duracion = [math]::Round(((Get-Date) - $inicio).TotalSeconds, 1)
    Remove-Item Env:PRUEBAS_INFORME_ENTORNO, Env:PRUEBAS_MOSTRAR_ENTORNO -ErrorAction SilentlyContinue

    $informe = [ordered]@{
        procedimiento = $Nombre; fecha = (Get-Date -Format 's'); duracion_s = $duracion; codigo_salida = $codigo
        versiones = $versiones; motor = $null; base = $null; cache = $null; sesiones = $null; colas = $null
        pruebas = $null; aserciones = $null; fallas = $null; errores = $null; omitidas = $null; aprobadas = $null
        fallidas = @(); detenidas_por_verificador = ($codigo -eq 70)
    }
    if (Test-Path $entorno) {
        $e = Get-Content $entorno -Raw -Encoding UTF8 | ConvertFrom-Json
        $informe.cache = $e.cache; $informe.sesiones = $e.sesiones; $informe.colas = $e.colas
        $c = $e.conexiones.PSObject.Properties | Select-Object -First 1
        if ($c) { $informe.motor = "$($c.Value.driver) $($c.Value.version)"; $informe.base = $c.Value.base_real }
    }
    if (Test-Path $junit) {
        [xml]$x = Get-Content $junit -Raw -Encoding UTF8
        $s = @($x.testsuites.testsuite)[0]
        $informe.pruebas = [int]$s.tests; $informe.aserciones = [int]$s.assertions
        $informe.fallas = [int]$s.failures; $informe.errores = [int]$s.errors; $informe.omitidas = [int]$s.skipped
        $informe.aprobadas = $informe.pruebas - $informe.fallas - $informe.errores - $informe.omitidas
        $informe.fallidas = @($x.SelectNodes('//testcase[failure or error]') | ForEach-Object { "$($_.class)::$($_.name)" })
    }
    # El informe solo lleva versiones, conteos y nombres de pruebas: ni contraseñas ni APP_KEY.
    $informe | ConvertTo-Json -Depth 5 | Out-File (Join-Path $carpeta 'informe.json') -Encoding utf8
    $texto = @(
        "Procedimiento : $Nombre", "Fecha         : $($informe.fecha)  ($duracion s)",
        "PHP           : $($versiones.php)   Laravel: $($versiones.laravel)",
        "Motor         : $($informe.motor)   Base: $($informe.base)",
        "Caché/sesiones/colas : $($informe.cache) / $($informe.sesiones) / $($informe.colas)",
        "Pruebas       : $($informe.pruebas)  aserciones $($informe.aserciones)  aprobadas $($informe.aprobadas)  omitidas $($informe.omitidas)  fallas $($informe.fallas)  errores $($informe.errores)",
        "Código salida : $codigo$(if ($codigo -eq 70) { '  (DETENIDAS por el verificador de aislamiento: no se tocó ninguna base)' })"
    ) + ($informe.fallidas | ForEach-Object { "  FALLÓ: $_" })
    $texto | Out-File (Join-Path $carpeta 'resumen.txt') -Encoding utf8
    Write-Host ''; $texto | ForEach-Object { Write-Host $_ }
    Write-Host ''; Write-Host "Informe: $carpeta"
    Write-Host 'Comparte con Claude el contenido de resumen.txt e informe.json (no contienen secretos).'
    return $codigo
}
