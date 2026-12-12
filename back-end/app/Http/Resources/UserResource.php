<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $data = [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'email_verified_at' => $this->email_verified_at,
            'created_at' => $this->created_at,
        ];

        if (array_key_exists('username', $this->getAttributes())) {
            $data['username'] = $this->username;
        }

        if (array_key_exists('phone', $this->getAttributes())) {
            $data['phone'] = $this->phone;
        }

        if (array_key_exists('is_super_admin', $this->getAttributes())) {
            $data['is_super_admin'] = (bool) $this->is_super_admin;
        }

        if (array_key_exists('is_active', $this->getAttributes())) {
            $data['is_active'] = (bool) $this->is_active;
        }

        return $data;
    }
}
