# Fase 8.0.2 · Entorno local y referencia documental (solo lectura del entorno; la prueba
# usa SQLite en memoria y discos falsos). No modifica .env, XAMPP ni ninguna base.
# Uso (desde la carpeta del proyecto):
#   powershell -ExecutionPolicy Bypass -File pruebas-locales\entorno-y-referencia.ps1
# Deja:
#   storage\logs\pruebas-locales\<fecha>-entorno\entorno.txt         versiones y extensiones
#   storage\logs\pruebas-locales\<fecha>-referencia-documental\      informe de la prueba
#   storage\framework\testing\referencia-documental-windows\          los 44 entregables, informe.json
#                                                                     y candidata-windows.json (fuera de Git)
# La candidata NUNCA sustituye al manifiesto esperado (R-82): solo sirve para compararla.
. (Join-Path $PSScriptRoot 'comun.ps1')
Limpiar-EntornoDePruebas
Comprobar-Previos

$fecha = Get-Date -Format 'yyyy-MM-dd_HHmmss'
$carpetaEntorno = Join-Path $Raiz "storage\logs\pruebas-locales\$fecha-entorno"
New-Item -ItemType Directory -Force -Path $carpetaEntorno | Out-Null
$archivoEntorno = Join-Path $carpetaEntorno 'entorno.txt'

function Anotar([string]$Titulo, [scriptblock]$Bloque) {
    $anterior = $ErrorActionPreference; $ErrorActionPreference = 'Continue'
    try { $r = (& $Bloque 2>&1 | ForEach-Object { "$_" }) -join "`n" } catch { $r = "no disponible: $($_.Exception.Message)" }
    $ErrorActionPreference = $anterior
    if (-not $r) { $r = '(sin salida)' }
    "== $Titulo`n$r`n" | Out-File $archivoEntorno -Append -Encoding utf8
}

function Comando([string]$Nombre) { Get-Command $Nombre -ErrorAction SilentlyContinue | Select-Object -First 1 }

Anotar 'Windows' { (Get-CimInstance Win32_OperatingSystem | ForEach-Object { "$($_.Caption) $($_.Version) $($_.OSArchitecture)" }) }
Anotar 'PowerShell' { $PSVersionTable.PSVersion.ToString() }
Anotar 'php -v' { php -v }
Anotar 'where.exe php' { where.exe php }
Anotar 'php -m' { php -m }
Anotar 'php -i (selección)' { php -i | Select-String -Pattern '^(Loaded Configuration File|memory_limit|GD Version|libPNG Version|ZLib Version|libXML Compiled Version|libxml2 Version|SQLite Library|PDO drivers|intl.default_locale|date.timezone|ICU version|OpenSSL Library Version|Zip version|Libzip version)' }
Anotar 'composer --version' { if (Comando composer) { composer --version } else { 'composer no está en el PATH' } }
Anotar 'node --version' { if (Comando node) { node --version } else { 'node no está en el PATH' } }
Anotar 'npm --version' { if (Comando npm) { npm --version } else { 'npm no está en el PATH' } }
Anotar 'git --version' { if (Comando git) { git --version } else { 'git no está en el PATH' } }
Anotar 'MariaDB (cliente de XAMPP)' {
    $m = Comando mysql
    if ($m) { & $m.Source --version } elseif (Test-Path 'C:\xampp\mysql\bin\mysql.exe') { & 'C:\xampp\mysql\bin\mysql.exe' --version } else { 'mysql.exe no encontrado' }
}
Anotar 'Python' {
    if (Comando py) { py --version; py -c "import importlib.util as u; print('playwright', 'sí' if u.find_spec('playwright') else 'no')" }
    elseif (Comando python) { python --version } else { 'Python no está en el PATH' }
}
Anotar 'Poppler (pdftoppm)' { if (Comando pdftoppm) { pdftoppm -v } else { 'pdftoppm no está en el PATH' } }
Anotar 'Configuración en caché' { if (Test-Path (Join-Path $Raiz 'bootstrap\cache\config.php')) { 'SÍ (habría que limpiarla)' } else { 'no' } }
Write-Host "Entorno: $archivoEntorno"

# Referencia documental: los 44 entregables quedan para compararlos (fuera de Git).
$salida = Join-Path $Raiz 'storage\framework\testing\referencia-documental-windows'
if (Test-Path $salida) { Remove-Item $salida -Recurse -Force }   # solo esta carpeta de pruebas
New-Item -ItemType Directory -Force -Path $salida | Out-Null
$env:REFERENCIA_DOCUMENTAL_SALIDA = $salida
$env:REFERENCIA_DOCUMENTAL_CANDIDATA = Join-Path $salida 'candidata-windows.json'
try {
    $codigo = Ejecutar-Suite 'referencia-documental' @('-c', 'phpunit.xml', '--group', 'referencia-documental')
} finally {
    Limpiar-EntornoDePruebas
}
Write-Host "Entregables: $salida"
exit $codigo
