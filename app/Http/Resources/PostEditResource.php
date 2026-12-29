<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Post;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Post
 */
class PostEditResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'              => $this->id,
            'category_id'     => $this->category_id,
            'is_private'      => $this->is_private,
            'cover_image_url' => $this->cover_image_url,
            'title'           => $this->title,
            'tags'            => $this->tags_json,
            'body'            => $this->body,
        ];
    }
}
