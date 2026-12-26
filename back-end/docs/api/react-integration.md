# React Integration Guide

## API Base URL

Use an environment variable in React, for example:

```text
VITE_API_BASE_URL=http://localhost:8000
```

Do not append `/api/v1` twice. API requests use `${VITE_API_BASE_URL}/api/v1/...`.

Configure the Laravel backend origins in `CORS_ALLOWED_ORIGINS` and Sanctum stateful domains.

Example local backend `.env` values:

```dotenv
APP_URL=http://localhost:8000
CORS_ALLOWED_ORIGINS=http://localhost:5173
CORS_SUPPORTS_CREDENTIALS=true
SANCTUM_STATEFUL_DOMAINS=localhost:5173,127.0.0.1:5173
```

## Required Headers

Public auth endpoints:

```http
Accept: application/json
Content-Type: application/json
```

Protected endpoints also require:

```http
Authorization: Bearer <token>
```

## Axios Setup

```javascript
import axios from "axios";

const api = axios.create({
  baseURL: `${import.meta.env.VITE_API_BASE_URL}/api/v1`,
  headers: {
    Accept: "application/json",
  },
});

api.interceptors.request.use((config) => {
  const token = localStorage.getItem("dmanak_token");
  if (token) {
    config.headers.Authorization = `Bearer ${token}`;
  }
  return config;
});
```

The example stores the token in local storage. A production application may prefer a secure application-specific storage strategy, but must not send a bearer token by itself as a cookie or introduce a second authentication system.

## Authentication Flow

Register:

```javascript
const { data } = await api.post("/register", {
  name: "Test Customer",
  email: "customer@example.com",
  password: "password123",
  password_confirmation: "password123",
  device_name: "React app",
});
localStorage.setItem("dmanak_token", data.data.token);
```

Login:

```javascript
const { data } = await api.post("/login", {
  email: "customer@example.com",
  password: "password123",
  device_name: "React app",
});
localStorage.setItem("dmanak_token", data.data.token);
```

Retrieve the current user with `GET /me`. Logout with `POST /logout`; remove the token locally after success. Use `POST /logout-all` only when the UI explicitly offers logout on every device.

## Validation Errors

Laravel validation returns HTTP 422:

```javascript
try {
  await api.post("/login", credentials);
} catch (error) {
  if (error.response?.status === 422) {
    const fieldErrors = error.response.data.errors ?? {};
    // Example: fieldErrors.email
  }
}
```

Handle `401` as session/token invalid, `403` as insufficient role or suspended shop, and `404` as hidden or missing resource.

## Pagination

Pass `per_page` as a query parameter where collection endpoints support it. The implementation caps `per_page` from 1 to 100 and defaults to 15.

```javascript
const { data } = await api.get("/shops/1/devices", {
  params: { per_page: 15, search: "laptop" },
});
const devices = data.data.devices;
const pagination = data.data.pagination;
```

## Tracking

Guest tracking is `GET /tracking/{trackingCode}` and does not require authentication. The public resource exposes the tracking code, current status, submitter name, the reported problem, the shop name, the device (type, brand, model), the warranty state (`active` / `expired` with its end date and terms) and the status history with notes. Contact details, ids and anything about money stay out of it.
