# Database layer — DMANAK schema v1.1

Built from **DMANAK Database Schema Version 1.1** (the revised draft: global `users` + `shop_memberships`).

## What is in here

| Path | What it is |
| --- | --- |
| `migrations/2026_12_20_000001_add_profile_fields_to_users_table.php` | Adds `username`, `phone`, `is_super_admin`, `is_active` to `users` |
| `migrations/2026_12_20_000002_create_shops_table.php` | `shops` |
| `migrations/2026_12_20_000003_create_shop_memberships_table.php` | `shop_memberships` (a user's role inside one shop) |
| `migrations/2026_12_20_000004_create_devices_table.php` | `devices` |
| `migrations/2026_12_20_000005_create_repair_orders_table.php` | `repair_orders` |
| `migrations/2026_12_20_000006_create_status_history_table.php` | `status_history` (append-only) |
| `migrations/2026_12_20_000007_create_warranties_table.php` | `warranties` |
| `migrations/2026_12_20_000008_create_reviews_table.php` | `reviews` (+ CHECK rating 1..5) |
| `migrations/2026_12_20_000009_create_notifications_table.php` | `notifications` |
| `sql/damanak_schema_v1.1.sql` | The same schema as standalone MySQL 8 DDL (fresh database, from zero) |
| `../app/Models/` | `Shop`, `ShopMembership`, `Device`, `RepairOrder`, `StatusHistory`, `Warranty`, `Review`, `Notification`; `User` extended with the memberships/orders/reviews/notifications relations |

Enums already exist in `app/Enums/` and are used by these migrations and models:
`ShopStatus`, `MembershipRole`, `MembershipStatus`, `RepairStatus`.

## How to run

```bash
cd back-end
php artisan migrate
```

`php artisan migrate:fresh` deletes data — the team rule is to avoid it.

The SQL file is only an extra: for a fresh MySQL database run it directly instead of the migrations.

## Notes and deviations (read before reviewing)

1. **`users` is extended, not recreated.** Laravel's default `0001_01_01_000000_create_users_table` stays as it is because the auth layer uses `email_verified_at`, `remember_token` and Sanctum. The v1.1 draft said `users` has no `remember_token`; we kept it so login keeps working.
2. **`shop_memberships.role` stores `shop_admin` / `technician`, not `admin`.** The draft said `admin`, but `App\Enums\MembershipRole` (already in the repo) defines `shop_admin`, so the column follows the enum. `ShopMembership::isAdmin()` and the enum cast are the single source of truth.
3. **Membership activity is `is_active` (boolean) as the draft says.** `App\Enums\MembershipStatus` is bridged in the model with `ShopMembership::membershipStatus()`, which returns `Active` / `Inactive` — that is what `App\Authorization\ShopAuthorizationContext` expects.
4. **`notifications` is the app's own table** (`user_id`, `title`, `message`, `read_at`), not Laravel's polymorphic notification table. `User` keeps the `Notifiable` trait, but the relation is named `appNotifications()` so it does not collide. If we later want Laravel's database notifications, that table has to be renamed.
5. **`status_history` is singular** (as in the draft), so the model sets `$table = 'status_history'`. `status_history` and `notifications` have `created_at` only, no `updated_at`.
6. **The rating CHECK** is added with a raw statement after `reviews` is created, because Laravel's schema builder has no `CHECK` method. It is applied on MySQL/MariaDB/PostgreSQL and skipped on SQLite.
7. `tracking_code` has no auto-generation in the schema; the app must generate it when an order is created.

## Application-level rules (draft section 5) — enforce in code, not in SQL

1. Each shop has exactly one active `shop_admin` membership (enforce in a transaction when creating or promoting).
2. `created_by_membership_id` and `technician_membership_id` must belong to the same shop as the order, and the technician must be active.
3. `device_id` must belong to the same `shop_id` as the order.
4. Never trust a membership id coming from the frontend: resolve and authorize it on the backend.
5. A status change updates `repair_orders.current_status` and inserts a `status_history` row in one transaction.
6. A review is allowed only for that customer's delivered order, once.
7. Guest tracking uses `tracking_code`; `customer_id` stays NULL until the shop verifies and links an account.
8. Suspending a shop blocks staff writes but keeps guest tracking read-only.
