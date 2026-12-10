$ErrorActionPreference = 'Stop'

$sourceRoot = Split-Path -Parent $MyInvocation.MyCommand.Path
$moduleRoot = Join-Path $sourceRoot 'tableorder'
$releaseRoot = Join-Path $sourceRoot 'release'
$packagePath = Join-Path $releaseRoot 'tableorder.zip'
$manifestPath = Join-Path $moduleRoot 'package.json'

foreach ($required in @(
    $manifestPath,
    (Join-Path $moduleRoot 'TableorderModule.php'),
    (Join-Path $moduleRoot 'controllers\v1\ApiBaseController.php'),
    (Join-Path $moduleRoot 'controllers\v1\ApiController.php'),
    (Join-Path $moduleRoot 'components\CTableOrder.php'),
    (Join-Path $moduleRoot 'assets\css\table.css'),
    (Join-Path $moduleRoot 'filesupdate\smart_table.png'),
    (Join-Path $moduleRoot 'filesupdate\v101.sql'),
    (Join-Path $moduleRoot 'filesupdate\v101-update.sql')
)) {
    if (-not (Test-Path -LiteralPath $required -PathType Leaf)) {
        throw "Required package file is missing: $required"
    }
}

$manifest = Get-Content -LiteralPath $manifestPath -Raw | ConvertFrom-Json
if ($manifest.name -ne 'Karenderia Smart Table Ordering System' -or $manifest.version -ne '1.0.1' -or
    $manifest.file.Count -ne 0) {
    throw 'The package manifest does not match this package builder.'
}

New-Item -ItemType Directory -Path $releaseRoot -Force | Out-Null
if (Test-Path -LiteralPath $packagePath) {
    $resolved = [IO.Path]::GetFullPath($packagePath)
    $allowedRoot = [IO.Path]::GetFullPath($sourceRoot) + [IO.Path]::DirectorySeparatorChar
    if (-not $resolved.StartsWith($allowedRoot, [StringComparison]::OrdinalIgnoreCase)) {
        throw "Refusing to replace an archive outside the add-on source tree: $resolved"
    }
    Remove-Item -LiteralPath $resolved -Force
}

Compress-Archive -Path $moduleRoot -DestinationPath $packagePath -CompressionLevel Optimal
Write-Output "Addon Manager package created: $packagePath"
