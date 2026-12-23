# Endpoint Inventory

`GET|HEAD` denotes that Laravel also registers HEAD for GET routes. The count below counts route definitions, 41 in total.

| Method | URL | Controller method | Authentication | Role / permission | Request parameters | Success response | Important status codes |
|---|---|---|---|---|---|---|---|
| POST | `/api/v1/register` | `AuthController@register` | Guest | None | `name`, `email`, `password`, `password_confirmation`; optional `username`, `phone`, `device_name` | 201, token and user | 422, 429 |
| POST | `/api/v1/login` | `AuthController@login` | Guest | None | `email`, `password`; optional `device_name` | 200, token and user | 422, 429 |
| POST | `/api/v1/logout` | `AuthController@logout` | Sanctum | Authenticated user | None | 200 | 401 |
| POST | `/api/v1/logout-all` | `AuthController@logoutFromAllDevices` | Sanctum | Authenticated user | None | 200 | 401 |
| GET | `/api/v1/me` | `AuthController@me` | Sanctum | Authenticated user | None | 200, user | 401 |
| PATCH | `/api/v1/profile` | `ProfileController@update` | Sanctum | Authenticated user | Optional `name`, `username`, nullable `phone` | 200, user | 422 |
| PUT | `/api/v1/profile/password` | `ProfileController@changePassword` | Sanctum | Authenticated user | `current_password`, `password`, `password_confirmation` | 200 | 422 |
| POST | `/api/v1/shops` | `ShopController@register` | Sanctum | Authenticated user | `name`, `phone`, `address`; optional `email` | 201, shop | 422 |
| GET | `/api/v1/repairs/history` | `RepairOrderController@customerHistory` | Sanctum | Customer | Optional `per_page` | 200, repair orders and pagination | 401 |
| POST | `/api/v1/repair-orders/{repairOrder}/reviews` | `ReviewController@store` | Sanctum | Assigned customer, delivered order | `rating`; optional `comment` | 201, review | 403, 422 |
| GET | `/api/v1/reviews` | `ReviewController@index` | Sanctum | Customer | Optional `per_page` | 200, reviews and pagination | 401 |
| GET | `/api/v1/notifications` | `NotificationController@index` | Sanctum | Authenticated user | Optional `per_page` | 200, notifications, unread count, pagination | 401 |
| GET | `/api/v1/notifications/{notification}` | `NotificationController@show` | Sanctum | Notification owner | Notification ID | 200, notification | 404 |
| POST | `/api/v1/notifications/{notification}/read` | `NotificationController@markRead` | Sanctum | Notification owner | Notification ID | 200, notification | 404 |
| POST | `/api/v1/notifications/read-all` | `NotificationController@markAllRead` | Sanctum | Authenticated user | None | 200 | 401 |
| GET | `/api/v1/tracking/{trackingCode}` | `RepairOrderController@track` | Guest | None | Tracking code | 200, public tracking | 404 |
| GET | `/api/v1/admin/dashboard` | Closure | Sanctum | Super Admin | None | 200 | 401, 403 |
| GET | `/api/v1/admin/shops` | `ShopController@index` | Sanctum | Super Admin | Optional `status`, `per_page` | 200, shops and pagination | 401, 403 |
| GET | `/api/v1/admin/shops/pending` | `ShopController@pending` | Sanctum | Super Admin | Optional `per_page` | 200, shops and pagination | 401, 403 |
| GET | `/api/v1/admin/shops/{shop}` | `ShopController@show` | Sanctum | Super Admin | Shop ID | 200, shop | 401, 403, 404 |
| POST | `/api/v1/admin/shops/{shop}/approve` | `ShopController@approve` | Sanctum | Super Admin | Shop ID | 200, shop | 422 |
| POST | `/api/v1/admin/shops/{shop}/reject` | `ShopController@reject` | Sanctum | Super Admin | Shop ID, `reason` | 200, shop | 422 |
| POST | `/api/v1/admin/shops/{shop}/suspend` | `ShopController@suspend` | Sanctum | Super Admin | Shop ID | 200, shop | 422 |
| POST | `/api/v1/admin/shops/{shop}/reactivate` | `ShopController@reactivate` | Sanctum | Super Admin | Shop ID | 200, shop | 422 |
| GET | `/api/v1/shops/{shop}` | `ShopController@show` | Sanctum + shop context | Active membership | Shop ID | 200, shop | 403, 404 |
| PATCH | `/api/v1/shops/{shop}` | `ShopController@update` | Sanctum + shop context | Approved shop, Shop Admin | Shop ID, optional `name`, `phone`, nullable `email`, `address` | 200, shop | 403, 422 |
| GET | `/api/v1/shops/{shop}/memberships` | `MembershipController@index` | Sanctum + shop context | Approved shop, Shop Admin | Optional `per_page` | 200, memberships and pagination | 403 |
| POST | `/api/v1/shops/{shop}/memberships` | `MembershipController@store` | Sanctum + shop context | Approved shop, Shop Admin | `user_id`, `role`, optional `is_active` | 201, membership | 422 |
| PATCH | `/api/v1/shops/{shop}/memberships/{membership}` | `MembershipController@update` | Sanctum + shop context | Approved shop, Shop Admin | Optional `role`, `is_active` | 200, membership | 403, 404, 422 |
| GET | `/api/v1/shops/{shop}/devices` | `DeviceController@index` | Sanctum + shop context | Approved shop, active membership | Optional `search`, `per_page` | 200, devices and pagination | 403 |
| POST | `/api/v1/shops/{shop}/devices` | `DeviceController@store` | Sanctum + shop context | Approved shop, active membership | `device_type`, `brand`, `model`, optional `serial_number` | 201, device | 422 |
| GET | `/api/v1/shops/{shop}/devices/{device}` | `DeviceController@show` | Sanctum + shop context | Approved shop, active membership | Shop ID, device ID | 200, device and repair history | 404 |
| PATCH | `/api/v1/shops/{shop}/devices/{device}` | `DeviceController@update` | Sanctum + shop context | Approved shop, active membership | Optional `device_type`, `brand`, `model`, nullable `serial_number` | 200, device | 404, 422 |
| DELETE | `/api/v1/shops/{shop}/devices/{device}` | `DeviceController@destroy` | Sanctum + shop context | Approved shop, active membership | Shop ID, device ID | 200 | 404, 422 |
| GET | `/api/v1/shops/{shop}/repair-orders` | `RepairOrderController@index` | Sanctum + shop context | Approved shop, active membership | Optional `status`, `tracking_code`, `search`, `per_page` | 200, repair orders and pagination | 403 |
| POST | `/api/v1/shops/{shop}/repair-orders` | `RepairOrderController@store` | Sanctum + shop context | Approved shop, active membership | `device_id`, `submitter_name`, `submitter_phone`, `problem`; optional `customer_id`, `technician_membership_id`, `submitter_email` | 201, repair order | 422 |
| GET | `/api/v1/shops/{shop}/repair-orders/{repairOrder}` | `RepairOrderController@show` | Sanctum + shop context | Approved shop, active membership | Shop ID, repair order ID | 200, repair order | 404 |
| PATCH | `/api/v1/shops/{shop}/repair-orders/{repairOrder}` | `RepairOrderController@update` | Sanctum + shop context | Approved shop, active membership | Optional submitter fields, `problem`, `technician_membership_id` | 200, repair order | 404, 422 |
| POST | `/api/v1/shops/{shop}/repair-orders/{repairOrder}/status` | `RepairOrderController@updateStatus` | Sanctum + shop context | Approved shop, active membership | `status`, optional `notes` | 200, repair order | 422 |
| POST | `/api/v1/shops/{shop}/repair-orders/{repairOrder}/warranties` | `WarrantyController@store` | Sanctum + shop context | Approved shop, active membership | `duration_days`, `start_date`, optional `terms` | 201, warranty | 422 |
| PATCH | `/api/v1/shops/{shop}/repair-orders/{repairOrder}/warranty` | `WarrantyController@update` | Sanctum + shop context | Approved shop, Shop Admin | Optional `duration_days`, `start_date`, `terms` | 200, warranty | 403, 404, 422 |
