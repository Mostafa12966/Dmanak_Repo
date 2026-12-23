<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework.

In addition, [Laracasts](https://laracasts.com) contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

You can also watch bite-sized lessons with real-world projects on [Laravel Learn](https://laravel.com/learn), where you will be guided through building a Laravel application from scratch while learning PHP fundamentals.

## Agentic Development

Laravel's predictable structure and conventions make it ideal for AI coding agents like Claude Code, Cursor, and GitHub Copilot. Install [Laravel Boost](https://laravel.com/docs/ai) to supercharge your AI workflow:

```bash
composer require laravel/boost --dev

php artisan boost:install
```

Boost provides your agent 15+ tools and skills that help agents build Laravel applications while following best practices.

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).

## Dmanak API v1

All endpoints use the `/api/v1` prefix and return `{ success, message, data?, errors? }`.

### Authentication

- `POST /register` — public; register a platform account (name, email, password, password_confirmation, optional phone, device_name).
- `POST /login` — public; authenticate and return a Sanctum token.
- `POST /logout` — authenticated; revoke the current token.
- `POST /logout-all` — authenticated; revoke all tokens.
- `GET /me` — authenticated profile.
- `PATCH /profile` — update name, username, or phone.
- `PUT /profile/password` — change password using current_password and confirmed password.

### Super Admin

- `GET /admin/shops` and `GET /admin/shops/pending`
- `GET /admin/shops/{shop}`
- `POST /admin/shops/{shop}/approve`
- `POST /admin/shops/{shop}/reject` — requires `reason`
- `POST /admin/shops/{shop}/suspend`
- `POST /admin/shops/{shop}/reactivate`

### Shops and Staff

- `POST /shops` — authenticated shop registration; creates a pending shop and active shop-admin membership.
- `GET|PATCH /shops/{shop}` — active shop member for viewing; approved shop admin for updates.
- `GET|POST /shops/{shop}/memberships`
- `PATCH /shops/{shop}/memberships/{membership}`

Membership operations require an active approved-shop context and the `shop_admin` role. Roles are `shop_admin` or `technician`.

### Devices

- `GET|POST /shops/{shop}/devices`
- `GET|PATCH|DELETE /shops/{shop}/devices/{device}`

All device operations require approved-shop staff membership. Device IDs are isolated to the requested shop.

### Repair Orders

- `GET|POST /shops/{shop}/repair-orders`
- `GET|PATCH /shops/{shop}/repair-orders/{repairOrder}`
- `POST /shops/{shop}/repair-orders/{repairOrder}/status` — requires `status`; optional `notes`.
- `GET /repairs/history` — authenticated registered customer's repair history.
- `GET /tracking/{trackingCode}` — public read-only guest tracking.

Repair status transitions are linear: `received -> inspecting -> waiting_for_parts/repairing -> repaired -> ready_for_pickup -> delivered`. Delivered orders cannot reopen.

### Warranties

- `POST /shops/{shop}/repair-orders/{repairOrder}/warranties`
- `PATCH /shops/{shop}/repair-orders/{repairOrder}/warranty`

Warranty creation requires a shop staff member. Modifying a warranty requires an approved shop admin. Request fields are `duration_days`, `start_date`, and optional `terms`.

### Reviews

- `POST /repair-orders/{repairOrder}/reviews` — authenticated customer, delivered order only; `rating` is 1–5 and `comment` is optional.
- `GET /reviews` — current customer's reviews.

### Notifications

- `GET /notifications`
- `GET /notifications/{notification}`
- `POST /notifications/{notification}/read`
- `POST /notifications/read-all`

Notification ownership is enforced for all detail and read operations.
