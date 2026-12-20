<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

#[Fillable(['name', 'username', 'email', 'phone', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_super_admin' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    /** Memberships of this account across shops (one row per shop). */
    public function shopMemberships(): HasMany
    {
        return $this->hasMany(ShopMembership::class);
    }

    public function activeShopMemberships(): HasMany
    {
        return $this->hasMany(ShopMembership::class)->where('is_active', true);
    }

    /** Orders where this account is the customer. */
    public function customerRepairOrders(): HasMany
    {
        return $this->hasMany(RepairOrder::class, 'customer_id');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class, 'customer_id');
    }

    /**
     * App notifications from the v1.1 notifications table.
     * Named appNotifications() so it does not collide with the Notifiable trait.
     */
    public function appNotifications(): HasMany
    {
        return $this->hasMany(Notification::class);
    }

    public function reviewedShops(): HasMany
    {
        return $this->hasMany(Shop::class, 'reviewed_by');
    }

    public function sentInvitations(): HasMany
    {
        return $this->hasMany(ShopMembership::class, 'invited_by');
    }
}
