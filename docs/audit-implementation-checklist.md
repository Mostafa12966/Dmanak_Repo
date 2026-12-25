# Dmanak Implementation Checklist

## Phase 1 - Audit
- [x] Inspect backend routes, controllers, resources, middleware, models, enums, and authorization.
- [x] Inspect frontend structure, routing, components, styling, and existing API services.
- [x] Inspect OpenAPI, Postman collection, endpoint inventory, and React integration guide.
- [x] Compare backend capabilities with the frontend.
- [x] Verify the 41-route API surface and 13-migration baseline.

## Phase 2 - Backend Verification
- [x] Run route verification.
- [x] Run Laravel tests with an isolated in-memory SQLite database.
- [x] Run Laravel Pint style verification.
- [ ] Run live MySQL migration/status checks because local MySQL is unavailable.
- [x] Preserve existing schema and migration files.
- [x] Add active shop memberships to `/api/v1/me` for multi-shop frontend navigation.

## Phase 3 - Frontend
- [x] Replace demo login/register navigation with Sanctum API calls.
- [x] Add landing page and public repair tracking.
- [x] Add centralized bearer-token API client.
- [x] Add authentication context and protected routes.
- [x] Add customer history, notification, and review workflows.
- [x] Add shop device, repair, status, warranty, and membership views.
- [x] Add super-admin shop listing and lifecycle actions.
- [ ] Add profile/password settings UI.
- [ ] Add shop profile update UI.
- [ ] Add staff membership creation UI; no user-discovery endpoint exists.

## Phase 4 - Quality
- [ ] Resolve frontend lint warnings.
- [x] Production build.
- [ ] Browser integration smoke test against a running backend.

## Phase 5 - Deployment
- [ ] Configure production secrets and database.
- [ ] Configure CORS and Sanctum production origins.
- [ ] Deploy backend and verify `/api/v1` health.
- [ ] Deploy frontend with the backend public URL.

## Four-Role API

- `POST /api/v1/shops/register` creates a pending shop and a new owner account with an inactive `shop_admin` membership.
- `GET /api/v1/shop-applications/{shop}/status` returns public shop application status.
- `POST /api/v1/admin/shops/{shop}/approve` activates the pending shop owner membership.
- `POST /api/v1/admin/shops/{shop}/reject` rejects the application and deactivates its memberships.
- `POST /api/v1/shops/{shop}/technicians/invitations` creates a 48-hour, single-use technician invitation for an approved shop.
- `POST /api/v1/technician-invitations/{token}/activate` creates the technician account and active technician membership.
- `/api/v1/me` returns `memberships` for active roles and `applications` for pending or inactive shop memberships.

## Super Admin Bootstrap

Run:

```powershell
cd back-end
php artisan dmanak:bootstrap-super-admin admin@example.com --name="Super Admin"
```

The command prompts securely for a password when `--password` is omitted. It refuses to create or promote another account after a Super Admin already exists.

## Database Change

A new migration, `2026_12_25_000001_create_technician_invitations_table`, was created because secure technician activation required a stored token hash, expiration, acceptance, and revocation state. Normal `php artisan migrate --force` was used. No `migrate:fresh`, `db:wipe`, truncate, or schema rewrite was performed.

## Unsupported Backend Capabilities

- No customer-list endpoint exists for a shop. The customer page derives a unique submitter list from `GET /api/v1/shops/{shop}/repair-orders`, but it cannot return registered-customer-only records or edit customer records.
- No shop technician dashboard endpoint exists. The technician page uses `GET /api/v1/shops/{shop}/memberships` filtered to the `technician` role.
- No standalone warranty-list endpoint exists. The warranty page derives warranties from `GET /api/v1/shops/{shop}/repair-orders` by inspecting each repair order's `warranty` resource.
- No receipt-cost or receipt-invoice endpoint exists. The receipt page uses tracking data and the attached warranty, and intentionally does not invent a cost.
- No customer delete/update endpoint or super-admin user-management endpoint exists.
- No approval/rejection workflow exists on individual repair orders. The existing backend exposes only repair status transitions at `POST /api/v1/shops/{shop}/repair-orders/{repairOrder}/status`.
