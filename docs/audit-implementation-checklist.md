# Dmanak Implementation Checklist

## Phase 1 - Audit
- [x] Inspect backend routes, controllers, resources, middleware, models, enums, and authorization.
- [x] Inspect frontend structure, routing, components, styling, and existing API services.
- [x] Inspect OpenAPI, Postman collection, endpoint inventory, and React integration guide.
- [x] Compare backend capabilities with the frontend.
- [x] Verify the 50-route API surface and 13-migration baseline.

## Phase 2 - Backend Verification
- [x] Run route verification.
- [x] Run Laravel tests with an isolated in-memory SQLite database.
- [x] Run Laravel Pint style verification.
- [ ] Run live MySQL migration/status checks because local MySQL is unavailable.
- [x] Preserve existing schema and migration files.
- [x] Add active shop memberships to `/api/v1/me` for multi-shop frontend navigation.
- [x] Demo seeder: approved shop, pending application, staff, customer, devices, orders, warranty, review, notification.

## Phase 3 - Frontend
- [x] Replace demo login/register navigation with Sanctum API calls.
- [x] Add landing page and public repair tracking.
- [x] Add centralized bearer-token API client.
- [x] Add authentication context and protected routes.
- [x] Add customer history, notification, and review workflows.
- [x] Add shop device, repair, status, warranty, and membership views.
- [x] Add super-admin shop listing and lifecycle actions.
- [x] Add shop profile update UI (shop workspace, profile tab).
- [x] Add staff membership creation UI (shop workspace, staff tab; by registered user ID, because there is no user-discovery endpoint).
- [ ] Add profile/password settings UI.

## Phase 4 - Quality
- [ ] Resolve frontend lint warnings (0 errors, 14 warnings: React hooks and fast-refresh hints).
- [x] Production build.
- [ ] Browser integration smoke test against a running backend.
- [x] Every page renders in a server-side smoke test (catches the class of bug where a page throws on first render).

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

## Still open (product decisions, not bugs)

- No money anywhere: no price, deposit, invoice or warranty cost. The team has to decide the model first.
- No uploads for device photos or signed receipts.
- Lists request `per_page=100` with no pagination controls in the UI.
