# Fase 6.7.5.1 (R-77) · Procedimiento 1: suite completa con SQLite en memoria (phpunit.xml).
# Uso (desde la carpeta del proyecto):
#   powershell -ExecutionPolicy Bypass -File pruebas-locales\suite-sqlite.ps1
. (Join-Path $PSScriptRoot 'comun.ps1')
Limpiar-EntornoDePruebas
Comprobar-Previos
$codigo = Ejecutar-Suite 'suite-sqlite' @('-c', 'phpunit.xml')
exit $codigo
