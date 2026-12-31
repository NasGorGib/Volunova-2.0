param(
    [ValidateRange(1024, 65535)]
    [int]$Port = 8001,
    [string]$PhpBinary = $env:VOLUNOVA_PHP_BINARY
)

$ErrorActionPreference = 'Stop'
$projectRoot = [System.IO.Path]::GetFullPath((Join-Path $PSScriptRoot '..'))
$manifestPath = Join-Path $projectRoot 'tmp/testing-preparation/manual-current.json'
if (-not (Test-Path -LiteralPath $manifestPath -PathType Leaf)) {
    throw 'Database uji manual belum disiapkan. Selesaikan langkah 3 terlebih dahulu.'
}

$manualConfig = Get-Content -LiteralPath $manifestPath -Raw | ConvertFrom-Json
if ($manualConfig.runId -notmatch '^[0-9]{8}_[a-f0-9]{8}$' -or
    $manualConfig.database -cne ('volunova_manual_' + $manualConfig.runId) -or
    $manualConfig.restoreVerified -ne $true -or
    $manualConfig.sourceUnchanged -ne $true) {
    throw 'Manifest pengujian manual tidak valid. Database utama tidak dipilih.'
}

if ([string]::IsNullOrWhiteSpace($PhpBinary)) {
    $PhpBinary = $manualConfig.phpBinary
}
if (-not (Test-Path -LiteralPath $PhpBinary -PathType Leaf)) {
    throw 'PHP pengujian tidak ditemukan. Isi VOLUNOVA_PHP_BINARY atau parameter -PhpBinary.'
}

$sessionDirectory = Join-Path $projectRoot ('tmp/testing-preparation/manual-' + $manualConfig.runId + '/sessions')
if (-not (Test-Path -LiteralPath $sessionDirectory -PathType Container)) {
    throw 'Direktori sesi pengujian belum tersedia.'
}
$sessionName = 'VNMANUAL' + $manualConfig.runId.Substring(9).ToUpperInvariant()

# Pilihan basis data berlaku selama server pengembangan ini berjalan di terminal.
# Nama kuki dan berkas sesi yang terpisah menjaga sesi uji tetap terisolasi dari situs Laragon utama.
$previousDatabase = [Environment]::GetEnvironmentVariable('VOLUNOVA_DB_NAME', 'Process')
try {
    $env:VOLUNOVA_DB_NAME = $manualConfig.database
    Write-Host ('Database pengujian: ' + $manualConfig.database)
    Write-Host ('Buka http://127.0.0.1:' + $Port + '/')
    Write-Host 'Biarkan terminal ini terbuka. Tekan Ctrl+C untuk menghentikan server.'
    & $PhpBinary '-d' ('session.save_path=' + $sessionDirectory) '-d' ('session.name=' + $sessionName) '-d' 'session.use_strict_mode=1' '-S' ('127.0.0.1:' + $Port) '-t' (Join-Path $projectRoot 'public')
} finally {
    if ($null -eq $previousDatabase) {
        Remove-Item Env:VOLUNOVA_DB_NAME -ErrorAction SilentlyContinue
    } else {
        $env:VOLUNOVA_DB_NAME = $previousDatabase
    }
}
