# Dmanak API Documentation

The Dmanak backend exposes 41 REST routes under `/api/v1`.

- [Endpoint inventory](endpoint-inventory.md)
- [Authentication and React integration](react-integration.md)
- [OpenAPI 3 specification](openapi.json)

## API Overview

All API routes use JSON.

Success responses use:

```json
{
  "success": true,
  "message": "Operation successful.",
  "data": {}
}
```

Paginated collection responses use a `data.pagination` object:

```json
{
  "current_page": 1,
  "last_page": 1,
  "per_page": 15,
  "total": 1
}
```

Validation and resource errors use:

```json
{
  "success": false,
  "message": "The request data is invalid.",
  "errors": {
    "email": ["Email is required."]
  }
}
```

Common status codes:

- `200` successful operation
- `201` resource created
- `401` unauthenticated
- `403` authenticated but not authorized
- `404` resource or route not found
- `422` validation or invalid state transition
- `429` login or registration rate limit
- `500` unexpected server error

## Authentication

The implementation uses Laravel Sanctum personal access tokens. Protected routes require:

```http
Authorization: Bearer <token>
Accept: application/json
```

`POST /api/v1/register` and `POST /api/v1/login` return a Sanctum plain-text token. Store it in React securely, then send it on each protected request. SPA cookie authentication is not the active React integration architecture documented here; the application issues bearer tokens.

Logout revokes the current personal access token. Logout all revokes every token for the current user.

## Roles

- User: profile, shop registration, customer history, reviews, and notifications.
- Shop technician: approved-shop device and repair operations according to the shop membership.
- Shop administrator: technician capabilities plus shop settings and membership management.
- Super Admin: `is_super_admin=true`; shop approval and lifecycle management.

Membership and shop status are enforced by `EnsureShopContext`, controller checks, and shop-specific authorization checks. Inactive memberships and suspended shops are blocked from staff operations.
