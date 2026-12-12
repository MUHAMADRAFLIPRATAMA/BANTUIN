# Mematikan PostgreSQL (cluster dev) dan Redis portabel.
$ErrorActionPreference = 'Continue'

$pgBin = 'C:\Program Files\PostgreSQL\18\bin'
$pgData = 'C:\kampusjasa-dev\pgdata'
$redisDir = 'C:\kampusjasa-dev\tools\redis'

if (Test-Path $pgData) {
    & "$pgBin\pg_ctl.exe" -D $pgData -m fast stop
}

if (Test-Path "$redisDir\redis-cli.exe") {
    & "$redisDir\redis-cli.exe" shutdown nosave 2>$null
}

Write-Host 'Infrastruktur dev dimatikan.'
