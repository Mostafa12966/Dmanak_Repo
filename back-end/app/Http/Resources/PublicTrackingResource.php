<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PublicTrackingResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'tracking_code' => $this->tracking_code,
            'current_status' => $this->current_status?->value ?? $this->current_status,
            'received_at' => $this->received_at,
            'delivered_at' => $this->delivered_at,
            'status_history' => $this->whenLoaded(
                'statusHistory',
                fn () => $this->statusHistory->map(fn ($history) => [
                    'status' => $history->status?->value ?? $history->status,
                    'created_at' => $history->created_at,
                ])
            ),
        ];
    }
}
