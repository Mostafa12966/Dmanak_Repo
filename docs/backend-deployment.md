# Backend Deployment Guide

## Recommended Hosting

Use a VPS or managed PHP host with Nginx/Apache, PHP 8.5, MySQL, Composer, HTTPS, persistent storage, and queue support. Common options are a Laravel-compatible VPS or a managed PHP/MySQL provider.

## Pre-deployment

1. Use a new production database and a dedicated least-privilege MySQL account.
2. Set `APP_NAME=Damanak`, `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://api.example.com`.
3. Generate `APP_KEY` with `php artisan key:generate --show` and store it only in the hosting secret environment.
4. Set `DB_CONNECTION=mysql`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, and `DB_PASSWORD`.
5. Set `CORS_ALLOWED_ORIGINS=https://app.example.com`.
6. Set `SANCTUM_STATEFUL_DOMAINS=app.example.com`.
7. Set `SESSION_DOMAIN=.example.com` only if cookie authentication is introduced; bearer-token API use does not require it.
8. Configure HTTPS and trusted reverse proxy settings.

## Release

```bash
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan storage:link
```

Do not run `migrate:fresh`, `db:wipe`, or table truncate commands in production.

## Queue and Cache

Use Redis or database-backed cache/queues when the provider supports them. The application does not currently require a running queue worker for the audited API features.

## Rollback

1. Restore the previous release directory.
2. Reapply the previous environment values and cached configuration.
3. Run `php artisan optimize:clear`.
4. Do not roll back migrations or database data unless a reviewed migration and approved backup restore plan exists.
