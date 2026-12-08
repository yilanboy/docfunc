<?php

declare(strict_types=1);

use App\Actions\CreateCommentAction;
use App\Livewire\Forms\CommentForm;
use App\Models\Comment;
use App\Models\Post;
use App\Models\User;
use App\Rules\Captcha;
use App\Traits\MarkdownConverter;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;

new class extends Component
{
    use MarkdownConverter;

    private const int RATE_LIMIT_MAX_ATTEMPTS = 5;

    private const int RATE_LIMIT_DECAY_SECONDS = 60;

    public CommentForm $form;

    #[Locked]
    public int $postId;

    public string $captchaToken = '';

    public bool $isPreviewEnabled = false;

    public function save(CreateCommentAction $createComment, #[CurrentUser] ?User $user): void
    {
        $this->ensureIsNotRateLimited($user);

        // form.user_id is writable from the browser, never trust it
        $this->form->user_id = $user?->id;

        // Validate comment fields before consuming the single-use Turnstile token.
        $this->form->validate();

        $this->validate(
            rules: [
                'captchaToken' => ['required', new Captcha],
            ],
            messages: [
                'captchaToken.required' => '未完成驗證',
            ],
        );

        // If the post has already been deleted.
        $post = Post::find(id: $this->postId, columns: ['id', 'user_id']);

        if (! $post) {
            $this->dispatch(event: 'toast', status: 'danger', message: '無法回覆！文章已被刪除！');

            $this->redirect(url: route('posts.index'), navigate: true);

            return;
        }

        // Reject missing, cross-post, or nested child comments (only root comments accept replies).
        if ($this->form->parent_id !== null) {
            $parentExists = Comment::query()
                ->where('id', $this->form->parent_id)
                ->where('post_id', $post->id)
                ->whereNull('parent_id')
                ->exists();

            if (! $parentExists) {
                $this->dispatch(event: 'toast', status: 'danger', message: '無法回覆！留言已被刪除！');

                return;
            }
        }

        $comment = $createComment->handle($post, $this->form->toCreateData());

        RateLimiter::hit($this->throttleKey($user), self::RATE_LIMIT_DECAY_SECONDS);

        $this->form->reset('body', 'parent_id');

        $listName = $comment->parent_id === null ? 'root-list' : 'comment-'.$comment->parent_id.'-children-list';

        $this->dispatch(
            event: 'create-comment-in-'.$listName,
            comment: [
                'id'                => $comment->id,
                'user_id'           => $comment->user_id,
                'body'              => $comment->body,
                'created_at'        => $comment->created_at->toISOString(),
                'updated_at'        => $comment->updated_at->toISOString(),
                'user_name'         => $user?->name,
                'user_gravatar_url' => $user !== null ? get_gravatar($user->email) : null,
                'children_count'    => 0,
            ],
        );

        $this->reset('captchaToken', 'isPreviewEnabled');

        $this->dispatch(event: 'toast', status: 'success', message: '成功新增留言！');
    }

    private function ensureIsNotRateLimited(?User $user): void
    {
        $key = $this->throttleKey($user);

        if (! RateLimiter::tooManyAttempts($key, self::RATE_LIMIT_MAX_ATTEMPTS)) {
            return;
        }

        $seconds = RateLimiter::availableIn($key);

        throw ValidationException::withMessages([
            'form.body' => "留言過於頻繁，請於 {$seconds} 秒後再試。",
        ]);
    }

    private function throttleKey(?User $user): string
    {
        return $user !== null
            ? 'create-comment:user:'.$user->id
            : 'create-comment:ip:'.request()->ip();
    }
};
?>

@assets
    @vite('resources/ts/markdown-helper.ts')
@endassets

<script>
    Alpine.data('commentsCreateModalPart', () => ({
        widgetId: null,
        modal: {
            isOpen: false,
            isSubmitEnabled: false,
            replyTo: '',
        },
        openModal(event) {
            this.$wire.$set('form.parent_id', event.detail.parentId, false);
            this.$wire.$set('isPreviewEnabled', false, false);

            this.modal.replyTo = event.detail.replyTo;
            this.modal.isOpen = true;

            this.$nextTick(() => this.$refs.createCommentTextarea?.focus());
        },
        tabToFourSpaces(event) {
            window.tabToFourSpaces?.(event);
        },
        replyToLabel() {
            return `回覆 ${this.modal.replyTo} 的留言`;
        },
        resetCaptcha() {
            this.modal.isSubmitEnabled = false;
            this.$wire.captchaToken = '';

            if (this.widgetId !== null && typeof turnstile !== 'undefined') {
                turnstile.reset(this.widgetId);
            }
        },
        submit() {
            this.$wire.save().then(() => {
                if (this.$wire.$errors.isEmpty()) {
                    this.modal.isOpen = false;
                    this.resetCaptcha();
                } else if (this.$wire.$errors.has('captchaToken')) {
                    this.resetCaptcha();
                }
            });
        },
        init() {
            turnstile.ready(() => {
                this.widgetId = turnstile.render(this.$refs.turnstileBlock, {
                    sitekey: this.$refs.turnstileBlock.dataset.siteKey,
                    callback: (token) => {
                        this.$wire.captchaToken = token;
                        this.modal.isSubmitEnabled = true;
                    },
                    'expired-callback': () => {
                        this.resetCaptcha();
                    },
                    'error-callback': () => {
                        this.modal.isSubmitEnabled = false;
                        this.$wire.captchaToken = '';
                    },
                });
            });
        },
        destroy() {
            if (this.widgetId !== null && typeof turnstile !== 'undefined') {
                turnstile.remove(this.widgetId);
                this.widgetId = null;
            }
        },
    }));
</script>

<div
    class="fixed inset-0 z-30 flex min-h-screen items-end justify-center"
    x-data="commentsCreateModalPart"
    x-cloak
    x-show="modal.isOpen"
    x-on:open-create-comment-modal.window="openModal"
    x-on:keydown.escape.window="modal.isOpen = false"
>
    {{-- gray background --}}
    <div class="fixed inset-0 bg-zinc-500/75 transition-opacity" x-show="modal.isOpen" x-transition.opacity></div>

    {{--  modal  --}}
    <div
        class="relative mx-2 w-full transform overflow-auto rounded-t-2xl border-x border-t border-zinc-200/80 bg-zinc-50/95 p-5 transition-all md:max-w-2xl dark:border-zinc-700/70 dark:bg-zinc-800/95"
        x-show="modal.isOpen"
        x-transition.origin.bottom.duration.300ms
    >
        {{-- close modal button --}}
        <div class="absolute top-5 right-5">
            <button
                class="cursor-pointer text-zinc-400 hover:text-zinc-500 dark:hover:text-zinc-300"
                type="button"
                x-on:click="modal.isOpen = false"
            >
                <x-icons.x class="size-8" />
            </button>
        </div>

        <div class="flex flex-col gap-5">
            <div class="flex items-center justify-center space-x-2 text-2xl text-zinc-900 dark:text-zinc-50">
                <x-icons.chat-dots class="w-8" />
                <span>新增留言</span>
            </div>

            <div
                class="w-full rounded-lg bg-zinc-200/60 px-4 py-2 dark:bg-zinc-700/60 dark:text-zinc-50"
                x-cloak
                x-show="modal.replyTo !== ''"
                x-text="replyToLabel"
            ></div>

            <form class="space-y-6" x-on:submit.prevent="submit">
                <x-auth-validation-errors :errors="$errors" />

                <div class="relative space-y-2" wire:show="isPreviewEnabled">
                    <div class="space-x-4">
                        <span class="font-semibold dark:text-zinc-50"> {{ auth()->user()?->name ?? '訪客' }} </span>
                        <span class="text-zinc-400">{{ now()->format('Y 年 m 月 d 日') }}</span>
                    </div>

                    <div class="rich-text h-80 overflow-auto">{!! $this->convertToHtml($this->form->body) !!}</div>

                    <x-icons.animate-spin
                        class="absolute top-1/2 left-1/2 w-10 -translate-x-1/2 -translate-y-1/2 dark:text-zinc-50"
                        wire:loading.delay
                        wire:target="isPreviewEnabled"
                    />
                </div>

                <div wire:show="!isPreviewEnabled">
                    <x-floating-label-textarea
                        class="font-jetbrains-mono"
                        id="create-comment-body"
                        x-ref="createCommentTextarea"
                        {{-- change tab into 4 spaces --}}
                        x-on:keydown.tab.prevent="tabToFourSpaces"
                        wire:model="form.body"
                        rows="12"
                        placeholder="寫下你的留言吧！**支援 Markdown**"
                        required
                    />
                </div>

                <div
                    class="hidden"
                    data-site-key="{{ config('services.captcha.site_key') }}"
                    wire:ignore
                    x-ref="turnstileBlock"
                ></div>

                <div class="flex items-center justify-between space-x-3">
                    <x-toggle-switch
                        id="create-comment-modal-preview"
                        wire:model.live="isPreviewEnabled"
                        x-bind:disabled="$wire.form.body === ''"
                    >
                        預覽
                    </x-toggle-switch>

                    <x-button id="create-comment-submit-button" x-bind:disabled="! modal.isSubmitEnabled">
                        <x-icons.reply-fill class="mr-2 w-5" x-cloak x-show="modal.isSubmitEnabled" />
                        <x-icons.animate-spin
                            class="mr-2 h-5 w-5 text-zinc-50"
                            x-cloak
                            x-show="! modal.isSubmitEnabled"
                        />
                        <span x-text="modal.isSubmitEnabled ? '回覆' : '驗證中'"></span>
                    </x-button>
                </div>
            </form>
        </div>
    </div>
</div>
