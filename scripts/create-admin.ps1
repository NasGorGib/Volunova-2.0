param([string]$PhpBinary = 'php')
$ErrorActionPreference = 'Stop'
$username = Read-Host 'Username Admin baru'
$email = Read-Host 'Email Admin'
$securePassword = Read-Host 'Kata sandi Admin (minimal 8 karakter, huruf kapital dan karakter spesial)' -AsSecureString
$confirmation = Read-Host 'Ulangi kata sandi Admin' -AsSecureString
$password = [System.Net.NetworkCredential]::new('', $securePassword).Password
$confirmedPassword = [System.Net.NetworkCredential]::new('', $confirmation).Password
$previousEncoding = $OutputEncoding
try {
    $OutputEncoding = [System.Text.UTF8Encoding]::new($false)
    if ($password -cne $confirmedPassword) { throw 'Konfirmasi kata sandi tidak cocok.' }
    $password | & $PhpBinary (Join-Path $PSScriptRoot 'create-admin.php') "--username=$username" "--email=$email" --password-stdin
    if ($LASTEXITCODE -ne 0) { throw 'Akun Admin belum dibuat. Periksa pesan di atas.' }
} finally {
    $OutputEncoding = $previousEncoding
    $password = $null
    $confirmedPassword = $null
    $securePassword.Dispose()
    $confirmation.Dispose()
}
