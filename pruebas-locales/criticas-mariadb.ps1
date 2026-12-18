# Fase 6.7.5.1 (R-77) · Procedimiento 2: pruebas críticas con MariaDB de XAMPP sobre
# la base independiente crea_contenido_pruebas (nunca crea_contenido).
# Requisitos: base y usuario creados con pruebas-locales\crear-base-de-pruebas.sql y MariaDB encendido.
# Uso:
#   powershell -ExecutionPolicy Bypass -File pruebas-locales\criticas-mariadb.ps1
#   powershell -ExecutionPolicy Bypass -File pruebas-locales\criticas-mariadb.ps1 -Completa   (toda la suite)
param([switch]$Completa, [string]$Usuario = 'crea_pruebas')
. (Join-Path $PSScriptRoot 'comun.ps1')
Limpiar-EntornoDePruebas
Comprobar-Previos

# La contraseña se pide aquí, vive solo en este proceso y no se escribe en ningún archivo.
$segura = Read-Host "Contraseña del usuario $Usuario (solo para crea_contenido_pruebas)" -AsSecureString
$ptr = [Runtime.InteropServices.Marshal]::SecureStringToBSTR($segura)
try {
    $env:DB_PASSWORD = [Runtime.InteropServices.Marshal]::PtrToStringBSTR($ptr)
} finally { [Runtime.InteropServices.Marshal]::ZeroFreeBSTR($ptr) }
# Fijados también aquí para que nada heredado de la sesión los cambie.
$env:DB_CONNECTION = 'mysql'; $env:DB_HOST = '127.0.0.1'; $env:DB_PORT = '3306'
$env:DB_DATABASE = 'crea_contenido_pruebas'; $env:DB_USERNAME = $Usuario

try {
    if ($Completa) { $codigo = Ejecutar-Suite 'mariadb-completa' @('-c', 'phpunit.mariadb.xml.dist') }
    else { $codigo = Ejecutar-Suite 'mariadb-criticas' @('-c', 'phpunit.mariadb.xml.dist', '--testsuite', 'Criticas') }
} finally {
    Remove-Item Env:DB_PASSWORD -ErrorAction SilentlyContinue
    Limpiar-EntornoDePruebas
}
exit $codigo
