<?php

namespace Tests\Feature;

use App\Enums\MembershipRole;
use App\Enums\RepairStatus;
use App\Enums\ShopStatus;
use App\Models\Notification;
use App\Models\RepairOrder;
use App\Models\Shop;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ApiSecurityAndCoverageTest extends TestCase
{
    use RefreshDatabase;

    private function createShopWithAdmin(User $admin, ShopStatus $status = ShopStatus::Approved): array
    {
        $shop = Shop::create([
            'name' => 'Security Test Shop',
            'phone' => '01012345678',
            'address' => 'Test Address',
            'status' => $status,
        ]);
        $membership = $shop->memberships()->create([
            'user_id' => $admin->id,
            'role' => MembershipRole::ShopAdmin,
            'is_active' => true,
            'joined_at' => now(),
        ]);

        return [$shop, $membership];
    }

    public function test_all_authenticated_protected_routes_reject_unauthenticated_requests(): void
    {
        $protectedRequests = [
            ['post', '/api/v1/logout'],
            ['post', '/api/v1/logout-all'],
            ['get', '/api/v1/me'],
            ['patch', '/api/v1/profile'],
            ['put', '/api/v1/profile/password'],
            ['post', '/api/v1/shops'],
            ['get', '/api/v1/repairs/history'],
            ['post', '/api/v1/repair-orders/999/reviews'],
            ['get', '/api/v1/reviews'],
            ['get', '/api/v1/notifications'],
            ['get', '/api/v1/notifications/999'],
            ['post', '/api/v1/notifications/999/read'],
            ['post', '/api/v1/notifications/read-all'],
            ['get', '/api/v1/admin/dashboard'],
            ['get', '/api/v1/admin/shops'],
            ['get', '/api/v1/admin/shops/pending'],
            ['get', '/api/v1/admin/shops/999'],
            ['post', '/api/v1/admin/shops/999/approve'],
            ['post', '/api/v1/admin/shops/999/reject'],
            ['post', '/api/v1/admin/shops/999/suspend'],
            ['post', '/api/v1/admin/shops/999/reactivate'],
            ['get', '/api/v1/shops/999'],
            ['patch', '/api/v1/shops/999'],
            ['get', '/api/v1/shops/999/memberships'],
            ['post', '/api/v1/shops/999/memberships'],
            ['patch', '/api/v1/shops/999/memberships/999'],
            ['get', '/api/v1/shops/999/devices'],
            ['post', '/api/v1/shops/999/devices'],
            ['get', '/api/v1/shops/999/devices/999'],
            ['patch', '/api/v1/shops/999/devices/999'],
            ['delete', '/api/v1/shops/999/devices/999'],
            ['get', '/api/v1/shops/999/repair-orders'],
            ['post', '/api/v1/shops/999/repair-orders'],
            ['get', '/api/v1/shops/999/repair-orders/999'],
            ['patch', '/api/v1/shops/999/repair-orders/999'],
            ['post', '/api/v1/shops/999/repair-orders/999/status'],
            ['post', '/api/v1/shops/999/repair-orders/999/warranties'],
            ['patch', '/api/v1/shops/999/repair-orders/999/warranty'],
        ];

        foreach ($protectedRequests as [$method, $uri]) {
            $response = match ($method) {
                'get' => $this->getJson($uri),
                'post' => $this->postJson($uri),
                'patch' => $this->patchJson($uri),
                'put' => $this->putJson($uri),
                'delete' => $this->deleteJson($uri),
            };
            $this->assertContains($response->status(), [401, 404]);
            if ($response->status() === 401) {
                $response->assertJson([
                    'success' => false,
                    'message' => 'Authentication is required.',
                ]);
            }
        }
    }

    public function test_super_admin_list_detail_and_pending_endpoints(): void
    {
        $superAdmin = User::factory()->create(['is_super_admin' => true]);
        [$shop] = $this->createShopWithAdmin(User::factory()->create(), ShopStatus::Pending);
        Sanctum::actingAs($superAdmin);

        $this->getJson('/api/v1/admin/shops')->assertOk()->assertJsonStructure([
            'success', 'message', 'data' => ['shops', 'pagination'],
        ]);
        $this->getJson('/api/v1/admin/shops?status=pending')->assertOk();
        $this->getJson('/api/v1/admin/shops/pending')->assertOk();
        $this->getJson("/api/v1/admin/shops/{$shop->id}")->assertOk();
        $this->getJson('/api/v1/admin/shops/999999')->assertNotFound();
    }

    public function test_shop_detail_update_membership_and_role_boundaries(): void
    {
        $admin = User::factory()->create();
        $technician = User::factory()->create();
        [$shop] = $this->createShopWithAdmin($admin);
        $shop->memberships()->create([
            'user_id' => $technician->id,
            'role' => MembershipRole::Technician,
            'is_active' => true,
            'joined_at' => now(),
        ]);

        Sanctum::actingAs($technician);
        $this->getJson("/api/v1/shops/{$shop->id}")->assertOk();
        $this->patchJson("/api/v1/shops/{$shop->id}", ['name' => 'Forbidden'])
            ->assertForbidden();
        $this->getJson("/api/v1/shops/{$shop->id}/memberships")->assertForbidden();

        Sanctum::actingAs($admin);
        $this->patchJson("/api/v1/shops/{$shop->id}", ['name' => 'Updated Shop'])
            ->assertOk()
            ->assertJsonPath('data.shop.name', 'Updated Shop');
        $this->getJson("/api/v1/shops/{$shop->id}/memberships")->assertOk();
    }

    public function test_membership_update_is_shop_scoped_and_requires_admin(): void
    {
        $admin = User::factory()->create();
        $technician = User::factory()->create();
        [$shop] = $this->createShopWithAdmin($admin);
        $membership = $shop->memberships()->create([
            'user_id' => $technician->id,
            'role' => MembershipRole::Technician,
            'is_active' => true,
            'joined_at' => now(),
        ]);

        Sanctum::actingAs($technician);
        $this->patchJson("/api/v1/shops/{$shop->id}/memberships/{$membership->id}", [
            'is_active' => false,
        ])->assertForbidden();

        Sanctum::actingAs($admin);
        $this->patchJson("/api/v1/shops/{$shop->id}/memberships/{$membership->id}", [
            'is_active' => false,
        ])->assertOk();

        $otherShop = Shop::create([
            'name' => 'Other Shop',
            'phone' => '01000000000',
            'address' => 'Other',
            'status' => ShopStatus::Approved,
        ]);
        $this->patchJson("/api/v1/shops/{$otherShop->id}/memberships/{$membership->id}", [
            'is_active' => true,
        ])->assertForbidden();
    }

    public function test_device_index_show_update_and_delete_are_tenant_scoped(): void
    {
        $admin = User::factory()->create();
        [$shop] = $this->createShopWithAdmin($admin);
        $device = $shop->devices()->create([
            'device_type' => 'Laptop',
            'brand' => 'Dell',
            'model' => 'XPS',
            'serial_number' => 'DEVICE-1',
        ]);
        Sanctum::actingAs($admin);

        $this->getJson("/api/v1/shops/{$shop->id}/devices")->assertOk();
        $this->getJson("/api/v1/shops/{$shop->id}/devices/{$device->id}")
            ->assertOk()
            ->assertJsonStructure(['success', 'message', 'data' => ['device', 'repair_history']]);
        $this->patchJson("/api/v1/shops/{$shop->id}/devices/{$device->id}", [
            'model' => 'XPS 15',
        ])->assertOk();
        $this->deleteJson("/api/v1/shops/{$shop->id}/devices/{$device->id}")->assertOk();

        $otherShop = Shop::create([
            'name' => 'Cross Shop',
            'phone' => '01000000001',
            'address' => 'Elsewhere',
            'status' => ShopStatus::Approved,
        ]);
        $foreignDevice = $otherShop->devices()->create([
            'device_type' => 'Phone',
            'brand' => 'Test',
            'model' => 'One',
        ]);
        $this->getJson("/api/v1/shops/{$shop->id}/devices/{$foreignDevice->id}")
            ->assertNotFound();
        $this->getJson('/api/v1/shops/999999/devices/999999')
            ->assertNotFound();
    }

    public function test_repair_list_show_update_and_cross_shop_access_are_tenant_scoped(): void
    {
        $admin = User::factory()->create();
        [$shop, $membership] = $this->createShopWithAdmin($admin);
        $device = $shop->devices()->create([
            'device_type' => 'Phone',
            'brand' => 'Test',
            'model' => 'One',
        ]);
        $order = RepairOrder::create([
            'shop_id' => $shop->id,
            'device_id' => $device->id,
            'created_by_membership_id' => $membership->id,
            'tracking_code' => 'DM-CROSS-SHOP-TEST',
            'submitter_name' => 'Guest',
            'submitter_phone' => '01000000002',
            'problem' => 'Test',
            'current_status' => RepairStatus::Received,
            'received_at' => now(),
        ]);
        Sanctum::actingAs($admin);

        $this->getJson("/api/v1/shops/{$shop->id}/repair-orders")->assertOk();
        $this->getJson("/api/v1/shops/{$shop->id}/repair-orders/{$order->id}")
            ->assertOk()
            ->assertJsonStructure(['success', 'message', 'data' => ['repair_order']]);
        $this->patchJson("/api/v1/shops/{$shop->id}/repair-orders/{$order->id}", [
            'problem' => 'Updated problem',
        ])->assertOk();

        $otherAdmin = User::factory()->create();
        [$otherShop] = $this->createShopWithAdmin($otherAdmin);
        Sanctum::actingAs($otherAdmin);
        $this->getJson("/api/v1/shops/{$otherShop->id}/repair-orders/{$order->id}")
            ->assertNotFound();
        $this->postJson("/api/v1/shops/{$otherShop->id}/repair-orders/{$order->id}/status", [
            'status' => 'inspecting',
        ])->assertNotFound();
    }

    public function test_notification_owner_isolation_read_and_read_all(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $notification = Notification::create([
            'user_id' => $owner->id,
            'title' => 'Test',
            'message' => 'Private notification',
        ]);

        Sanctum::actingAs($other);
        $this->getJson("/api/v1/notifications/{$notification->id}")
            ->assertNotFound();
        $this->postJson("/api/v1/notifications/{$notification->id}/read")
            ->assertNotFound();

        Sanctum::actingAs($owner);
        $this->getJson('/api/v1/notifications')->assertOk();
        $this->getJson("/api/v1/notifications/{$notification->id}")->assertOk();
        $this->postJson("/api/v1/notifications/{$notification->id}/read")->assertOk();
        $this->postJson('/api/v1/notifications/read-all')->assertOk();
        $this->assertNotNull($notification->fresh()->read_at);
    }

    public function test_review_index_and_customer_ownership_restrictions(): void
    {
        $customer = User::factory()->create();
        $other = User::factory()->create();
        $admin = User::factory()->create();
        [$shop, $membership] = $this->createShopWithAdmin($admin);
        $device = $shop->devices()->create([
            'device_type' => 'Tablet',
            'brand' => 'Test',
            'model' => 'One',
        ]);
        $order = RepairOrder::create([
            'shop_id' => $shop->id,
            'device_id' => $device->id,
            'customer_id' => $customer->id,
            'created_by_membership_id' => $membership->id,
            'tracking_code' => 'DM-REVIEW-OWNER',
            'submitter_name' => 'Customer',
            'submitter_phone' => '01000000003',
            'problem' => 'Test',
            'current_status' => RepairStatus::Delivered,
            'received_at' => now(),
            'delivered_at' => now(),
        ]);

        Sanctum::actingAs($other);
        $this->postJson("/api/v1/repair-orders/{$order->id}/reviews", [
            'rating' => 5,
        ])->assertForbidden();

        Sanctum::actingAs($customer);
        $this->getJson('/api/v1/reviews')->assertOk();
        $this->postJson("/api/v1/repair-orders/{$order->id}/reviews", [
            'rating' => 5,
        ])->assertCreated();
    }

    public function test_suspended_shop_blocks_mutating_staff_operations_but_public_tracking_remains_available(): void
    {
        $admin = User::factory()->create();
        [$shop, $membership] = $this->createShopWithAdmin($admin);
        $device = $shop->devices()->create([
            'device_type' => 'Phone',
            'brand' => 'Test',
            'model' => 'One',
        ]);
        $order = RepairOrder::create([
            'shop_id' => $shop->id,
            'device_id' => $device->id,
            'created_by_membership_id' => $membership->id,
            'tracking_code' => 'DM-SUSPENDED-TEST',
            'submitter_name' => 'Guest',
            'submitter_phone' => '01000000004',
            'problem' => 'Test',
            'current_status' => RepairStatus::Received,
            'received_at' => now(),
        ]);
        $shop->update(['status' => ShopStatus::Suspended]);

        Sanctum::actingAs($admin);
        $this->postJson("/api/v1/shops/{$shop->id}/repair-orders", [
            'device_id' => $device->id,
            'submitter_name' => 'Guest',
            'submitter_phone' => '01000000005',
            'problem' => 'Test',
        ])->assertForbidden();
        $this->patchJson("/api/v1/shops/{$shop->id}", ['name' => 'Blocked'])
            ->assertForbidden();

        $this->getJson('/api/v1/tracking/DM-SUSPENDED-TEST')->assertOk();
    }

    public function test_invalid_resource_ids_return_consistent_not_found_or_validation_responses(): void
    {
        $this->getJson('/api/v1/tracking/DM-NOT-FOUND')->assertNotFound()
            ->assertJson(['success' => false]);

        $admin = User::factory()->create();
        [$shop] = $this->createShopWithAdmin($admin);
        Sanctum::actingAs($admin);

        $this->getJson("/api/v1/shops/{$shop->id}/devices/999999")->assertNotFound();
        $this->getJson("/api/v1/shops/{$shop->id}/repair-orders/999999")->assertNotFound();
        $this->postJson("/api/v1/shops/{$shop->id}/devices", [])
            ->assertStatus(422)
            ->assertJsonStructure(['success', 'message', 'errors']);
    }

    public function test_react_cors_preflight_uses_configured_origin(): void
    {
        config()->set('cors.allowed_origins', ['http://localhost:5173']);

        $this->withHeaders([
            'Origin' => 'http://localhost:5173',
            'Access-Control-Request-Method' => 'POST',
            'Access-Control-Request-Headers' => 'authorization,content-type',
        ])->options('/api/v1/login')
            ->assertNoContent()
            ->assertHeader('Access-Control-Allow-Origin', 'http://localhost:5173');
    }
}
