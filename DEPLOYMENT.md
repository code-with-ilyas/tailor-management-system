# Bespoke Tailor Management System — Live Server Deployment Checklist

## 1. Environment (`.env`)
- Set `APP_ENV=production`
- Set `APP_DEBUG=false`
- Set `APP_URL=https://your-domain.com`
- Set `APP_NAME="Bespoke Tailor"`
- Configure MySQL (`DB_HOST`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`)
- Optional Stripe keys (`STRIPE_KEY`, `STRIPE_SECRET`) for online card checkout

## 2. Server Setup Commands
```bash
composer install --no-dev --optimize-autoloader
npm install && npm run build
php artisan storage:link
php artisan migrate --force
php artisan db:seed --class=AdminUserSeeder
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

## 3. File Permissions
- Ensure `storage/` and `bootstrap/cache/` and `public/uploads/` are writable (`chmod -R 775`).

## 4. Cron Job (Daily Automatic Database Backup at 02:00 AM)
Add this cron entry on your server:
```cron
* * * * * cd /path/to/tailor-management-system && php artisan schedule:run >> /dev/null 2>&1
```

## 5. Manual Backup Command
```bash
php artisan db:backup
```
Backups are stored in `storage/app/backups/`.
