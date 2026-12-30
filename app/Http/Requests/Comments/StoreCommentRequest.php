<?php

declare(strict_types=1);

namespace App\Http\Requests\Comments;

use App\Models\Post;
use App\Rules\Captcha;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator as ValidatorFacade;
use Illuminate\Validation\Validator;

class StoreCommentRequest extends FormRequest
{
    public const int RATE_LIMIT_MAX_ATTEMPTS = 5;

    public const int RATE_LIMIT_DECAY_SECONDS = 60;

    private ?Post $resolvedPost = null;

    private bool $postResolved = false;

    public function resolvedPost(): ?Post
    {
        if (! $this->postResolved) {
            $this->postResolved = true;
            $postId = $this->route('post');

            if (is_numeric($postId)) {
                $this->resolvedPost = Post::query()->find((int) $postId, ['id', 'user_id', 'is_private']);
            }
        }

        return $this->resolvedPost;
    }

    public function authorize(): bool
    {
        $post = $this->resolvedPost();

        if ($post === null) {
            return true;
        }

        return Gate::allows('view', $post);
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'parent_id' => ['nullable', 'integer'],
            'body'      => ['required', 'string', 'min:5', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'body.required' => '請填寫留言內容',
            'body.min'      => '留言內容至少 5 個字元',
            'body.max'      => '留言內容最多 2000 個字元',
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($this->resolvedPost() === null) {
                    return;
                }

                $key = $this->throttleKey();

                if (RateLimiter::tooManyAttempts($key, self::RATE_LIMIT_MAX_ATTEMPTS)) {
                    $seconds = RateLimiter::availableIn($key);
                    $validator->errors()->add('body', "留言過於頻繁，請於 {$seconds} 秒後再試。");

                    return;
                }

                // Do not consume the single-use Turnstile token when body validation failed.
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $token = $this->input('captchaToken');

                if (! is_string($token) || trim($token) === '') {
                    $validator->errors()->add('captchaToken', '未完成驗證');

                    return;
                }

                $captchaValidator = ValidatorFacade::make(
                    ['captchaToken' => $token],
                    ['captchaToken' => [new Captcha]],
                );

                if ($captchaValidator->fails()) {
                    $validator->errors()->add('captchaToken', $captchaValidator->errors()->first('captchaToken'));
                }
            },
        ];
    }

    public function throttleKey(): string
    {
        return $this->user() !== null
            ? 'create-comment:user:'.$this->user()->id
            : 'create-comment:ip:'.$this->ip();
    }
}
