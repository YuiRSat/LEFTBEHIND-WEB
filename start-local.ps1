$ErrorActionPreference = 'Stop'

$phpCommand = Get-Command php -ErrorAction SilentlyContinue
if ($phpCommand -and $phpCommand.Source -notlike '*\Microsoft\WindowsApps\php.exe') {
    $phpPath = $phpCommand.Source
} else {
    $phpPath = Join-Path $env:LOCALAPPDATA 'Microsoft\WinGet\Packages\PHP.PHP.8.3_Microsoft.Winget.Source_8wekyb3d8bbwe\php.exe'
}
if (-not (Test-Path $phpPath)) {
    throw 'PHP 8.3 or newer is required. Install PHP and Composer, then run this script again.'
}
$phpRoot = Split-Path $phpPath
$composerRoot = 'C:\ProgramData\ComposerSetup\bin'
$env:Path = "$phpRoot;$composerRoot;$env:Path"

$phpIniPath = Join-Path $phpRoot 'php.ini'
if (-not (Test-Path $phpIniPath)) {
    Copy-Item (Join-Path $phpRoot 'php.ini-development') $phpIniPath
}
$phpExtensionDirectory = (Join-Path $phpRoot 'ext').Replace('\', '/')
$phpConfig = Get-Content -LiteralPath $phpIniPath -Raw
$phpConfig = [regex]::Replace($phpConfig, '(?m)^\s*extension_dir\s*=\s*"[^"]*"\s*$', "extension_dir = `"$phpExtensionDirectory`"")
foreach ($extension in @('fileinfo', 'pdo_sqlite', 'sqlite3', 'zip')) {
    $phpConfig = [regex]::Replace($phpConfig, "(?m)^;extension=$extension\s*$", "extension=$extension")
}
Set-Content -LiteralPath $phpIniPath -Value $phpConfig -Encoding ascii

$phpVersion = & $phpPath -r 'echo PHP_VERSION;'
if ([version]$phpVersion -lt [version]'8.3') { throw 'PHP 8.3 or newer is required.' }
if (-not ((& $phpPath -m) -contains 'pdo_sqlite')) {
    throw 'PHP could not load pdo_sqlite. Check the PHP installation and try again.'
}
if (-not (Get-Command composer -ErrorAction SilentlyContinue)) {
    throw 'Composer is required. Install Composer, then run this script again.'
}

if (-not (Test-Path '.env')) { Copy-Item '.env.example' '.env' }
if (-not (Test-Path 'database/database.sqlite')) { New-Item -ItemType File -Path 'database/database.sqlite' | Out-Null }
if (-not (Test-Path 'vendor/autoload.php')) {
    composer install
    if ($LASTEXITCODE -ne 0) { throw 'Composer could not install the project dependencies.' }
}

$envContent = Get-Content '.env' -Raw
if ($envContent -match '(?m)^APP_KEY=$') {
    php artisan key:generate
    if ($LASTEXITCODE -ne 0) { throw 'Could not generate the Laravel app key.' }
}
php artisan migrate --seed --force
if ($LASTEXITCODE -ne 0) { throw 'Database setup failed.' }
php artisan serve --host=127.0.0.1 --port=8000
