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
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'locale' => $this->locale,
            'is_platform_admin' => (bool) $this->is_platform_admin,
            'email_verified_at' => $this->email_verified_at?->toISOString(),
            'organizations' => OrganizationResource::collection($this->whenLoaded('organizations')),
        ];
    }
}
