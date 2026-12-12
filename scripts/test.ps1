# Menjalankan seluruh pemeriksaan kualitas dan tes.
$ErrorActionPreference = 'Stop'

php artisan test
if ($LASTEXITCODE -ne 0) { exit $LASTEXITCODE }

& .\vendor\bin\pint --test
if ($LASTEXITCODE -ne 0) { exit $LASTEXITCODE }

& .\vendor\bin\phpstan analyse --memory-limit=1G --no-progress
exit $LASTEXITCODE
