<?php

namespace App\Models;

use App\Enums\MembershipRole;
use App\Enums\MembershipStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ShopMembership extends Model
{
    use HasFactory;

    protected $fillable = [
        'shop_id',
        'user_id',
        'role',
        'is_active',
        'invited_by',
        'joined_at',
    ];

    protected function casts(): array
    {
        return [
            'role' => MembershipRole::class,
            'is_active' => 'boolean',
            'joined_at' => 'datetime',
        ];
    }

    public function shop(): BelongsTo
    {
        return $this->belongsTo(Shop::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function invitedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'invited_by');
    }

    public function createdRepairOrders(): HasMany
    {
        return $this->hasMany(RepairOrder::class, 'created_by_membership_id');
    }

    public function assignedRepairOrders(): HasMany
    {
        return $this->hasMany(RepairOrder::class, 'technician_membership_id');
    }

    public function statusChanges(): HasMany
    {
        return $this->hasMany(StatusHistory::class, 'changed_by_membership_id');
    }

    public function issuedWarranties(): HasMany
    {
        return $this->hasMany(Warranty::class, 'issued_by_membership_id');
    }

    /**
     * Bridge to App\Enums\MembershipStatus, which App\Authorization\ShopAuthorizationContext expects.
     */
    public function membershipStatus(): MembershipStatus
    {
        return $this->is_active ? MembershipStatus::Active : MembershipStatus::Inactive;
    }

    public function isAdmin(): bool
    {
        return $this->role === MembershipRole::ShopAdmin;
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}
