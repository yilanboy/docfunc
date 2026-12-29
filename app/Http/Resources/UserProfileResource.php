<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin User
 */
class UserProfileResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'               => $this->id,
            'name'             => $this->name,
            'gravatar_url'     => $this->gravatar_url,
            'introduction'     => $this->introduction,
            'created_at_date'  => $this->created_at?->format('Y/m/d'),
            'created_at_human' => $this->created_at?->diffForHumans(),
        ];
    }
}
