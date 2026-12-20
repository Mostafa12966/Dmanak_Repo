<?php

namespace App\Models;

use App\Enums\RepairStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StatusHistory extends Model
{
    use HasFactory;

    /** The v1.1 spec names this table in the singular. */
    protected $table = 'status_history';

    /** Append-only rows: created_at only, no updated_at. */
    const UPDATED_AT = null;

    protected $fillable = [
        'repair_order_id',
        'changed_by_membership_id',
        'status',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'status' => RepairStatus::class,
            'created_at' => 'datetime',
        ];
    }

    public function repairOrder(): BelongsTo
    {
        return $this->belongsTo(RepairOrder::class);
    }

    public function changedByMembership(): BelongsTo
    {
        return $this->belongsTo(ShopMembership::class, 'changed_by_membership_id');
    }
}
