<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * What a shop applicant sees while they are still logged out: the name, the
 * decision and the reason for it. Contact details, the reviewing admin's id
 * and the internal timestamps stay out, because this endpoint is public and
 * its ids are guessable.
 */
class PublicShopApplicationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $status = $this->status?->value ?? $this->status;

        return [
            'id' => $this->id,
            'name' => $this->name,
            'status' => $status,
            'created_at' => $this->created_at,
            'rejection_reason' => $status === 'rejected' ? $this->rejection_reason : null,
        ];
    }
}
