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
