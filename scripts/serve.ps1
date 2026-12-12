# Menjalankan API, worker queue, dan scheduler untuk pengembangan.
$ErrorActionPreference = 'Stop'

Write-Host 'API: http://localhost:8000'
Write-Host 'OpenAPI: http://localhost:8000/docs/api'

Start-Process -FilePath 'php' -ArgumentList @('artisan', 'queue:work', '--tries=3') -WindowStyle Minimized
Start-Process -FilePath 'php' -ArgumentList @('artisan', 'schedule:work') -WindowStyle Minimized

php artisan serve --host=127.0.0.1 --port=8000
