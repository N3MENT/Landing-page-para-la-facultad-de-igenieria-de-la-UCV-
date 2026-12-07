# ============================================================
# Script de inicio rápido - Entorno de prueba Facultad de Ingeniería
# Ejecutar: .\iniciar_prueba.ps1 (PowerShell)
# ============================================================

Write-Host "=== Facultad de Ingeniería - Entorno de Prueba ===" -ForegroundColor Cyan
Write-Host ""

# Verificar si PHP está disponible
$phpPath = Get-Command php -ErrorAction SilentlyContinue
if (-not $phpPath) {
    Write-Host "ERROR: PHP no encontrado en el PATH." -ForegroundColor Red
    Write-Host "Instale PHP 5.2+ o use un servidor con PHP." -ForegroundColor Yellow
    Write-Host ""
    Read-Host "Presione Enter para salir"
    exit
}

Write-Host "PHP encontrado: $($phpPath.Source)" -ForegroundColor Green
Write-Host ""

# Puerto para el servidor
$puerto = 8000
$url = "http://localhost:$puerto"

Write-Host "Levantando servidor PHP en $url ..." -ForegroundColor Cyan
Write-Host ""

# Abrir navegador después de 2 segundos
Start-Sleep -Seconds 2
Start-Process "$url/prueba_php.php"

# Iniciar servidor PHP embebido
php -S localhost:$puerto