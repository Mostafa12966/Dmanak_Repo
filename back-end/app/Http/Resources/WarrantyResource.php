<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class WarrantyResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'repair_order_id' => $this->repair_order_id,
            'issued_by_membership_id' => $this->issued_by_membership_id,
            'warranty_code' => $this->warranty_code,
            'customer_id' => $this->customer_id,
            'shop_id' => $this->shop_id,
            'claimed_at' => $this->claimed_at,
            'duration_days' => $this->duration_days,
            'start_date' => $this->start_date,
            'end_date' => $this->end_date,
            'terms' => $this->terms,
            // The UI and the public lookup both need the state, not only the end date.
            'status' => $this->isActive() ? 'active' : 'expired',
            'is_active' => $this->isActive(),
            'device' => $this->whenLoaded('repairOrder', function () {
                $device = $this->repairOrder?->device;

                return $device ? new DeviceResource($device) : null;
            }),
            'shop' => $this->whenLoaded('shop', fn () => $this->shop ? new ShopResource($this->shop) : null),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
