<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Passkey;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Passkey
 */
class PasskeyResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'                 => $this->id,
            'name'               => $this->name,
            'created_at_human'   => $this->created_at?->diffForHumans(),
            'last_used_at'       => $this->last_used_at?->toIso8601String(),
            'last_used_at_human' => $this->last_used_at?->diffForHumans(),
            'authenticator_name' => $this->authenticator_name,
            'is_usb'             => is_array($this->data['transports'] ?? null)
                && in_array('usb', $this->data['transports'], true),
        ];
    }
}
