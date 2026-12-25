# Frontend Deployment Guide

## Environment

Set `VITE_API_BASE_URL=https://api.example.com` at build time. The API client adds `/api/v1` unless the URL already ends with `/api/v1`.

Create it locally from:

```bash
cp .env.example .env
npm install
npm run dev
```

## Build

```bash
npm install
npm run lint
npm run build
```

Deploy the `dist/` directory to a static host. Configure an SPA fallback so every route returns `index.html`. The included `public/_redirects` file supports Netlify-style fallback.

For Nginx:

```nginx
location / {
  try_files $uri $uri/ /index.html;
}
```

## Backend CORS

Set the production backend `CORS_ALLOWED_ORIGINS` to the exact frontend HTTPS origin. Do not use wildcard origins with bearer/API credential use.

## Rollback

Restore the previous `dist/` release or redeploy the previous immutable frontend artifact. No database rollback is required for a frontend-only rollback.
