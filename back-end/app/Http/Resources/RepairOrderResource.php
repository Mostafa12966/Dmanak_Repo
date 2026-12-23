<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RepairOrderResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'shop_id' => $this->shop_id,
            'device_id' => $this->device_id,
            'customer_id' => $this->customer_id,
            'created_by_membership_id' => $this->created_by_membership_id,
            'technician_membership_id' => $this->technician_membership_id,
            'tracking_code' => $this->tracking_code,
            'submitter_name' => $this->submitter_name,
            'submitter_phone' => $this->submitter_phone,
            'submitter_email' => $this->submitter_email,
            'problem' => $this->problem,
            'current_status' => $this->current_status?->value ?? $this->current_status,
            'received_at' => $this->received_at,
            'delivered_at' => $this->delivered_at,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'device' => $this->whenLoaded('device', fn () => new DeviceResource($this->device)),
            'customer' => $this->whenLoaded('customer', fn () => $this->customer ? new UserResource($this->customer) : null),
            'technician_membership' => $this->whenLoaded('technicianMembership', fn () => $this->technicianMembership ? new MembershipResource($this->technicianMembership) : null),
            'status_history' => $this->whenLoaded('statusHistory', StatusHistoryResource::collection($this->statusHistory)),
            'warranty' => $this->whenLoaded('warranty', fn () => $this->warranty ? new WarrantyResource($this->warranty) : null),
            'review' => $this->whenLoaded('review', fn () => $this->review ? new ReviewResource($this->review) : null),
        ];
    }
}
