$ErrorActionPreference = 'Stop'

function Test-LocalPort {
    param([int]$Port)
    try {
        $client = New-Object System.Net.Sockets.TcpClient
        $async = $client.BeginConnect('127.0.0.1', $Port, $null, $null)
        $connected = $async.AsyncWaitHandle.WaitOne(500, $false)
        if ($connected -and $client.Connected) {
            $client.EndConnect($async)
            $client.Close()
            return $true
        }
        $client.Close()
    } catch {}
    return $false
}

$pgBin = Join-Path $env:USERPROFILE 'scoop\apps\postgresql\current\bin'
$pgData = Join-Path $env:USERPROFILE 'scoop\persist\postgresql\data'
$pgLog = Join-Path $pgData 'postgresql.log'

$redisServer = Join-Path $env:USERPROFILE 'scoop\shims\redis-server.exe'
$redisDir = Join-Path $env:USERPROFILE 'scoop\persist\redis'
$redisCli = Join-Path $env:USERPROFILE 'scoop\shims\redis-cli.exe'

# 1. Start PostgreSQL if not running
if (Test-LocalPort -Port 5432) {
    Write-Host '[OK] PostgreSQL sudah berjalan di 127.0.0.1:5432' -ForegroundColor Green
} else {
    Write-Host '[...] Menjalankan PostgreSQL...' -ForegroundColor Cyan
    & "$pgBin\pg_ctl.exe" -D "$pgData" -l "$pgLog" start | Out-Null
    Start-Sleep -Seconds 2
    if (Test-LocalPort -Port 5432) {
        Write-Host '[OK] PostgreSQL berhasil dijalankan di 127.0.0.1:5432' -ForegroundColor Green
    } else {
        Write-Host "[GAGAL] PostgreSQL tidak merespons di port 5432. Cek log: $pgLog" -ForegroundColor Red
        exit 1
    }
}

# 2. Start Redis if not running
if (Test-LocalPort -Port 6379) {
    $ping = & "$redisCli" ping 2>$null
    Write-Host "[OK] Redis sudah berjalan di 127.0.0.1:6379 ($ping)" -ForegroundColor Green
} else {
    Write-Host '[...] Menjalankan Redis...' -ForegroundColor Cyan
    if (-not (Test-Path $redisDir)) {
        New-Item -ItemType Directory -Force -Path $redisDir | Out-Null
    }
    Start-Process -FilePath $redisServer -ArgumentList @('--dir', $redisDir, '--appendonly', 'yes') -WindowStyle Hidden
    Start-Sleep -Seconds 2
    if (Test-LocalPort -Port 6379) {
        $ping = & "$redisCli" ping 2>$null
        Write-Host "[OK] Redis berhasil dijalankan di 127.0.0.1:6379 ($ping)" -ForegroundColor Green
    } else {
        Write-Host '[GAGAL] Redis tidak merespons di port 6379.' -ForegroundColor Red
        exit 1
    }
}
