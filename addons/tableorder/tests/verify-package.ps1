$ErrorActionPreference = 'Stop'
Add-Type -AssemblyName System.IO.Compression.FileSystem

$sourceRoot = Split-Path -Parent (Split-Path -Parent $MyInvocation.MyCommand.Path)
$packagePath = Join-Path $sourceRoot 'release\tableorder.zip'
if (-not (Test-Path -LiteralPath $packagePath -PathType Leaf)) {
    throw "Build the package first: $packagePath"
}

$archive = [IO.Compression.ZipFile]::OpenRead($packagePath)
try {
    $names = @($archive.Entries | ForEach-Object FullName)
    foreach ($required in @(
        'tableorder/package.json',
        'tableorder/TableorderModule.php',
        'tableorder/controllers/v1/ApiBaseController.php',
        'tableorder/controllers/v1/ApiController.php',
        'tableorder/components/CTableOrder.php',
        'tableorder/assets/css/table.css',
        'tableorder/filesupdate/smart_table.png',
        'tableorder/filesupdate/v101.sql',
        'tableorder/filesupdate/v101-update.sql'
    )) {
        if ($names -notcontains $required) { throw "Archive is missing $required" }
    }

    $unsafe = @($names | Where-Object { $_ -match '(^|/)(\.env(\..*)?|k-config\.php|karenderia\.sql|.*firebase-adminsdk.*\.json|id_rsa|id_ed25519|.*\.(pem|key|p12|pfx|log|dump))$' })
    if ($unsafe) { throw "Archive contains a local secret or machine file: $($unsafe -join ', ')" }
    if ($names | Where-Object { $_ -match '(^|/)(AGENTS\.md|.*\.pdf|IndexController\.phps)$' }) {
        throw 'Repository docs, vendor manual, or non-executable PHP snapshot leaked into the package.'
    }

    $stream = $archive.GetEntry('tableorder/package.json').Open()
    try {
        $reader = New-Object IO.StreamReader($stream)
        try { $manifest = $reader.ReadToEnd() | ConvertFrom-Json } finally { $reader.Dispose() }
    } finally {
        if ($stream.CanRead) { $stream.Dispose() }
    }
    $expectedUuid = 'K2ccf1CopNb6K67Pt+Y8HJ6sBhOsQMq3vP27txOujZuUkPWxCwUu4GbFN3zZ8x+hvG7S5DHOC/5+fhiR025e+MMFHuCw50+AkgLbscMAqpB8uUeUFJw='
    if ($manifest.version -ne '1.0.1' -or $manifest.uuid -ne $expectedUuid -or $manifest.file.Count -ne 0) {
        throw 'Archive manifest version or copy list is invalid.'
    }

    foreach ($path in @('tableorder/filesupdate/v101.sql','tableorder/filesupdate/v101-update.sql')) {
        $sqlStream = $archive.GetEntry($path).Open()
        try {
            $reader = New-Object IO.StreamReader($sqlStream)
            try { $sql = $reader.ReadToEnd() } finally { $reader.Dispose() }
        } finally {
            if ($sqlStream.CanRead) { $sqlStream.Dispose() }
        }
        if (($sql.Trim().TrimEnd(';').Split(';').Count) -ne 1) {
            throw "Migration must contain exactly one SQL statement: $path"
        }
        if ($sql -notmatch [regex]::Escape($expectedUuid)) {
            throw "Migration UUID does not match the add-on manifest: $path"
        }
    }
} finally {
    $archive.Dispose()
}

Write-Output 'Smart Table Ordering Addon Manager package contract: PASS'
