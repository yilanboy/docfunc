<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Models\Comment;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class NewComment extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(protected Comment $comment) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        // 開啟通知的頻道
        return $this->comment->post !== null ? ['database'] : [];
    }

    /**
     * @return array<string, mixed>
     */
    public function toDatabase(object $notifiable): array
    {
        $post = $this->comment->post;
        $link = route('comments.show', ['id' => $this->comment->id]);

        // 存入資料庫裡的數據
        return [
            'comment_id' => $this->comment->id,
            'post_link' => $link,
            'post_id' => $post->id ?? $this->comment->post_id,
            'post_title' => $post->title ?? '',
        ];
    }
}
