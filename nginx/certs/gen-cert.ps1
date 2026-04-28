# PowerShell helper to generate a self-signed cert for nsa.local using openssl
# from Git for Windows or WSL. If neither is installed, run gen-cert.sh in WSL.
param([string]$CN = "nsa.local")

$dir = Split-Path -Parent $PSCommandPath
$crt = Join-Path $dir "server.crt"
$key = Join-Path $dir "server.key"

if ((Test-Path $crt) -and (Test-Path $key)) {
    Write-Host "[gen-cert] cert already exists — delete server.crt/server.key to regenerate."
    exit 0
}

$openssl = Get-Command openssl -ErrorAction SilentlyContinue
if (-not $openssl) {
    Write-Error "openssl not found. Install Git for Windows (which ships openssl) or run gen-cert.sh inside WSL."
    exit 1
}

& openssl req -x509 -newkey rsa:2048 -nodes -days 365 `
    -subj "/C=RO/O=NSA2026/CN=$CN" `
    -addext "subjectAltName = DNS:$CN,DNS:localhost,IP:127.0.0.1" `
    -keyout $key -out $crt

Write-Host "[gen-cert] wrote $crt and $key (CN=$CN)"
