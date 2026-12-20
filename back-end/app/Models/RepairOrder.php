<?php

namespace App\Models;

use App\Enums\RepairStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class RepairOrder extends Model
{
    use HasFactory;

    protected $fillable = [
        'shop_id',
        'device_id',
        'customer_id',
        'created_by_membership_id',
        'technician_membership_id',
        'tracking_code',
        'submitter_name',
        'submitter_phone',
        'submitter_email',
        'problem',
        'current_status',
        'received_at',
        'delivered_at',
    ];

    protected function casts(): array
    {
        return [
            'current_status' => RepairStatus::class,
            'received_at' => 'datetime',
            'delivered_at' => 'datetime',
        ];
    }

    public function shop(): BelongsTo
    {
        return $this->belongsTo(Shop::class);
    }

    public function device(): BelongsTo
    {
        return $this->belongsTo(Device::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function createdByMembership(): BelongsTo
    {
        return $this->belongsTo(ShopMembership::class, 'created_by_membership_id');
    }

    public function technicianMembership(): BelongsTo
    {
        return $this->belongsTo(ShopMembership::class, 'technician_membership_id');
    }

    public function statusHistory(): HasMany
    {
        return $this->hasMany(StatusHistory::class)->orderBy('created_at');
    }

    public function warranty(): HasOne
    {
        return $this->hasOne(Warranty::class);
    }

    public function review(): HasOne
    {
        return $this->hasOne(Review::class);
    }

    public function appNotifications(): HasMany
    {
        return $this->hasMany(Notification::class);
    }
}
