<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Comment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Comment
 */
class UserCommentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'               => $this->id,
            'rendered_body'    => $this->rendered_body ?? '',
            'created_at_date'  => $this->created_at?->toDateString(),
            'created_at_title' => $this->created_at?->format('Y/m/d H:i'),
            'created_at_human' => $this->created_at?->diffForHumans(),
            'post_title'       => $this->post->title ?? '',
            'comment_url'      => route('comments.show', ['id' => $this->id]),
        ];
    }
}
