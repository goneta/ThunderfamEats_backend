$ErrorActionPreference = 'Stop'

$sourceRoot = Split-Path -Parent $MyInvocation.MyCommand.Path
$moduleRoot = Join-Path $sourceRoot 'MenuCloneModules'
$releaseRoot = Join-Path $sourceRoot 'release'
$packagePath = Join-Path $releaseRoot 'MenuCloneModules.zip'
$manifestPath = Join-Path $moduleRoot 'package.json'

foreach ($required in @(
    $manifestPath,
    (Join-Path $moduleRoot 'CScrapmenu.php'),
    (Join-Path $moduleRoot 'ScrapmenuController.php'),
    (Join-Path $moduleRoot 'filesupdate\menuclone_banner.png'),
    (Join-Path $moduleRoot 'filesupdate\v101.sql'),
    (Join-Path $moduleRoot 'filesupdate\v101-update.sql')
)) {
    if (-not (Test-Path -LiteralPath $required -PathType Leaf)) {
        throw "Required package file is missing: $required"
    }
}

$manifest = Get-Content -LiteralPath $manifestPath -Raw | ConvertFrom-Json
if ($manifest.name -ne 'Karenderia MenuClone' -or $manifest.version -ne '1.0.1' -or $manifest.file.Count -ne 2) {
    throw 'Manifest name, version, or deployment file list does not match the package builder.'
}
if ($manifest.file[0].file -ne 'CScrapmenu.php' -or $manifest.file[0].to -ne 'protected/components/CScrapmenu.php' -or
    $manifest.file[1].file -ne 'ScrapmenuController.php' -or $manifest.file[1].to -ne 'protected/controllers/ScrapmenuController.php') {
    throw 'Manifest copy paths do not match the front application layout.'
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
