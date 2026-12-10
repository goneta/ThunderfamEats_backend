$ErrorActionPreference = 'Stop'
Add-Type -AssemblyName System.IO.Compression.FileSystem

$sourceRoot = Split-Path -Parent (Split-Path -Parent $MyInvocation.MyCommand.Path)
$packagePath = Join-Path $sourceRoot 'release\kiosk.zip'
if (-not (Test-Path -LiteralPath $packagePath -PathType Leaf)) {
    throw "Build the package first: $packagePath"
}

function Read-ZipEntryText($entry) {
    $stream = $entry.Open()
    try {
        $reader = New-Object IO.StreamReader($stream)
        try { return $reader.ReadToEnd() } finally { $reader.Dispose() }
    } finally {
        if ($stream.CanRead) { $stream.Dispose() }
    }
}

function Get-NestedZipNames($entry) {
    $entryStream = $entry.Open()
    $memory = New-Object IO.MemoryStream
    try {
        $entryStream.CopyTo($memory)
        $memory.Position = 0
        $archive = New-Object IO.Compression.ZipArchive($memory, [IO.Compression.ZipArchiveMode]::Read, $true)
        try { return @($archive.Entries | ForEach-Object FullName) } finally { $archive.Dispose() }
    } finally {
        $entryStream.Dispose()
        $memory.Dispose()
    }
}

$outer = [IO.Compression.ZipFile]::OpenRead($packagePath)
try {
    $names = @($outer.Entries | ForEach-Object FullName)
    $requiredOuter = @(
        'kiosk/package.json',
        'kiosk/KioskModule.php',
        'kiosk/controllers/v1/ApiController.php',
        'kiosk/controllers/v1/ApiBaseController.php',
        'kiosk/filesupdate/v101.sql',
        'kiosk/filesupdate/v101-update.sql',
        'kiosk/deploy/backoffice-protected.zip',
        'kiosk/deploy/backoffice-themes.zip'
    )
    foreach ($name in $requiredOuter) {
        if ($names -notcontains $name) { throw "Outer archive is missing $name" }
    }

    $manifestEntry = $outer.GetEntry('kiosk/package.json')
    $manifest = Read-ZipEntryText $manifestEntry | ConvertFrom-Json
    if ($manifest.version -ne '1.0.1' -or $manifest.file.Count -ne 2) {
        throw 'Manifest version or nested deployment file list is incorrect.'
    }
    if ($manifest.file[0].to -ne 'backoffice/protected' -or $manifest.file[1].to -ne 'backoffice/themes') {
        throw 'Manifest extraction destinations do not match the Addon Manager installation paths.'
    }

    $protectedEntry = $outer.GetEntry('kiosk/deploy/backoffice-protected.zip')
    $protectedNames = Get-NestedZipNames $protectedEntry
    foreach ($name in @(
        'controllers/KioskController.php',
        'components/CKioskDevice.php',
        'components/CKioskSettings.php',
        'components/CKioskBanner.php',
        'models/AR_kiosk_devices.php',
        'models/AR_kiosk_banners.php'
    )) {
        if ($protectedNames -notcontains $name) { throw "Back-office code archive is missing $name" }
    }

    $themeEntry = $outer.GetEntry('kiosk/deploy/backoffice-themes.zip')
    $themeNames = Get-NestedZipNames $themeEntry
    foreach ($name in @(
        'classic/views/kiosk/settings.php',
        'classic/views/kiosk/devices.php',
        'classic/views/kiosk/banners.php',
        'classic/views/kiosk/_tabs.php'
    )) {
        if ($themeNames -notcontains $name) { throw "Merchant view archive is missing $name" }
    }

    $installSql = Read-ZipEntryText $outer.GetEntry('kiosk/filesupdate/v101.sql')
    $updateSql = Read-ZipEntryText $outer.GetEntry('kiosk/filesupdate/v101-update.sql')
    foreach ($sql in @($installSql,$updateSql)) {
        foreach ($token in @('st_kiosk_devices','st_kiosk_settings','st_kiosk_banners','kiosk_device_id','kiosk.index','kiosk.devices','kiosk.banners')) {
            if ($sql -notmatch [regex]::Escape($token)) { throw "Migration is missing required schema/menu token: $token" }
        }
    }

    $unexpected = @($names | Where-Object { $_ -match '(^|/)(\.env|k-config\.php|karenderia\.sql|.*firebase-adminsdk.*\.json)$' })
    if ($unexpected) { throw "Archive contains a local secret or database file: $($unexpected -join ', ')" }
} finally {
    $outer.Dispose()
}

Write-Output 'Kiosk Addon Manager package contract: PASS'
