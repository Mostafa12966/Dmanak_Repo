# Damanak API

Laravel 12 API for the Damanak repair platform. Sanctum bearer tokens, MySQL,
`/api/v1` prefix, and one response envelope for everything:

```json
{ "success": true, "message": "Operation successful.", "data": {} }
```

## Requirements

- PHP 8.2 or newer with `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`
- Composer
- MySQL 8 (XAMPP's MySQL 8 / MariaDB both work)

## Setup

```bash
composer install
cp .env.example .env        # Windows: copy .env.example .env
php artisan key:generate
```

`.env` values that matter:

```dotenv
APP_URL=http://127.0.0.1:8000
FRONTEND_URL=http://127.0.0.1:5173
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=damanak
DB_USERNAME=root
DB_PASSWORD=
CORS_ALLOWED_ORIGINS=http://127.0.0.1:5173,http://localhost:5173
SANCTUM_STATEFUL_DOMAINS=127.0.0.1:5173,localhost:5173
```

Then:

```bash
php artisan migrate         # 13 migrations: 4 Laravel defaults + 9 Damanak tables
php artisan db:seed         # demo shop, staff, customer, devices, orders, warranty
php artisan storage:link
php artisan serve           # http://127.0.0.1:8000
```

`php artisan db:seed` prints the demo logins. Every demo account uses the
password `password` and lives on `@damanak.test`; local demo data only.

## Super admin

```bash
php artisan dmanak:bootstrap-super-admin admin@example.com --name="Platform Admin"
```

Creates or promotes the first super admin and refuses to run once one exists.
The seed already includes `admin@damanak.test`, so use the command only on a
database you did not seed.

## Tests

```bash
php artisan test
```

Feature tests cover authentication, the four role workflows, the shop isolation
rules and API security/coverage. They run against an in-memory SQLite database
by default (`phpunit.xml`), which is why the rating CHECK constraint is skipped
there; on MySQL it is created.

## Layout

| Path | What lives there |
| --- | --- |
| `routes/api.php` | All 50 API routes |
| `app/Http/Controllers/Api/V1` | One controller per resource |
| `app/Http/Resources` | Response shapes, including `PublicTrackingResource` for guest tracking |
| `app/Http/Middleware` | `EnsureShopContext` (membership in `{shop}`), `EnsureSuperAdmin` |
| `app/Models`, `app/Enums` | Eloquent models and the shop / membership / repair status enums |
| `database/migrations` | Schema, documented in `database/README.md` |
| `database/seeders/DatabaseSeeder.php` | Demo data |
| `docs/api` | Endpoint inventory, OpenAPI 3 spec, React integration guide |
| `docs/postman` | Postman collection and local environment |

## API overview

All routes use `/api/v1` and return the envelope above; errors return
`{ success: false, message, errors }` with 401, 403, 404, 422 or 429.
See [docs/api/README.md](docs/api/README.md) and
[docs/api/endpoint-inventory.md](docs/api/endpoint-inventory.md).

Repair status transitions are linear: `received -> inspecting ->
waiting_for_parts|repairing -> repaired -> ready_for_pickup -> delivered`.
