# Portable PHP + Composer + Laravel (Windows, без winget/choco)
$ErrorActionPreference = 'Stop'
$root = Split-Path $PSScriptRoot -Parent
if (-not (Test-Path (Join-Path $root 'tools\php\php.exe'))) {
    & (Join-Path $root 'scripts\install-php-composer.ps1')
}

$php = Join-Path $root 'tools\php\php.exe'
$composer = Join-Path $root 'tools\composer\composer.phar'
Set-Location (Join-Path $root 'laravel')

if (-not (Test-Path 'vendor')) {
    & $php $composer install --no-interaction
}
if (-not (Test-Path '.env')) {
    Copy-Item '.env.example' '.env'
    & $php artisan key:generate
}
& $php artisan migrate --force
& $php artisan db:seed --force
& $php artisan test

Write-Host 'OK. Run: php artisan serve  (from laravel/)'
