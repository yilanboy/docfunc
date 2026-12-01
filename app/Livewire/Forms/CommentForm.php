<?php

declare(strict_types=1);

namespace App\Livewire\Forms;

use App\Models\Comment;
use Livewire\Attributes\Validate;
use Livewire\Form;

class CommentForm extends Form
{
    // set by the server in save(), never taken from the browser
    public ?int $user_id = null;

    #[Validate(rule: ['nullable', 'numeric'], onUpdate: false)]
    public ?int $parent_id = null;

    #[Validate(
        rule: ['required', 'min:5', 'max:2000'],
        message: [
            'required' => '請填寫留言內容',
            'min' => '留言內容至少 5 個字元',
            'max' => '留言內容最多 2000 個字元',
        ],
        onUpdate: false,
    )]
    public string $body = '';

    /**
     * @return array{user_id: ?int, parent_id: ?int, body: string}
     */
    public function toCreateData(): array
    {
        return [
            'user_id'   => $this->user_id,
            'parent_id' => $this->parent_id,
            'body'      => $this->body,
        ];
    }

    public function update(Comment $comment): void
    {
        $this->validate();

        // only the body is editable; the caller authorizes the update first
        $comment->update(['body' => $this->body]);
    }
}
