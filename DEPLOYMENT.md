# ADRIN — Production VPS Deployment Guide (Laravel 12 + Filament + MySQL)

## 1. Server Requirements
- Ubuntu 22.04/24.04 LTS + Nginx + PHP 8.3/8.4/8.5 (`php-fpm`, `intl`, `zip`, `pdo_mysql`, `mbstring`, `curl`, `xml`, `bcmath`, `gd`)
- MySQL 8.0+
- Composer 2 & Node.js 20+

## 2. Production `.env` (MySQL)
```env
APP_NAME="ADRIN"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://adrin.ma

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=adrin_production
DB_USERNAME=adrin_user
DB_PASSWORD=CHANGE_ME_STRONG_PASSWORD

SESSION_DRIVER=database
CACHE_STORE=database
QUEUE_CONNECTION=database
```

## 3. Deploy Commands
```bash
composer install --no-dev --optimize-autoloader
php artisan key:generate --force
php artisan storage:link
php artisan migrate --force
php artisan db:seed --class=AdrinSeeder --force
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

## 4. Admin Credentials (Change immediately after first login)
- URL: `/admin`
- Email: `admin@adrin.ma`
- Initial Password: `Adrin@2026!`
- Configure **Meta Pixel**, **TikTok Pixel**, **Telegram Bot**, and **WhatsApp** in **Paramètres, Pixels & SEO**.
