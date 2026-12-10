$ErrorActionPreference = 'Stop'
Add-Type -AssemblyName System.IO.Compression.FileSystem

$sourceRoot = Split-Path -Parent (Split-Path -Parent $MyInvocation.MyCommand.Path)
$packagePath = Join-Path $sourceRoot 'release\MenuCloneModules.zip'
if (-not (Test-Path -LiteralPath $packagePath -PathType Leaf)) {
    throw "Build the package first: $packagePath"
}

$archive = [IO.Compression.ZipFile]::OpenRead($packagePath)
try {
    $names = @($archive.Entries | ForEach-Object FullName)
    foreach ($required in @(
        'MenuCloneModules/package.json',
        'MenuCloneModules/CScrapmenu.php',
        'MenuCloneModules/ScrapmenuController.php',
        'MenuCloneModules/filesupdate/menuclone_banner.png',
        'MenuCloneModules/filesupdate/v101.sql',
        'MenuCloneModules/filesupdate/v101-update.sql'
    )) {
        if ($names -notcontains $required) { throw "Archive is missing $required" }
    }
    if ($names | Where-Object { $_ -match '(^|/)AGENTS\.md$' }) {
        throw 'Repository-only AGENTS.md instructions must not be deployed with the runtime module.'
    }

    $unsafe = @($names | Where-Object { $_ -match '(^|/)(\.env(\..*)?|k-config\.php|karenderia\.sql|.*firebase-adminsdk.*\.json|id_rsa|id_ed25519|.*\.(pem|key|p12|pfx|log|dump))$' })
    if ($unsafe) { throw "Archive contains a local secret or machine file: $($unsafe -join ', ')" }

    $manifestStream = $archive.GetEntry('MenuCloneModules/package.json').Open()
    try {
        $reader = New-Object IO.StreamReader($manifestStream)
        try { $manifest = $reader.ReadToEnd() | ConvertFrom-Json } finally { $reader.Dispose() }
    } finally {
        if ($manifestStream.CanRead) { $manifestStream.Dispose() }
    }
    if ($manifest.version -ne '1.0.1' -or $manifest.file.Count -ne 2) {
        throw 'Archive manifest version or copy list is invalid.'
    }
} finally {
    $archive.Dispose()
}

Write-Output 'Menu Clone Addon Manager package contract: PASS'
