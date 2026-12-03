$ErrorActionPreference = "Stop"

$projectRoot = Split-Path -Parent $MyInvocation.MyCommand.Path
$portablePhpDirectory = Join-Path $projectRoot "tools\php"
$portablePhp = Join-Path $portablePhpDirectory "php.exe"
$phpCommand = Get-Command php -ErrorAction SilentlyContinue
$usingPortablePhp = -not [bool]$phpCommand
$phpPath = if ($phpCommand) { $phpCommand.Source } else { $portablePhp }
$phpIni = if ($usingPortablePhp -and (Test-Path -LiteralPath (Join-Path $portablePhpDirectory "php.ini"))) {
    Join-Path $portablePhpDirectory "php.ini"
} else {
    $null
}

if (-not (Test-Path -LiteralPath $phpPath)) {
    $phpVersion = "8.4.28"
    $downloadUrl = "https://downloads.php.net/~windows/releases/php-$phpVersion-nts-Win32-vs17-x64.zip"
    $expectedHash = "c1f9280588b7b6ad7b518969022f0b0175f106fab9d0639ad0e4ce7cd47ac1ed"
    $archivePath = Join-Path $env:TEMP "php-$phpVersion-nts-Win32-vs17-x64.zip"

    Write-Host "PHP CLI was not found. Downloading the verified PHP $phpVersion runtime..."
    try {
        Invoke-WebRequest -Uri $downloadUrl -OutFile $archivePath

        $actualHash = (Get-FileHash -LiteralPath $archivePath -Algorithm SHA256).Hash.ToLowerInvariant()
        if ($actualHash -ne $expectedHash) {
            throw "The PHP download checksum did not match."
        }

        New-Item -ItemType Directory -Path $portablePhpDirectory -Force | Out-Null
        Expand-Archive -LiteralPath $archivePath -DestinationPath $portablePhpDirectory -Force
    } finally {
        if (Test-Path -LiteralPath $archivePath) {
            Remove-Item -LiteralPath $archivePath -Force
        }
    }

    $phpPath = $portablePhp
}

if ($usingPortablePhp) {
    $phpIni = Join-Path $portablePhpDirectory "php.ini"
}

if ($phpIni -and -not (Test-Path -LiteralPath $phpIni)) {
    # This project only needs SQLite locally, so the portable runtime stays minimal.
    $extensionDirectory = (Join-Path $portablePhpDirectory "ext").Replace("\", "/")
    @"
extension_dir="$extensionDirectory"
extension=sqlite3
extension=pdo_sqlite
"@ | Set-Content -LiteralPath $phpIni -Encoding ASCII
}

$phpArguments = @()
if ($phpIni) {
    $phpArguments += @("-c", $phpIni)
}

$phpModules = & $phpPath @phpArguments -m 2>&1
if ($LASTEXITCODE -ne 0 -or $phpModules -notcontains "pdo_sqlite") {
    throw "PHP is installed, but PDO SQLite is unavailable. Check your PHP extensions and try again."
}

Set-Location $projectRoot
Write-Host "Starting X-PECS at http://127.0.0.1:8000"
Write-Host "Press Ctrl+C to stop the server."
& $phpPath @phpArguments -S 127.0.0.1:8000 -t $projectRoot
exit $LASTEXITCODE
