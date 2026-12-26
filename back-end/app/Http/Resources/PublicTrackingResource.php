<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The guest tracking payload: enough for the customer's own receipt and
 * timeline (device, problem, warranty state) and nothing else. Contact
 * details, prices and internal ids stay out of it.
 */
class PublicTrackingResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'tracking_code' => $this->tracking_code,
            'current_status' => $this->current_status?->value ?? $this->current_status,
            'submitter_name' => $this->submitter_name,
            'problem' => $this->problem,
            'received_at' => $this->received_at,
            'delivered_at' => $this->delivered_at,
            'shop' => $this->whenLoaded('shop', fn () => $this->shop ? [
                'name' => $this->shop->name,
            ] : null),
            'device' => $this->whenLoaded('device', fn () => $this->device ? [
                'device_type' => $this->device->device_type,
                'brand' => $this->device->brand,
                'model' => $this->device->model,
            ] : null),
            'warranty' => $this->whenLoaded('warranty', fn () => $this->warranty ? [
                'status' => $this->warranty->isActive() ? 'active' : 'expired',
                'start_date' => $this->warranty->start_date,
                'end_date' => $this->warranty->end_date,
                'terms' => $this->warranty->terms,
            ] : null),
            'status_history' => $this->whenLoaded(
                'statusHistory',
                fn () => $this->statusHistory->map(fn ($history) => [
                    'status' => $history->status?->value ?? $history->status,
                    'notes' => $history->notes,
                    'created_at' => $history->created_at,
                ])
            ),
        ];
    }
}
