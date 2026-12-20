<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Warranty extends Model
{
    use HasFactory;

    protected $fillable = [
        'repair_order_id',
        'issued_by_membership_id',
        'duration_days',
        'start_date',
        'end_date',
        'terms',
    ];

    protected function casts(): array
    {
        return [
            'duration_days' => 'integer',
            'start_date' => 'date',
            'end_date' => 'date',
        ];
    }

    public function repairOrder(): BelongsTo
    {
        return $this->belongsTo(RepairOrder::class);
    }

    public function issuedByMembership(): BelongsTo
    {
        return $this->belongsTo(ShopMembership::class, 'issued_by_membership_id');
    }

    public function isActive(): bool
    {
        return $this->end_date->isFuture();
    }
}
