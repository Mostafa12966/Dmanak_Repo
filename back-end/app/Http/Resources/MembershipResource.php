<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MembershipResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'shop_id' => $this->shop_id,
            'user_id' => $this->user_id,
            'role' => $this->role?->value ?? $this->role,
            'is_active' => (bool) $this->is_active,
            'joined_at' => $this->joined_at,
            'created_at' => $this->created_at,
            'user' => $this->whenLoaded('user', fn () => new UserResource($this->user)),
            'shop' => $this->whenLoaded('shop', fn () => new ShopResource($this->shop)),
        ];
    }
}
