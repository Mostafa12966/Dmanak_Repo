<?php

namespace Tests\Feature;

use App\Enums\MembershipRole;
use App\Enums\RepairStatus;
use App\Enums\ShopStatus;
use App\Models\RepairOrder;
use App\Models\Shop;
use App\Models\User;
use App\Models\Warranty;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CoreApiTest extends TestCase
{
    use RefreshDatabase;

    private function approvedShopWithAdmin(User $admin): array
    {
        $shop = Shop::create([
            'name' => 'Test Repair Shop',
            'phone' => '01000000000',
            'address' => 'Test address',
            'status' => ShopStatus::Approved,
        ]);
        $membership = $shop->memberships()->create([
            'user_id' => $admin->id,
            'role' => MembershipRole::ShopAdmin,
            'is_active' => true,
            'joined_at' => now(),
        ]);

        return [$shop, $membership];
    }

    public function test_shop_registration_and_admin_access(): void
    {
        $this->postJson('/api/v1/shops/register', [
            'name' => 'New Shop',
            'phone' => '01012345678',
            'address' => 'Street 1',
            'owner_name' => 'Shop Owner',
            'owner_email' => 'shop-owner@example.com',
            'owner_username' => 'shop_owner',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertCreated()->assertJsonPath('data.shop.status', 'pending');

        $owner = User::where('email', 'shop-owner@example.com')->firstOrFail();
        $this->assertDatabaseHas('shop_memberships', [
            'user_id' => $owner->id,
            'role' => 'shop_admin',
            'is_active' => false,
        ]);
    }

    public function test_super_admin_can_approve_reject_suspend_and_reactivate_shop(): void
    {
        $superAdmin = User::factory()->create(['is_super_admin' => true]);
        [$shop] = $this->approvedShopWithAdmin(User::factory()->create());
        $shop->memberships()->where('role', 'shop_admin')->update(['is_active' => false]);
        $shop->forceFill(['status' => ShopStatus::Pending])->save();
        $shop->refresh();
        Sanctum::actingAs($superAdmin);

        $this->postJson("/api/v1/admin/shops/{$shop->id}/approve")->assertOk();
        $this->postJson("/api/v1/admin/shops/{$shop->id}/suspend")->assertOk();
        $this->postJson("/api/v1/admin/shops/{$shop->id}/reactivate")->assertOk();

        $pendingShop = Shop::create([
            'name' => 'Reject Test',
            'phone' => '01000000002',
            'address' => 'Test',
            'status' => ShopStatus::Pending,
        ]);
        $this->postJson("/api/v1/admin/shops/{$pendingShop->id}/reject", [
            'reason' => 'Incomplete documentation',
        ])->assertOk()->assertJsonPath('data.shop.status', 'rejected');
    }

    public function test_duplicate_membership_and_second_active_admin_are_prevented(): void
    {
        $admin = User::factory()->create();
        [$shop] = $this->approvedShopWithAdmin($admin);
        $user = User::factory()->create();
        Sanctum::actingAs($admin);

        $this->postJson("/api/v1/shops/{$shop->id}/memberships", [
            'user_id' => $user->id,
            'role' => 'technician',
        ])->assertCreated();

        $this->postJson("/api/v1/shops/{$shop->id}/memberships", [
            'user_id' => $user->id,
            'role' => 'technician',
        ])->assertStatus(422);

        $this->postJson("/api/v1/shops/{$shop->id}/memberships", [
            'user_id' => User::factory()->create()->id,
            'role' => 'shop_admin',
        ])->assertStatus(422);
    }

    public function test_device_crud_is_isolated_to_its_shop(): void
    {
        $admin = User::factory()->create();
        [$shop] = $this->approvedShopWithAdmin($admin);
        Sanctum::actingAs($admin);

        $created = $this->postJson("/api/v1/shops/{$shop->id}/devices", [
            'device_type' => 'Laptop',
            'brand' => 'Lenovo',
            'model' => 'ThinkPad',
            'serial_number' => 'SN-1',
        ])->assertCreated();

        $deviceId = $created->json('data.device.id');
        $this->patchJson("/api/v1/shops/{$shop->id}/devices/{$deviceId}", [
            'model' => 'ThinkPad T14',
        ])->assertOk();

        $otherShop = Shop::create([
            'name' => 'Other',
            'phone' => '01000000001',
            'address' => 'Elsewhere',
            'status' => ShopStatus::Approved,
        ]);
        $this->getJson("/api/v1/shops/{$otherShop->id}/devices/{$deviceId}")
            ->assertForbidden();
    }

    public function test_repair_creation_tracking_status_history_and_suspension_rules(): void
    {
        $admin = User::factory()->create();
        [$shop, $adminMembership] = $this->approvedShopWithAdmin($admin);
        $device = $shop->devices()->create([
            'device_type' => 'Phone',
            'brand' => 'Apple',
            'model' => 'iPhone',
        ]);
        Sanctum::actingAs($admin);

        $created = $this->postJson("/api/v1/shops/{$shop->id}/repair-orders", [
            'device_id' => $device->id,
            'submitter_name' => 'Guest User',
            'submitter_phone' => '01055555555',
            'problem' => 'Screen issue',
        ])->assertCreated();

        $orderId = $created->json('data.repair_order.id');
        $trackingCode = $created->json('data.repair_order.tracking_code');
        $this->assertNotEmpty($trackingCode);

        $this->postJson("/api/v1/shops/{$shop->id}/repair-orders/{$orderId}/status", [
            'status' => 'delivered',
        ])->assertStatus(422);

        $this->postJson("/api/v1/shops/{$shop->id}/repair-orders/{$orderId}/status", [
            'status' => 'inspecting',
            'notes' => 'Initial inspection',
        ])->assertOk();

        $this->assertDatabaseHas('status_history', [
            'repair_order_id' => $orderId,
            'changed_by_membership_id' => $adminMembership->id,
            'status' => 'inspecting',
        ]);

        $this->getJson("/api/v1/tracking/{$trackingCode}")->assertOk();

        $shop->update(['status' => ShopStatus::Suspended]);
        $this->postJson("/api/v1/shops/{$shop->id}/repair-orders", [
            'device_id' => $device->id,
            'submitter_name' => 'Guest',
            'submitter_phone' => '01011111111',
            'problem' => 'Battery',
        ])->assertForbidden();
        $this->getJson("/api/v1/tracking/{$trackingCode}")->assertOk();
    }

    public function test_registered_customer_review_notification_and_history(): void
    {
        $customer = User::factory()->create();
        $admin = User::factory()->create();
        [$shop, $membership] = $this->approvedShopWithAdmin($admin);
        $device = $shop->devices()->create([
            'device_type' => 'Tablet',
            'brand' => 'Samsung',
            'model' => 'Tab',
        ]);
        $order = RepairOrder::create([
            'shop_id' => $shop->id,
            'device_id' => $device->id,
            'customer_id' => $customer->id,
            'created_by_membership_id' => $membership->id,
            'tracking_code' => 'DM-CUSTOMER-TEST',
            'submitter_name' => $customer->name,
            'submitter_phone' => '01099999999',
            'problem' => 'Test',
            'current_status' => RepairStatus::ReadyForPickup,
            'received_at' => now(),
        ]);

        Sanctum::actingAs($admin);
        $this->postJson("/api/v1/shops/{$shop->id}/repair-orders/{$order->id}/status", [
            'status' => 'delivered',
        ])->assertOk();

        $this->assertDatabaseHas('notifications', [
            'user_id' => $customer->id,
            'repair_order_id' => $order->id,
        ]);

        Sanctum::actingAs($customer);
        $this->postJson("/api/v1/repair-orders/{$order->id}/reviews", [
            'rating' => 5,
            'comment' => 'Excellent',
        ])->assertCreated();
        $this->postJson("/api/v1/repair-orders/{$order->id}/reviews", [
            'rating' => 4,
        ])->assertStatus(422);

        $this->getJson('/api/v1/repairs/history')->assertOk();
        $this->getJson('/api/v1/notifications')->assertOk();
        $this->postJson('/api/v1/notifications/read-all')->assertOk();
    }

    public function test_profile_and_password_updates(): void
    {
        $user = User::factory()->create([
            'password' => bcrypt('old-password'),
        ]);
        Sanctum::actingAs($user);

        $this->patchJson('/api/v1/profile', [
            'name' => 'Updated Name',
            'phone' => '01012345678',
        ])->assertOk();

        $this->putJson('/api/v1/profile/password', [
            'current_password' => 'old-password',
            'password' => 'new-password1',
            'password_confirmation' => 'new-password1',
        ])->assertOk();

        $this->assertTrue(password_verify('new-password1', $user->fresh()->password));
    }

    public function test_warranty_creation_and_admin_only_modification(): void
    {
        $admin = User::factory()->create();
        $technician = User::factory()->create();
        [$shop, $adminMembership] = $this->approvedShopWithAdmin($admin);
        $technicianMembership = $shop->memberships()->create([
            'user_id' => $technician->id,
            'role' => MembershipRole::Technician,
            'is_active' => true,
            'joined_at' => now(),
        ]);
        $device = $shop->devices()->create([
            'device_type' => 'Laptop',
            'brand' => 'Dell',
            'model' => 'XPS',
        ]);
        $order = RepairOrder::create([
            'shop_id' => $shop->id,
            'device_id' => $device->id,
            'created_by_membership_id' => $technicianMembership->id,
            'tracking_code' => 'DM-WARRANTY-TEST',
            'submitter_name' => 'Customer',
            'submitter_phone' => '01088888888',
            'problem' => 'Test',
            'current_status' => RepairStatus::Repaired,
            'received_at' => now(),
        ]);

        Sanctum::actingAs($technician);
        $this->postJson("/api/v1/shops/{$shop->id}/repair-orders/{$order->id}/warranties", [
            'duration_days' => 365,
            'start_date' => '2026-01-01',
            'terms' => 'Parts and labor',
        ])->assertCreated();

        Sanctum::actingAs($admin);
        $this->patchJson("/api/v1/shops/{$shop->id}/repair-orders/{$order->id}/warranty", [
            'duration_days' => 730,
            'terms' => 'Extended terms',
        ])->assertOk()->assertJsonPath('data.warranty.duration_days', 730);

        Sanctum::actingAs($technician);
        $this->patchJson("/api/v1/shops/{$shop->id}/repair-orders/{$order->id}/warranty", [
            'duration_days' => 100,
        ])->assertForbidden();

        $this->assertDatabaseHas('warranties', [
            'repair_order_id' => $order->id,
            'issued_by_membership_id' => $technicianMembership->id,
        ]);
    }

    public function test_warranty_privacy_lookup_duplicate_and_claim_rules(): void
    {
        $admin = User::factory()->create();
        $customer = User::factory()->create([
            'phone' => '01077777777',
        ]);
        $otherCustomer = User::factory()->create();
        [$shop, $adminMembership] = $this->approvedShopWithAdmin($admin);
        $device = $shop->devices()->create([
            'device_type' => 'Phone',
            'brand' => 'Test',
            'model' => 'Secure',
        ]);
        $order = RepairOrder::create([
            'shop_id' => $shop->id,
            'device_id' => $device->id,
            'customer_id' => $customer->id,
            'created_by_membership_id' => $adminMembership->id,
            'tracking_code' => 'DM-SECURE-WARRANTY',
            'submitter_name' => $customer->name,
            'submitter_phone' => '01077777777',
            'submitter_email' => $customer->email,
            'problem' => 'Test',
            'current_status' => RepairStatus::Delivered,
            'received_at' => now(),
            'delivered_at' => now(),
        ]);
        Sanctum::actingAs($admin);
        $created = $this->postJson("/api/v1/shops/{$shop->id}/repair-orders/{$order->id}/warranties", [
            'duration_days' => 365,
            'start_date' => '2026-12-25',
            'terms' => 'Parts and labor',
        ])->assertCreated();
        $warrantyId = $created->json('data.warranty.id');
        $code = $created->json('data.warranty.warranty_code');

        $this->postJson("/api/v1/shops/{$shop->id}/repair-orders/{$order->id}/warranties", [
            'duration_days' => 365,
            'start_date' => '2026-12-25',
        ])->assertStatus(422);

        Sanctum::actingAs($otherCustomer);
        $this->getJson("/api/v1/warranties/{$warrantyId}")->assertNotFound();

        Sanctum::actingAs($customer);
        $this->getJson("/api/v1/warranties")->assertOk();
        $this->getJson("/api/v1/warranties/{$warrantyId}")->assertOk();

        $this->postJson('/api/v1/warranties/lookup', [
            'warranty_code' => $code,
            'phone' => '01077777777',
        ])->assertOk();

        $this->postJson('/api/v1/warranties/lookup', [
            'warranty_code' => 'DM-W-INVALID000',
            'phone' => '01077777777',
        ])->assertStatus(422);
    }

    public function test_unregistered_repair_warranty_can_be_claimed_only_by_matching_account(): void
    {
        $admin = User::factory()->create();
        [$shop, $adminMembership] = $this->approvedShopWithAdmin($admin);
        $device = $shop->devices()->create([
            'device_type' => 'Laptop',
            'brand' => 'Test',
            'model' => 'Claim',
        ]);
        $order = RepairOrder::create([
            'shop_id' => $shop->id,
            'device_id' => $device->id,
            'created_by_membership_id' => $adminMembership->id,
            'tracking_code' => 'DM-CLAIM-WARRANTY',
            'submitter_name' => 'Unregistered Customer',
            'submitter_phone' => '01066666666',
            'problem' => 'Test',
            'current_status' => RepairStatus::Delivered,
            'received_at' => now(),
            'delivered_at' => now(),
        ]);
        Sanctum::actingAs($admin);
        $created = $this->postJson("/api/v1/shops/{$shop->id}/repair-orders/{$order->id}/warranties", [
            'duration_days' => 365,
            'start_date' => '2026-12-25',
        ])->assertCreated();
        $code = $created->json('data.warranty.warranty_code');

        $other = User::factory()->create(['phone' => '01011111111']);
        Sanctum::actingAs($other);
        $this->postJson('/api/v1/warranties/claim', [
            'warranty_code' => $code,
            'phone' => '01066666666',
        ])->assertForbidden();

        $owner = User::factory()->create(['phone' => '01066666666']);
        Sanctum::actingAs($owner);
        $this->postJson('/api/v1/warranties/claim', [
            'warranty_code' => $code,
            'phone' => '01066666666',
        ])->assertOk();

        $another = User::factory()->create(['phone' => '01066666666']);
        Sanctum::actingAs($another);
        $this->postJson('/api/v1/warranties/claim', [
            'warranty_code' => $code,
            'phone' => '01066666666',
        ])->assertStatus(409);
    }

    public function test_registration_honors_requested_username(): void
    {
        $this->postJson('/api/v1/register', [
            'name' => 'Named User',
            'username' => 'named_user',
            'email' => 'named@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertCreated();

        $this->assertDatabaseHas('users', [
            'email' => 'named@example.com',
            'username' => 'named_user',
        ]);
    }

    public function test_public_tracking_does_not_expose_submitter_personal_information(): void
    {
        $admin = User::factory()->create();
        [$shop, $membership] = $this->approvedShopWithAdmin($admin);
        $device = $shop->devices()->create([
            'device_type' => 'Phone',
            'brand' => 'Test',
            'model' => 'One',
        ]);
        $order = RepairOrder::create([
            'shop_id' => $shop->id,
            'device_id' => $device->id,
            'created_by_membership_id' => $membership->id,
            'tracking_code' => 'DM-PRIVATE-TEST',
            'submitter_name' => 'Private Name',
            'submitter_phone' => '01000000000',
            'submitter_email' => 'private@example.com',
            'problem' => 'Private problem',
            'current_status' => RepairStatus::Received,
            'received_at' => now(),
        ]);

        $response = $this->getJson('/api/v1/tracking/DM-PRIVATE-TEST')
            ->assertOk()
            ->assertJsonPath('data.repair_order.tracking_code', 'DM-PRIVATE-TEST');

        $json = $response->json('data.repair_order');
        $this->assertArrayNotHasKey('submitter_name', $json);
        $this->assertArrayNotHasKey('submitter_phone', $json);
        $this->assertArrayNotHasKey('submitter_email', $json);
        $this->assertArrayNotHasKey('customer_id', $json);
    }

    public function test_shop_status_actions_reject_invalid_transitions(): void
    {
        $superAdmin = User::factory()->create(['is_super_admin' => true]);
        [$shop] = $this->approvedShopWithAdmin(User::factory()->create());
        Sanctum::actingAs($superAdmin);

        $this->postJson("/api/v1/admin/shops/{$shop->id}/approve")
            ->assertStatus(422);
        $this->postJson("/api/v1/admin/shops/{$shop->id}/reject", ['reason' => 'Test'])
            ->assertStatus(422);

        $shop->update(['status' => ShopStatus::Suspended]);
        $this->postJson("/api/v1/admin/shops/{$shop->id}/approve")
            ->assertStatus(422);
        $this->postJson("/api/v1/admin/shops/{$shop->id}/reactivate")
            ->assertOk();
    }
}
