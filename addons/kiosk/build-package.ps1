$ErrorActionPreference = 'Stop'

$sourceRoot = Split-Path -Parent $MyInvocation.MyCommand.Path
$moduleRoot = Join-Path $sourceRoot 'kiosk'
$protectedSource = Join-Path $sourceRoot 'deploy\backoffice-protected'
$themeSource = Join-Path $sourceRoot 'deploy\backoffice-themes'
$nestedDeploy = Join-Path $moduleRoot 'deploy'
$releaseRoot = Join-Path $sourceRoot 'release'
$protectedZip = Join-Path $nestedDeploy 'backoffice-protected.zip'
$themeZip = Join-Path $nestedDeploy 'backoffice-themes.zip'
$packageZip = Join-Path $releaseRoot 'kiosk.zip'

foreach ($required in @(
    (Join-Path $moduleRoot 'KioskModule.php'),
    (Join-Path $moduleRoot 'package.json'),
    (Join-Path $moduleRoot 'filesupdate\v101.sql'),
    (Join-Path $moduleRoot 'filesupdate\v101-update.sql'),
    (Join-Path $protectedSource 'controllers\KioskController.php'),
    (Join-Path $themeSource 'classic\views\kiosk\settings.php'),
    (Join-Path $themeSource 'classic\views\kiosk\devices.php'),
    (Join-Path $themeSource 'classic\views\kiosk\banners.php')
)) {
    if (-not (Test-Path -LiteralPath $required -PathType Leaf)) {
        throw "Required package file is missing: $required"
    }
}

$manifest = Get-Content -LiteralPath (Join-Path $moduleRoot 'package.json') -Raw | ConvertFrom-Json
if ($manifest.version -ne '1.0.1' -or $manifest.file.Count -ne 2) {
    throw 'The package manifest version or deployment file list does not match this builder.'
}

New-Item -ItemType Directory -Path $nestedDeploy,$releaseRoot -Force | Out-Null
foreach ($archive in @($protectedZip,$themeZip,$packageZip)) {
    if (Test-Path -LiteralPath $archive) {
        $resolved = [IO.Path]::GetFullPath($archive)
        $allowedRoot = [IO.Path]::GetFullPath($sourceRoot) + [IO.Path]::DirectorySeparatorChar
        if (-not $resolved.StartsWith($allowedRoot, [StringComparison]::OrdinalIgnoreCase)) {
            throw "Refusing to replace an archive outside the add-on source tree: $resolved"
        }
        Remove-Item -LiteralPath $resolved -Force
    }
}

Compress-Archive -Path (Join-Path $protectedSource '*') -DestinationPath $protectedZip -CompressionLevel Optimal
Compress-Archive -Path (Join-Path $themeSource '*') -DestinationPath $themeZip -CompressionLevel Optimal
Compress-Archive -Path $moduleRoot -DestinationPath $packageZip -CompressionLevel Optimal

Add-Type -AssemblyName System.IO.Compression.FileSystem
$outer = [IO.Compression.ZipFile]::OpenRead($packageZip)
try {
    $paths = @($outer.Entries | ForEach-Object FullName)
    foreach ($expected in @(
        'kiosk/package.json',
        'kiosk/filesupdate/v101.sql',
        'kiosk/filesupdate/v101-update.sql',
        'kiosk/deploy/backoffice-protected.zip',
        'kiosk/deploy/backoffice-themes.zip'
    )) {
        if ($paths -notcontains $expected) {
            throw "Generated Addon Manager ZIP is missing $expected"
        }
    }
} finally {
    $outer.Dispose()
}

Write-Output "Addon Manager package created: $packageZip"
