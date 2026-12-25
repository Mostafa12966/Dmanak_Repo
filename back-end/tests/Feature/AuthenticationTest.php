<?php

namespace Tests\Feature;

use App\Enums\MembershipRole;
use App\Enums\ShopStatus;
use App\Models\Shop;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_register_and_receive_a_sanctum_token(): void
    {
        $response = $this->postJson('/api/v1/register', [
            'name' => 'Test User',
            'email' => 'registered@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'device_name' => 'Registration device',
        ]);

        $response
            ->assertCreated()
            ->assertJson([
                'success' => true,
                'message' => 'Registration successful.',
            ])
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    'token',
                    'user' => ['id', 'name', 'email', 'email_verified_at', 'created_at'],
                ],
            ]);

        $this->assertDatabaseHas('users', [
            'email' => 'registered@example.com',
            'name' => 'Test User',
        ]);
        $this->assertDatabaseHas('personal_access_tokens', [
            'name' => 'Registration device',
        ]);
    }

    public function test_registration_validation_is_consistent(): void
    {
        $this->postJson('/api/v1/register', [])
            ->assertStatus(422)
            ->assertJson([
                'success' => false,
            ])
            ->assertJsonStructure([
                'success',
                'message',
                'errors' => ['name', 'email', 'password'],
            ]);
    }

    public function test_duplicate_registration_email_is_rejected(): void
    {
        User::factory()->create(['email' => 'duplicate@example.com']);

        $this->postJson('/api/v1/register', [
            'name' => 'Another User',
            'email' => 'duplicate@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])
            ->assertStatus(422)
            ->assertJsonFragment([
                'This email is already registered.',
            ]);
    }

    public function test_registration_normalizes_name_and_email(): void
    {
        $this->postJson('/api/v1/register', [
            'name' => '  Test User  ',
            'email' => '  NORMALIZED@Example.COM  ',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])
            ->assertCreated();

        $this->assertDatabaseHas('users', [
            'name' => 'Test User',
            'email' => 'normalized@example.com',
        ]);
    }

    public function test_registration_rejects_password_confirmation_mismatch(): void
    {
        $this->postJson('/api/v1/register', [
            'name' => 'Test User',
            'email' => 'mismatch@example.com',
            'password' => 'password123',
            'password_confirmation' => 'different123',
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['password']);
    }

    public function test_user_can_login_and_receive_a_sanctum_token(): void
    {
        $user = User::factory()->create([
            'email' => 'login@example.com',
            'password' => Hash::make('password123'),
        ]);

        $response = $this->postJson('/api/v1/login', [
            'email' => 'login@example.com',
            'password' => 'password123',
            'device_name' => 'Test device',
        ]);

        $response
            ->assertOk()
            ->assertJson([
                'success' => true,
                'message' => 'Login successful.',
            ])
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    'token',
                    'user' => ['id', 'name', 'email', 'email_verified_at', 'created_at'],
                ],
            ]);

        $this->assertDatabaseHas('personal_access_tokens', [
            'tokenable_id' => $user->id,
            'name' => 'Test device',
        ]);
    }

    public function test_login_rejects_invalid_credentials(): void
    {
        $this->postJson('/api/v1/login', [
            'email' => 'missing@example.com',
            'password' => 'wrong-password',
        ])
            ->assertStatus(422)
            ->assertJson([
                'success' => false,
            ])
            ->assertJsonStructure([
                'success',
                'message',
                'errors',
            ]);
    }

    public function test_login_normalizes_email(): void
    {
        $user = User::factory()->create([
            'email' => 'normalized@example.com',
            'password' => Hash::make('password123'),
        ]);

        $this->postJson('/api/v1/login', [
            'email' => '  NORMALIZED@Example.COM ',
            'password' => 'password123',
        ])
            ->assertOk()
            ->assertJsonPath('data.user.id', $user->id);
    }

    public function test_inactive_user_cannot_login_when_schema_supports_is_active(): void
    {
        if (! Schema::hasColumn('users', 'is_active')) {
            Schema::table('users', function (Blueprint $table) {
                $table->boolean('is_active')->default(true);
            });
        }

        $user = User::factory()->create([
            'email' => 'inactive@example.com',
            'password' => Hash::make('password123'),
        ]);
        $user->forceFill(['is_active' => false])->save();

        $this->postJson('/api/v1/login', [
            'email' => 'inactive@example.com',
            'password' => 'password123',
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['email'])
            ->assertJsonFragment([
                'Your account is currently unavailable. This account is inactive.',
            ]);
    }

    public function test_login_validation_uses_a_consistent_error_response(): void
    {
        $this->postJson('/api/v1/login', [])
            ->assertStatus(422)
            ->assertJson([
                'success' => false,
            ])
            ->assertJsonStructure([
                'success',
                'message',
                'errors' => ['email', 'password'],
            ]);
    }

    public function test_authenticated_user_can_access_me_endpoint(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->getJson('/api/v1/me')
            ->assertOk()
            ->assertJson([
                'success' => true,
                'data' => [
                    'user' => [
                        'id' => $user->id,
                        'email' => $user->email,
                    ],
                ],
            ]);
    }

    public function test_me_endpoint_includes_active_multi_shop_memberships(): void
    {
        $user = User::factory()->create();
        $shop = Shop::create([
            'name' => 'Test Shop',
            'phone' => '01012345678',
            'address' => 'Test Address',
            'status' => ShopStatus::Approved,
        ]);
        $shop->memberships()->create([
            'user_id' => $user->id,
            'role' => MembershipRole::ShopAdmin,
            'is_active' => true,
            'joined_at' => now(),
        ]);
        Sanctum::actingAs($user);

        $this->getJson('/api/v1/me')
            ->assertOk()
            ->assertJsonPath('data.memberships.0.shop_id', $shop->id)
            ->assertJsonPath('data.memberships.0.role', 'shop_admin')
            ->assertJsonPath('data.memberships.0.shop.status', 'approved');
    }

    public function test_unauthenticated_user_cannot_access_me_endpoint(): void
    {
        $this->getJson('/api/v1/me')
            ->assertUnauthorized()
            ->assertJson([
                'success' => false,
                'message' => 'Authentication is required.',
            ]);
    }

    public function test_non_super_admin_cannot_access_super_admin_dashboard(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->getJson('/api/v1/admin/dashboard')
            ->assertForbidden()
            ->assertJson([
                'success' => false,
                'message' => 'You are not authorized to access this resource.',
            ]);
    }

    public function test_super_admin_can_access_super_admin_dashboard_when_column_exists(): void
    {
        $user = User::factory()->create();
        $user->setRawAttributes(array_merge($user->getAttributes(), ['is_super_admin' => 1]));
        Sanctum::actingAs($user);

        $this->getJson('/api/v1/admin/dashboard')
            ->assertOk()
            ->assertJson([
                'success' => true,
                'message' => 'Welcome Super Admin.',
            ]);
    }

    public function test_unknown_api_route_has_consistent_error_response(): void
    {
        $this->getJson('/api/v1/unknown')
            ->assertNotFound()
            ->assertJson([
                'success' => false,
                'message' => 'The requested resource was not found.',
            ]);
    }

    public function test_current_device_logout_revokes_only_the_current_personal_access_token(): void
    {
        $user = User::factory()->create();
        $firstToken = $user->createToken('First device');
        $secondToken = $user->createToken('Second device');

        $this->withToken($firstToken->plainTextToken)
            ->postJson('/api/v1/logout')
            ->assertOk()
            ->assertJson([
                'success' => true,
                'message' => 'Logout successful.',
            ]);

        $this->assertDatabaseMissing('personal_access_tokens', [
            'id' => $firstToken->accessToken->id,
        ]);
        $this->assertDatabaseHas('personal_access_tokens', [
            'id' => $secondToken->accessToken->id,
        ]);
    }

    public function test_logout_all_revokes_every_personal_access_token(): void
    {
        $user = User::factory()->create();
        $firstToken = $user->createToken('First device');
        $secondToken = $user->createToken('Second device');

        $this->withToken($firstToken->plainTextToken)
            ->postJson('/api/v1/logout-all')
            ->assertOk()
            ->assertJson([
                'success' => true,
                'message' => 'Logged out from all devices successfully.',
            ]);

        $this->assertDatabaseMissing('personal_access_tokens', [
            'id' => $firstToken->accessToken->id,
        ]);
        $this->assertDatabaseMissing('personal_access_tokens', [
            'id' => $secondToken->accessToken->id,
        ]);
    }

    public function test_login_attempts_are_rate_limited(): void
    {
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->postJson('/api/v1/login', [
                'email' => 'limited@example.com',
                'password' => 'wrong-password',
            ]);
        }

        $this->postJson('/api/v1/login', [
            'email' => 'limited@example.com',
            'password' => 'wrong-password',
        ])
            ->assertStatus(429)
            ->assertJson([
                'success' => false,
                'message' => 'Too many login attempts. Please try again later.',
            ]);
    }

    public function test_registration_attempts_are_rate_limited_separately(): void
    {
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->postJson('/api/v1/register', [
                'name' => 'Limited User',
                'email' => 'limited-registration@example.com',
                'password' => 'password123',
                'password_confirmation' => 'password123',
            ]);
        }

        $this->postJson('/api/v1/register', [
            'name' => 'Limited User',
            'email' => 'limited-registration@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])
            ->assertStatus(429)
            ->assertJson([
                'success' => false,
                'message' => 'Too many registration attempts. Please try again later.',
            ]);
    }
}
