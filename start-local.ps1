Set-Location "$PSScriptRoot\public"
Write-Host "Starting ADRIN (Laravel 12 + Filament) on http://127.0.0.1:8088 ..." -ForegroundColor Cyan
php -d extension=intl -S 127.0.0.1:8088 ..\vendor\laravel\framework\src\Illuminate\Foundation\resources\server.php
