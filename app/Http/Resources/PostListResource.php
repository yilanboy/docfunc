<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Post;
use App\Models\Tag;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Post
 */
class PostListResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'               => $this->id,
            'title'            => $this->title,
            'excerpt'          => $this->excerpt,
            'link_with_slug'   => $this->link_with_slug,
            'created_at_date'  => $this->created_at?->toDateString(),
            'created_at_human' => $this->created_at?->diffForHumans(),
            'comments_count'   => (int) ($this->comments_count ?? 0),
            'tags_count'       => (int) ($this->tags_count ?? 0),
            'category'         => [
                'id'   => $this->category->id,
                'name' => $this->category->name,
                'icon' => $this->category->icon,
            ],
            'user' => [
                'id'   => $this->user->id,
                'name' => $this->user->name,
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
