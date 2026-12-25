<?php

namespace Tests\Feature;

use App\Enums\MembershipRole;
use App\Enums\ShopStatus;
use App\Models\Shop;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class FourRoleWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_shop_registration_creates_pending_owner_membership(): void
    {
        $this->postJson('/api/v1/shops/register', [
            'name' => 'Role Shop',
            'address' => 'Test Address',
            'phone' => '01012345678',
            'owner_name' => 'Shop Owner',
            'owner_email' => 'owner@example.com',
            'owner_username' => 'shop_owner',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])
            ->assertCreated()
            ->assertJsonPath('data.shop.status', 'pending');

        $owner = User::where('email', 'owner@example.com')->firstOrFail();
        $this->assertDatabaseHas('shop_memberships', [
            'user_id' => $owner->id,
            'role' => MembershipRole::ShopAdmin->value,
            'is_active' => false,
        ]);
    }

    public function test_super_admin_approval_activates_owner_and_rejection_deactivates_membership(): void
    {
        $superAdmin = User::factory()->create(['is_super_admin' => true]);
        $shop = Shop::create([
            'name' => 'Approval Shop',
            'address' => 'Test',
            'phone' => '01000000001',
            'status' => ShopStatus::Pending,
        ]);
        $owner = User::factory()->create();
        $membership = $shop->memberships()->create([
            'user_id' => $owner->id,
            'role' => MembershipRole::ShopAdmin,
            'is_active' => false,
        ]);

        Sanctum::actingAs($superAdmin);
        $this->postJson("/api/v1/admin/shops/{$shop->id}/approve")
            ->assertOk()
            ->assertJsonPath('data.shop.status', 'approved');
        $this->assertTrue((bool) $membership->fresh()->is_active);

        $second = Shop::create([
            'name' => 'Reject Shop',
            'address' => 'Test',
            'phone' => '01000000002',
            'status' => ShopStatus::Pending,
        ]);
        $secondOwner = User::factory()->create();
        $secondMembership = $second->memberships()->create([
            'user_id' => $secondOwner->id,
            'role' => MembershipRole::ShopAdmin,
            'is_active' => false,
        ]);

        $this->postJson("/api/v1/admin/shops/{$second->id}/reject", ['reason' => 'Incomplete'])
            ->assertOk()
            ->assertJsonPath('data.shop.status', 'rejected');
        $this->assertFalse((bool) $secondMembership->fresh()->is_active);
    }

    public function test_non_super_admin_cannot_approve_shop(): void
    {
        $customer = User::factory()->create();
        $shop = Shop::create([
            'name' => 'Protected Shop',
            'address' => 'Test',
            'phone' => '01000000003',
            'status' => ShopStatus::Pending,
        ]);

        Sanctum::actingAs($customer);
        $this->postJson("/api/v1/admin/shops/{$shop->id}/approve")
            ->assertForbidden();
    }

    public function test_technician_invitation_can_be_activated_once(): void
    {
        $shop = Shop::create([
            'name' => 'Invitation Shop',
            'address' => 'Test',
            'phone' => '01000000004',
            'status' => ShopStatus::Approved,
        ]);
        $admin = User::factory()->create();
        $adminMembership = $shop->memberships()->create([
            'user_id' => $admin->id,
            'role' => MembershipRole::ShopAdmin,
            'is_active' => true,
        ]);

        Sanctum::actingAs($admin);
        $invite = $this->postJson("/api/v1/shops/{$shop->id}/technicians/invitations", [
            'name' => 'Invited Technician',
            'email' => 'technician@example.com',
            'username' => 'invited_technician',
        ])
            ->assertCreated();
        $token = $invite->json('data.activation_token');
        $this->assertNotEmpty($token);
        $this->assertDatabaseMissing('users', ['email' => 'technician@example.com']);

        $activate = $this->withHeader('Accept', 'application/json')
            ->postJson("/api/v1/technician-invitations/{$token}/activate", [
                'password' => 'password123',
                'password_confirmation' => 'password123',
                'username' => 'invited_technician',
            ])
            ->assertOk();
        $this->assertDatabaseHas('users', [
            'email' => 'technician@example.com',
        ]);
        $this->assertDatabaseHas('shop_memberships', [
            'shop_id' => $shop->id,
            'role' => MembershipRole::Technician->value,
            'is_active' => true,
        ]);

        $this->postJson("/api/v1/technician-invitations/{$token}/activate", [
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])
            ->assertStatus(409);
        $this->assertTrue((bool) $adminMembership->is_active);
    }

    public function test_customer_cannot_access_super_admin_and_technician_cannot_register_publicly(): void
    {
        $customer = User::factory()->create();
        Sanctum::actingAs($customer);
        $this->getJson('/api/v1/admin/dashboard')->assertForbidden();

        $this->postJson('/api/v1/register', [
            'name' => 'Role Escalation',
            'email' => 'role-escalation@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'is_super_admin' => true,
            'role' => 'technician',
        ])
            ->assertCreated();

        $this->assertDatabaseHas('users', [
            'email' => 'role-escalation@example.com',
            'is_super_admin' => false,
        ]);
    }

    public function test_pending_and_suspended_shops_block_shop_context(): void
    {
        $pending = Shop::create([
            'name' => 'Pending Shop',
            'address' => 'Test',
            'phone' => '01000000005',
            'status' => ShopStatus::Pending,
        ]);
        $owner = User::factory()->create();
        $pending->memberships()->create([
            'user_id' => $owner->id,
            'role' => MembershipRole::ShopAdmin,
            'is_active' => false,
        ]);

        Sanctum::actingAs($owner);
        $this->getJson("/api/v1/shops/{$pending->id}")
            ->assertForbidden();

        $pending->update(['status' => ShopStatus::Suspended]);
        $this->getJson("/api/v1/shops/{$pending->id}")
            ->assertForbidden();
    }
}
