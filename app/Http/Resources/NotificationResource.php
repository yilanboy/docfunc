<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Notifications\DatabaseNotification;

/**
 * @mixin DatabaseNotification
 */
class NotificationResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $payload = $this->data;

        return [
            'id'               => $this->id,
            'post_title'       => is_string($payload['post_title'] ?? null) ? $payload['post_title'] : '',
            'post_link'        => is_string($payload['post_link'] ?? null) ? $payload['post_link'] : '',
            'created_at'       => $this->created_at?->toDateTimeString() ?? '',
            'created_at_human' => $this->created_at?->diffForHumans() ?? '',
        ];
    }
}
