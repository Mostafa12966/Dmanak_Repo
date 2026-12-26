# Damanak (ضمانك)

Repair-shop platform built for the MSA School project. A shop logs the customer's
device and the fault; the customer follows the repair, the receipt and the
warranty through a tracking code, with or without an account.

- `front-end/` — React 19 + Vite SPA (customers, shop workspace, technician view, super admin)
- `back-end/` — Laravel API, Sanctum bearer tokens, MySQL
- `docs/` — deployment notes, API documentation, the Arabic XAMPP walkthrough

## What works today

- Customer sign-up, login, repair history, notifications, reviews
- Shop application, super-admin approval/rejection/suspension
- Shop workspace: devices, repair orders, status timeline, warranties, staff invitations
- Technician view of assigned orders and status updates
- Public repair tracking by code, and warranty lookup by code + phone
- 49 API routes, all behind `/api/v1`

## Run it locally (Windows + XAMPP)

The short Arabic walkthrough is in [`docs/xampp-setup-ar.md`](docs/xampp-setup-ar.md).
Short English version:

### 1. Database

Start Apache and MySQL in XAMPP, then create an empty database named `damanak`
(collation `utf8mb4_unicode_ci`).

### 2. Back end

```bash
cd back-end
composer install
copy .env.example .env      # macOS/Linux: cp .env.example .env
php artisan key:generate
```

In `.env` set:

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
php artisan migrate
php artisan db:seed
php artisan storage:link
php artisan serve
```

`php artisan db:seed` loads the demo data and prints the demo logins. The API is
then on `http://127.0.0.1:8000/api/v1`.

### 3. Front end

```bash
cd front-end
npm install
copy .env.example .env      # macOS/Linux: cp .env.example .env
npm run dev
```

Open `http://127.0.0.1:5173`.

### Demo accounts (created by `php artisan db:seed`)

| Role | Email | Password |
| --- | --- | --- |
| Super Admin | admin@damanak.test | password |
| Shop Admin | owner@damanak.test | password |
| Technician | tech@damanak.test | password |
| Customer | customer@damanak.test | password |

Demo tracking codes: `DM-DEMO000001` (delivered, with warranty), `DM-DEMO000002`
(under repair), `DM-DEMO000003` (just received). Warranty lookup:
`DM-W-DEMO00000001` with phone `01000000003`.

These accounts are for local demos only. Change or delete them before anything
is deployed publicly.

### Super admin on a database that was not seeded

```bash
php artisan dmanak:bootstrap-super-admin admin@yourdomain.test --name="Platform Admin"
```

The command asks for the password (or takes `--password=`), promotes the account
to super admin, and refuses to run if a super admin already exists.

## Checks

```bash
cd front-end && npm run lint && npm run build
cd back-end && php artisan test
```

## Deploying

- Front end: static host, set `VITE_API_BASE_URL` to the public API URL at build
  time. Details in [`docs/frontend-deployment.md`](docs/frontend-deployment.md).
- Back end: PHP 8.2+ host with MySQL. Details in
  [`docs/backend-deployment.md`](docs/backend-deployment.md).

## Security

A full review from an outsider's point of view, what was fixed and what is
still a decision for the team: [`docs/security-review-ar.md`](docs/security-review-ar.md)
(Arabic). The short version:

- Shop isolation is enforced in middleware and again per record, so one shop
  cannot read or change another shop's devices, orders, warranties or staff.
- API tokens expire after `SANCTUM_TOKEN_EXPIRATION` minutes (30 days by
default), are revoked on password change, and stop working the moment the
  account is set inactive.
- Rate limits: 300/min per token for the API, 20/min per IP for login, 30/min
  per IP on the public code endpoints.
- The demo seeder refuses to run outside `local` and `testing`, because every
demo account uses the password `password`.

## Known gaps

- No money anywhere: repair orders carry no price, deposit or invoice, and
  warranties have no cost. That is a product decision the team still has to take.
- No file uploads (photos of the device or of the receipt).
- No pagination controls in the UI; lists request `per_page=100`.
