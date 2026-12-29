$ErrorActionPreference = 'Continue'

$pgBin = Join-Path $env:USERPROFILE 'scoop\apps\postgresql\current\bin'
$pgData = Join-Path $env:USERPROFILE 'scoop\persist\postgresql\data'
$redisCli = Join-Path $env:USERPROFILE 'scoop\shims\redis-cli.exe'

# 1. Stop Redis gracefully
if (Test-Path $redisCli) {
    $result = & "$redisCli" shutdown 2>&1
    if ($LASTEXITCODE -eq 0) {
        Write-Host '[OK] Redis berhasil dihentikan.' -ForegroundColor Green
    } else {
        Write-Host '[INFO] Redis tidak sedang berjalan.' -ForegroundColor Yellow
    }
}

# 2. Stop PostgreSQL gracefully
if (Test-Path "$pgBin\pg_ctl.exe") {
    & "$pgBin\pg_ctl.exe" -D "$pgData" stop -m fast 2>&1 | Out-Host
    if ($LASTEXITCODE -eq 0) {
        Write-Host '[OK] PostgreSQL berhasil dihentikan.' -ForegroundColor Green
    } else {
        Write-Host '[INFO] PostgreSQL tidak sedang berjalan.' -ForegroundColor Yellow
    }
}
