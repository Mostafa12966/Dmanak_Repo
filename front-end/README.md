# Damanak front end

React 19 + Vite single-page app for the Damanak repair platform.

## Setup

```bash
npm install
cp .env.example .env      # Windows: copy .env.example .env
npm run dev
```

`.env` holds one value:

```dotenv
VITE_API_BASE_URL=http://127.0.0.1:8000
```

The API client adds `/api/v1` unless the URL already ends with it, so point
`VITE_API_BASE_URL` at the Laravel root, not at `/api/v1`.

The backend must allow this origin. In `back-end/.env`:

```dotenv
CORS_ALLOWED_ORIGINS=http://127.0.0.1:5173,http://localhost:5173
FRONTEND_URL=http://127.0.0.1:5173
```

## Scripts

| Command | What it does |
| --- | --- |
| `npm run dev` | Dev server on port 5173 |
| `npm run build` | Production build into `dist/` |
| `npm run preview` | Serve the built `dist/` locally |
| `npm run lint` | Oxlint over `src/` |

## Screens

| Route | Who | What |
| --- | --- | --- |
| `/` | anyone | Landing page, tracking-code search |
| `/login`, `/register` | anyone | Sign in, customer sign-up |
| `/register-shop`, `/shop-application/:shopId` | anyone | Shop application and its status |
| `/activate-technician/:token` | invited staff | Accept a technician invitation |
| `/track/:code` | anyone | Public repair tracking + warranty lookup |
| `/admin` | super admin | Approve, reject, suspend shops |
| `/shop/:shopId` | shop admin | Orders, devices, staff, shop profile |
| `/shop/:shopId/technician` | technician | Assigned repairs and status updates |
| `/customer` | customer | Repair history, notifications, reviews |

## Static hosting

The app uses `BrowserRouter`, so a static host needs an SPA fallback: every
unknown path must return `index.html`. `public/_redirects` does this on Netlify.
For a GitHub Pages project site build with the repository name as the base:

```bash
npm run build -- --base=/<repository-name>/
```

and copy `dist/index.html` to `dist/404.html` so deep links work.

## Talking to a remote API

Build with the public API URL:

```bash
VITE_API_BASE_URL=https://api.example.com npm run build
```

The API must send `Access-Control-Allow-Origin` for the site's origin; see
`docs/frontend-deployment.md`.
