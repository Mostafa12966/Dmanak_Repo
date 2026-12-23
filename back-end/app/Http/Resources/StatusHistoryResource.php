<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class StatusHistoryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'repair_order_id' => $this->repair_order_id,
            'changed_by_membership_id' => $this->changed_by_membership_id,
            'status' => $this->status?->value ?? $this->status,
            'notes' => $this->notes,
            'created_at' => $this->created_at,
        ];
    }
}
