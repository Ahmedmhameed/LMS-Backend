<?php

namespace App\Http\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin User
 */
class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'roles' => $this->whenLoaded('roles', fn () => $this->roles->pluck('name')),
            'profile' => $this->whenLoaded('profile', function () {
                /** @var \App\Models\UserProfile|null $profile */
                $profile = $this->resource->profile;

                return [
                    'avatar' => $profile?->avatar,
                    'institution' => $profile?->institution,
                    'department' => $profile?->department,
                    'bio' => $profile?->bio,
                ];
            }),
        ];
    }
}
