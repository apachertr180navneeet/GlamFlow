# GlamFlow — Production Deployment Guide

## Pre-Deployment Checklist
1. Set `APP_ENV=production` and `APP_DEBUG=false` in `.env`.
2. Configure queue worker (`QUEUE_CONNECTION=database` or `redis`) for async notifications and campaigns.
3. Configure SMTP, WhatsApp, and SMS credentials in System Settings / `.env`.
4. Optimize framework caches:
   ```bash
   composer install --no-dev --optimize-autoloader
   php artisan migrate --force
   php artisan config:cache
   php artisan route:cache
   php artisan view:cache
   ```
5. Schedule Laravel cron for reminders, recurring expenses, and expiry alerts:
   ```cron
   * * * * * cd /path/to/GlamFlow && php artisan schedule:run >> /dev/null 2>&1
   ```
6. Verify security: HTTPS enabled, `storage/` and `bootstrap/cache/` writable, and database backups scheduled daily.
