<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Post;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Post
 */
class UserPostResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'              => $this->id,
            'title'           => $this->title,
            'link_with_slug'  => $this->link_with_slug,
            'is_private'      => $this->is_private,
            'is_trashed'      => $this->trashed(),
            'created_at_date' => $this->created_at?->toDateString(),
            'created_at_md'   => $this->created_at?->format('m/d'),
            'category'        => $this->category ? [
                'id'   => $this->category->id,
                'name' => $this->category->name,
                'icon' => $this->category->icon,
            ] : null,
        ];
    }
}
