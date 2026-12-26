# Endpoint Inventory

`GET|HEAD` denotes that Laravel also registers HEAD for GET routes. The count below counts leaf route definitions: **50 routes**, all under the `/api/v1` prefix in `routes/api.php`.

`shop-context` means Sanctum plus the `shop-context` middleware, which resolves the caller's membership in `{shop}` and rejects inactive memberships and suspended shops.

| # | Method | URL | Controller method | Authentication | Role / permission | Request parameters | Success response | Important status codes |
|---|---|---|---|---|---|---|---|---|
| 1 | POST | `/api/v1/register` | `AuthController@register` | Guest | None | `name`, `email`, `password`, `password_confirmation`; optional `username`, `phone`, `device_name` | 201, token and user | 422, 429 |
| 2 | POST | `/api/v1/login` | `AuthController@login` | Guest | None | `email`, `password`; optional `device_name` | 200, token and user | 422, 429 |
| 3 | POST | `/api/v1/logout` | `AuthController@logout` | Sanctum | Authenticated user | None | 200 | 401 |
| 4 | POST | `/api/v1/logout-all` | `AuthController@logoutFromAllDevices` | Sanctum | Authenticated user | None | 200 | 401 |
| 5 | GET | `/api/v1/me` | `AuthController@me` | Sanctum | Authenticated user | None | 200, user, memberships, applications | 401 |
| 6 | PATCH | `/api/v1/profile` | `ProfileController@update` | Sanctum | Authenticated user | Optional `name`, `username`, nullable `phone` | 200, user | 422 |
| 7 | PUT | `/api/v1/profile/password` | `ProfileController@changePassword` | Sanctum | Authenticated user | `current_password`, `password`, `password_confirmation` | 200 | 422 |
| 8 | POST | `/api/v1/shops/register` | `ShopController@register` | Guest | None | `name`, `phone`, `address`; optional `email`, `description`; `owner_name`, `owner_email`, optional `owner_username`, `owner_phone`; `password`, `password_confirmation` | 201, shop, `application_status`, `owner_email` | 422, 429 |
| 9 | GET | `/api/v1/shop-applications/{shop}/status` | `ShopController@applicationStatus` | Guest | None | Shop ID | 200, shop with `status` and `rejection_reason` | 404 |
| 10 | POST | `/api/v1/technician-invitations/{token}/activate` | `TechnicianInvitationController@activate` | Guest | Valid invitation token, no existing account for that email | `password`, `password_confirmation`; optional `username` | 201, user and token | 404, 409, 410, 422 |
| 11 | POST | `/api/v1/technician-invitations/{token}/accept` | `TechnicianInvitationController@accept` | Sanctum | Signed-in user whose email matches the invitation | None | 200, user and token | 403, 404, 409, 410 |
| 12 | GET | `/api/v1/tracking/{trackingCode}` | `RepairOrderController@track` | Guest | None | Tracking code | 200, public repair order: status, device, problem, warranty state, status history | 404 |
| 13 | POST | `/api/v1/warranties/lookup` | `WarrantyController@publicLookup` | Guest | None | `warranty_code`, `phone` | 200, warranty summary | 404, 422, 429 |
| 14 | GET | `/api/v1/repairs/history` | `RepairOrderController@customerHistory` | Sanctum | Customer | Optional `per_page` | 200, repair orders and pagination | 401 |
| 15 | GET | `/api/v1/warranties` | `WarrantyController@customerIndex` | Sanctum | Customer | Optional `per_page` | 200, warranties and pagination | 401 |
| 16 | GET | `/api/v1/warranties/{warranty}` | `WarrantyController@customerShow` | Sanctum | Warranty owner | Warranty ID | 200, warranty | 404 |
| 17 | POST | `/api/v1/warranties/claim` | `WarrantyController@claim` | Sanctum | Signed-in user whose phone matches the repair order | `warranty_code`, `phone` | 200, warranty | 403, 404, 409, 422 |
| 18 | POST | `/api/v1/repair-orders/{repairOrder}/reviews` | `ReviewController@store` | Sanctum | Assigned customer, delivered order, one review per order | `rating`; optional `comment` | 201, review | 403, 422 |
| 19 | GET | `/api/v1/reviews` | `ReviewController@index` | Sanctum | Customer | Optional `per_page` | 200, reviews and pagination | 401 |
| 20 | GET | `/api/v1/notifications` | `NotificationController@index` | Sanctum | Authenticated user | Optional `per_page` | 200, notifications, unread count, pagination | 401 |
| 21 | GET | `/api/v1/notifications/{notification}` | `NotificationController@show` | Sanctum | Notification owner | Notification ID | 200, notification | 404 |
| 22 | POST | `/api/v1/notifications/{notification}/read` | `NotificationController@markRead` | Sanctum | Notification owner | Notification ID | 200, notification | 404 |
| 23 | POST | `/api/v1/notifications/read-all` | `NotificationController@markAllRead` | Sanctum | Authenticated user | None | 200 | 401 |
| 24 | GET | `/api/v1/admin/dashboard` | Closure | Sanctum + `super-admin` | Super Admin | None | 200 | 401, 403 |
| 25 | GET | `/api/v1/admin/shops` | `ShopController@index` | Sanctum + `super-admin` | Super Admin | Optional `status`, `per_page` | 200, shops and pagination | 401, 403 |
| 26 | GET | `/api/v1/admin/shops/pending` | `ShopController@pending` | Sanctum + `super-admin` | Super Admin | Optional `per_page` | 200, shops and pagination | 401, 403 |
| 27 | GET | `/api/v1/admin/shops/{shop}` | `ShopController@show` | Sanctum + `super-admin` | Super Admin | Shop ID | 200, shop | 401, 403, 404 |
| 28 | POST | `/api/v1/admin/shops/{shop}/approve` | `ShopController@approve` | Sanctum + `super-admin` | Super Admin, pending shop only | Shop ID | 200, shop | 403, 422 |
| 29 | POST | `/api/v1/admin/shops/{shop}/reject` | `ShopController@reject` | Sanctum + `super-admin` | Super Admin, pending shop only | Shop ID, `reason` | 200, shop | 403, 422 |
| 30 | POST | `/api/v1/admin/shops/{shop}/suspend` | `ShopController@suspend` | Sanctum + `super-admin` | Super Admin, approved shop only | Shop ID | 200, shop | 403, 422 |
| 31 | POST | `/api/v1/admin/shops/{shop}/reactivate` | `ShopController@reactivate` | Sanctum + `super-admin` | Super Admin, suspended shop only | Shop ID | 200, shop | 403, 422 |
| 32 | GET | `/api/v1/shops/{shop}` | `ShopController@show` | Sanctum + `shop-context` | Active membership | Shop ID | 200, shop | 403, 404 |
| 33 | PATCH | `/api/v1/shops/{shop}` | `ShopController@update` | Sanctum + `shop-context` | Approved shop, Shop Admin | Shop ID; optional `name`, `phone`, nullable `email`, `address` | 200, shop | 403, 422 |
| 34 | GET | `/api/v1/shops/{shop}/memberships` | `MembershipController@index` | Sanctum + `shop-context` | Approved shop, Shop Admin | Optional `per_page` | 200, memberships and pagination | 403 |
| 35 | POST | `/api/v1/shops/{shop}/memberships` | `MembershipController@store` | Sanctum + `shop-context` | Approved shop, Shop Admin | `user_id`, `role`; optional `is_active` | 201, membership | 422 |
| 36 | PATCH | `/api/v1/shops/{shop}/memberships/{membership}` | `MembershipController@update` | Sanctum + `shop-context` | Approved shop, Shop Admin | Optional `role`, `is_active` | 200, membership | 403, 404, 422 |
| 37 | POST | `/api/v1/shops/{shop}/technicians/invitations` | `TechnicianInvitationController@invite` | Sanctum + `shop-context` | Approved shop, Shop Admin | `email`; optional `name`, `username` | 201, invitation, `activation_token`, `activation_url` | 403, 409, 422 |
| 38 | GET | `/api/v1/shops/{shop}/technicians/invitations` | `TechnicianInvitationController@index` | Sanctum + `shop-context` | Approved shop, Shop Admin | None | 200, invitations with status | 403 |
| 39 | GET | `/api/v1/shops/{shop}/devices` | `DeviceController@index` | Sanctum + `shop-context` | Approved shop, active membership | Optional `search`, `per_page` | 200, devices and pagination | 403 |
| 40 | POST | `/api/v1/shops/{shop}/devices` | `DeviceController@store` | Sanctum + `shop-context` | Approved shop, active membership | `device_type`, `brand`, `model`; optional `serial_number` | 201, device | 422 |
| 41 | GET | `/api/v1/shops/{shop}/devices/{device}` | `DeviceController@show` | Sanctum + `shop-context` | Approved shop, active membership | Shop ID, device ID | 200, device and repair history | 404 |
| 42 | PATCH | `/api/v1/shops/{shop}/devices/{device}` | `DeviceController@update` | Sanctum + `shop-context` | Approved shop, active membership | Optional `device_type`, `brand`, `model`, nullable `serial_number` | 200, device | 404, 422 |
| 43 | DELETE | `/api/v1/shops/{shop}/devices/{device}` | `DeviceController@destroy` | Sanctum + `shop-context` | Approved shop, active membership | Shop ID, device ID | 200 | 404, 422 |
| 44 | GET | `/api/v1/shops/{shop}/repair-orders` | `RepairOrderController@index` | Sanctum + `shop-context` | Approved shop, active membership (technicians see their own orders) | Optional `status`, `tracking_code`, `search`, `per_page` | 200, repair orders and pagination | 403 |
| 45 | POST | `/api/v1/shops/{shop}/repair-orders` | `RepairOrderController@store` | Sanctum + `shop-context` | Approved shop, Shop Admin | `device_id`, `submitter_name`, `submitter_phone`, `problem`; optional `customer_id`, `technician_membership_id`, `submitter_email` | 201, repair order | 422 |
| 46 | GET | `/api/v1/shops/{shop}/repair-orders/{repairOrder}` | `RepairOrderController@show` | Sanctum + `shop-context` | Approved shop, active membership | Shop ID, repair order ID | 200, repair order | 403, 404 |
| 47 | PATCH | `/api/v1/shops/{shop}/repair-orders/{repairOrder}` | `RepairOrderController@update` | Sanctum + `shop-context` | Approved shop, Shop Admin | Optional submitter fields, `problem`, `technician_membership_id` | 200, repair order | 404, 422 |
| 48 | POST | `/api/v1/shops/{shop}/repair-orders/{repairOrder}/status` | `RepairOrderController@updateStatus` | Sanctum + `shop-context` | Approved shop, active membership | `status`; optional `notes` | 200, repair order | 403, 422 |
| 49 | POST | `/api/v1/shops/{shop}/repair-orders/{repairOrder}/warranties` | `WarrantyController@store` | Sanctum + `shop-context` | Approved shop, active membership; one warranty per order | `duration_days`, `start_date`; optional `terms` | 201, warranty | 422 |
| 50 | PATCH | `/api/v1/shops/{shop}/repair-orders/{repairOrder}/warranty` | `WarrantyController@update` | Sanctum + `shop-context` | Approved shop, Shop Admin | Optional `duration_days`, `start_date`, `terms` | 200, warranty | 403, 404, 422 |

Repair status transitions are linear: `received -> inspecting -> waiting_for_parts|repairing -> repaired -> ready_for_pickup -> delivered`. A delivered order cannot reopen.
