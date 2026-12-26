# Deployment Checklist

## Approval Required

- Confirm hosting accounts and domains.
- Confirm production database credentials.
- Confirm whether DNS/SSL certificates can be managed.
- Explicitly approve backend deployment.
- Explicitly approve frontend deployment.

## Backend

- [ ] Production environment is separate from local.
- [ ] `APP_ENV=production`
- [ ] `APP_DEBUG=false`
- [ ] `APP_KEY` is set and secret.
- [ ] Production MySQL credentials are set.
- [ ] CORS origin matches frontend HTTPS origin.
- [ ] Sanctum domains match frontend.
- [ ] `SANCTUM_TOKEN_EXPIRATION` reviewed (default 30 days).
- [ ] Demo seed **not** run in production; the Super Admin created with `dmanak:bootstrap-super-admin`.
- [ ] `TrustProxies` configured if the API sits behind Cloudflare, nginx or a load balancer (rate limits key on the client IP).
- [ ] `composer update` run so Symfony, Guzzle, CommonMark and Carbon are past the December 2026 advisories.
- [ ] Storage permissions are configured.
- [ ] SSL is active.
- [ ] Cache/config/routes are optimized.
- [ ] Migration status is reviewed.

## Frontend

- [ ] `VITE_API_BASE_URL` uses HTTPS.
- [ ] API login and `/me` smoke test passes.
- [ ] SPA fallback is configured.
- [ ] Production build and lint pass.

## Verification

- [ ] Public tracking works.
- [ ] Registration/login/logout works.
- [ ] `/me` returns user and memberships.
- [ ] Role-based routes work.
- [ ] 401/403/422/404/500 states are handled.
- [ ] A shop admin gets 403/404 on another shop's devices and orders.
- [ ] A normal shop admin gets 403 on `/admin/*`.
- [ ] `/api/v1/shop-applications/{id}/status` returns no phone, email or address.
