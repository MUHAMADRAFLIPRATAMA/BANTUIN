# Menyalakan PostgreSQL (cluster dev) dan Redis portabel untuk pengembangan lokal.
$ErrorActionPreference = 'Stop'

$pgBin = 'C:\Program Files\PostgreSQL\18\bin'
$pgData = 'C:\kampusjasa-dev\pgdata'
$redisDir = 'C:\kampusjasa-dev\tools\redis'
$pgPort = 5433

$pgListening = (netstat -ano | Select-String ":$pgPort .*LISTENING") -ne $null

if (-not $pgListening) {
    Write-Host "Menyalakan PostgreSQL di port $pgPort..."
    Start-Process -FilePath "$pgBin\postgres.exe" `
        -ArgumentList @('-D', $pgData, '-p', "$pgPort", '-c', 'listen_addresses=127.0.0.1') `
        -WindowStyle Hidden `
        -RedirectStandardError "$pgData\stderr.log" `
        -RedirectStandardOutput "$pgData\stdout.log"
    Start-Sleep -Seconds 4
} else {
    Write-Host "PostgreSQL sudah berjalan di port $pgPort."
}

$redisReady = $false
try {
    $redisReady = (& "$redisDir\redis-cli.exe" ping 2>$null) -eq 'PONG'
} catch {
    $redisReady = $false
}

if (-not $redisReady) {
    Write-Host 'Menyalakan Redis di port 6379...'
    Start-Process -FilePath "$redisDir\redis-server.exe" `
        -ArgumentList @('--port', '6379', '--save', '""', '--appendonly', 'no') `
        -WindowStyle Hidden
    Start-Sleep -Seconds 2
} else {
    Write-Host 'Redis sudah berjalan di port 6379.'
}

& "$pgBin\psql.exe" -w -h 127.0.0.1 -p $pgPort -U kampusjasa -d kampusjasa -tAc 'select 1' | Out-Null
if ($LASTEXITCODE -eq 0) {
    Write-Host 'Database kampusjasa siap.'
} else {
    Write-Warning 'Database belum dapat dihubungi. Periksa log PostgreSQL.'
}

Write-Host 'Infrastruktur dev siap. Jalankan: php artisan serve'
