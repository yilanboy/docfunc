<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Post;
use App\Models\Tag;
use App\Services\ContentService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Post
 */
class PostDetailResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'              => $this->id,
            'title'           => $this->title,
            'body'            => $this->body,
            'excerpt'         => $this->excerpt,
            'cover_image_url' => $this->cover_image_url,
            'link_with_slug'  => $this->link_with_slug,
            'created_at_date' => $this->created_at?->toDateString(),
            'updated_at_date' => $this->updated_at?->toDateString(),
            'is_revised'      => $this->isRevised(),
            'read_time'       => ContentService::getReadTime($this->body),
            'comments_count'  => (int) ($this->comments_count ?? 0),
            'category'        => [
                'id'             => $this->category->id,
                'name'           => $this->category->name,
                'icon'           => $this->category->icon,
                'link_with_name' => $this->category->link_with_name,
            ],
            'user' => [
                'id'           => $this->user->id,
                'name'         => $this->user->name,
                'gravatar_url' => $this->user->gravatar_url,
                'introduction' => $this->user->introduction,
            ],
            'tags' => $this->tags
                ->map(fn (Tag $tag): array => [
                    'id'   => $tag->id,
                    'name' => $tag->name,
                ])
                ->values()
                ->all(),
        ];
    }
}
