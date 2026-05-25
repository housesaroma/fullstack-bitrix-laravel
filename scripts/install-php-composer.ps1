$ErrorActionPreference = 'Stop'
$tools = 'C:\Users\ASUS\fullstack-bitrix-laravel-test\tools'
$phpDir = Join-Path $tools 'php'
$composerDir = Join-Path $tools 'composer'
New-Item -ItemType Directory -Force -Path $phpDir, $composerDir | Out-Null

$releases = Invoke-RestMethod 'https://windows.php.net/downloads/releases/releases.json'
$zipName = $releases.'8.3'.'nts-vs16-x64'.zip.path
if (-not $zipName) {
    $zipName = $releases.'8.4'.'nts-vs16-x64'.zip.path
}
$phpUrl = "https://windows.php.net/downloads/releases/$zipName"
Write-Host "PHP package: $zipName"

$phpZip = Join-Path $env:TEMP 'php.zip'
Write-Host "Downloading PHP from $phpUrl ..."
Invoke-WebRequest -Uri $phpUrl -OutFile $phpZip -UseBasicParsing
if (Test-Path $phpDir) { Remove-Item $phpDir -Recurse -Force }
New-Item -ItemType Directory -Force -Path $phpDir | Out-Null
Expand-Archive -Path $phpZip -DestinationPath $phpDir -Force
Remove-Item $phpZip -Force

# PHP extracts into subfolder sometimes - flatten if needed
$sub = Get-ChildItem $phpDir -Directory | Select-Object -First 1
if ($sub -and -not (Test-Path (Join-Path $phpDir 'php.exe'))) {
    Get-ChildItem $sub.FullName | Move-Item -Destination $phpDir -Force
    Remove-Item $sub.FullName -Force -ErrorAction SilentlyContinue
}

$ini = Join-Path $phpDir 'php.ini-development'
$iniDest = Join-Path $phpDir 'php.ini'
Copy-Item $ini $iniDest -Force
@"

extension_dir = "ext"
extension=curl
extension=fileinfo
extension=mbstring
extension=openssl
extension=pdo_sqlite
extension=sqlite3
extension=tokenizer
extension=xml
extension=zip
"@ | Add-Content $iniDest

$composerPhar = Join-Path $composerDir 'composer.phar'
Write-Host 'Downloading Composer...'
Invoke-WebRequest -Uri 'https://getcomposer.org/download/latest-stable/composer.phar' -OutFile $composerPhar -UseBasicParsing

$phpExe = Join-Path $phpDir 'php.exe'
& $phpExe -v
& $phpExe $composerPhar --version
Write-Host 'Done.'
