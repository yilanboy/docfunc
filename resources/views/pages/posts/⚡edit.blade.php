<?php

declare(strict_types=1);

use App\Actions\UpdatePostAction;
use App\Livewire\Forms\PostForm;
use App\Models\Category;
use App\Models\Post;
use App\Services\ContentService;
use App\Services\FormatTransferService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Livewire\WithFileUploads;

new class extends Component
{
    use WithFileUploads;

    public PostForm $form;

    public string $autoSaveKey;

    public Collection $categories;

    public Post $post;

    public bool $hasAutoSave = false;

    public ?string $loadedUpdatedAt = null;

    public string $editorToken = '';

    public ?string $baseDraftToken = null;

    public int $baseDraftRevision = 0;

    public ?string $conflictReason = null;

    public function mount(int $id): void
    {
        $this->post = Post::findOrFail($id);

        $this->authorize('update', $this->post);

        $this->autoSaveKey = 'auto_save_user_'.auth()->id().'_edit_post_'.$this->post->id;

        $this->categories = Category::all(['id', 'name']);

        $this->form->user_id = auth()->id();

        $this->form->setPost($this->post);

        $this->hasAutoSave = $this->form->setDataFromAutoSave($this->autoSaveKey);

        $this->loadedUpdatedAt = $this->post->updated_at?->toIso8601String();

        $this->editorToken = Str::uuid()->toString();

        $meta = Cache::get($this->autoSaveKey.'_meta');

        if (is_array($meta)) {
            $this->baseDraftToken = is_string($meta['token'] ?? null) ? $meta['token'] : null;
            $this->baseDraftRevision = is_int($meta['revision'] ?? null) ? $meta['revision'] : 0;
        }
    }

    // when form data updates, auto save it to redis if no conflict
    public function updated(string $property): void
    {
        if (! str_starts_with($property, 'form.')) {
            return;
        }

        $conflict = $this->detectConflict();

        if ($conflict !== null) {
            $this->conflictReason = $conflict;

            return;
        }

        $this->conflictReason = null;

        $this->writeAutoSaveWithMeta();
    }

    public function restoreFromDatabase(): void
    {
        $this->form->clearAutoSave($this->autoSaveKey);

        $this->redirect(route('posts.edit', ['id' => $this->post->id]), navigate: true);
    }

    public function reloadLatest(): void
    {
        if ($this->conflictReason === 'post_updated') {
            $this->form->clearAutoSave($this->autoSaveKey);
        }

        $this->redirect(route('posts.edit', ['id' => $this->post->id]), navigate: true);
    }

    public function keepLocalChanges(): void
    {
        $this->loadedUpdatedAt = $this->latestPostUpdatedAt();
        $this->conflictReason = null;

        $this->writeAutoSaveWithMeta();
    }

    public function save(Post $post, UpdatePostAction $updatePost): void
    {
        $this->authorize('update', $post);

        $conflict = $this->detectConflict();

        if ($conflict !== null) {
            $this->conflictReason = $conflict;

            $message = $conflict === 'post_updated'
                ? '此文章已在其他分頁或裝置更新，請先確認是否要載入新版或覆蓋。'
                : '偵測到其他分頁有較新的草稿變更，請先確認要載入最新草稿或以本頁內容覆蓋。';

            $this->dispatch('toast', status: 'danger', message: $message);

            return;
        }

        $this->form->validatePost();

        $post = $updatePost->handle($post, $this->form->toUpdateData());

        $this->form->clearAutoSave($this->autoSaveKey);

        $this->dispatch('toast', status: 'success', message: '成功更新文章！');

        $this->redirect($post->link_with_slug, navigate: true);
    }

    /**
     * @return array{cover_image_url: bool, category_id: bool, is_private: bool, title: bool, tags: bool, body: bool}
     */
    #[Computed]
    public function dirtyFields(): array
    {
        $formatTransfer = app(FormatTransferService::class);
        $currentTagIds = array_map('intval', $formatTransfer->tagsJsonToTagIdsArray($this->form->tags));
        $originalTagIds = array_map('intval', $formatTransfer->tagsJsonToTagIdsArray($this->post->tags_json));
        sort($currentTagIds);
        sort($originalTagIds);

        $bodyDirty = $this->form->body !== $this->post->body
            && ContentService::getPurifiedBody($this->form->body) !== ContentService::getPurifiedBody($this->post->body);

        return [
            'cover_image_url' => $this->form->cover_image_url !== $this->post->cover_image_url,
            'category_id'     => $this->form->category_id !== $this->post->category_id,
            'is_private'      => $this->form->is_private !== $this->post->is_private,
            'title'           => $this->form->title !== $this->post->title,
            'tags'            => $currentTagIds !== $originalTagIds,
            'body'            => $bodyDirty,
        ];
    }

    #[Computed]
    public function hasChanges(): bool
    {
        return $this->hasAutoSave || in_array(true, $this->dirtyFields, true);
    }

    private function latestPostUpdatedAt(): ?string
    {
        return Post::query()
            ->select(['id', 'updated_at'])
            ->find($this->post->id)
            ?->updated_at
            ?->toIso8601String();
    }

    private function detectConflict(): ?string
    {
        if ($this->latestPostUpdatedAt() !== $this->loadedUpdatedAt) {
            return 'post_updated';
        }

        $meta = Cache::get($this->autoSaveKey.'_meta');
        $metaToken = is_array($meta) && is_string($meta['token'] ?? null) ? $meta['token'] : null;
        $metaRevision = is_array($meta) && is_int($meta['revision'] ?? null) ? $meta['revision'] : 0;

        $isOwnDraft = $metaToken !== null && $metaToken === $this->editorToken;
        $isUntouchedBase = $metaToken === $this->baseDraftToken && $metaRevision === $this->baseDraftRevision;

        if (! $isOwnDraft && ! $isUntouchedBase) {
            return 'draft_updated';
        }

        return null;
    }

    private function writeAutoSaveWithMeta(): void
    {
        $this->form->autoSave($this->autoSaveKey);

        $meta = Cache::get($this->autoSaveKey.'_meta');
        $currentRevision = is_array($meta) && is_int($meta['revision'] ?? null) ? $meta['revision'] : 0;
        $nextRevision = $currentRevision + 1;

        Cache::put(
            $this->autoSaveKey.'_meta',
            [
                'token'    => $this->editorToken,
                'revision' => $nextRevision,
            ],
            now()->addMonth()
        );

        $this->baseDraftToken = $this->editorToken;
        $this->baseDraftRevision = $nextRevision;
        $this->hasAutoSave = true;
    }
};
?>

{{-- edit post --}}
<x-layouts.main>
    <div
        class="container mx-auto grow"
        x-data="{
            ckeditorReady: false,
            tagifyReady: false,
            get isReady() {
                return this.ckeditorReady && this.tagifyReady;
            },
        }"
        x-on:ckeditor-ready="ckeditorReady = true"
        x-on:tagify-ready="tagifyReady = true"
    >
        {{-- loading spinner --}}
        <div class="flex items-center justify-center py-20" x-show="! isReady" x-cloak>
            <x-icons.animate-spin class="dark:text-lividus-500 size-8 text-emerald-500" />
        </div>

        <div class="flex items-stretch justify-center space-x-4" x-show="isReady" x-cloak>
            <div class="hidden xl:block xl:w-1/5"></div>

            <div class="w-full max-w-3xl p-2 xl:p-0">
                <div class="flex w-full flex-col items-center justify-center space-y-6">
                    {{-- title --}}
                    <div class="flex items-center fill-current text-2xl text-zinc-700 dark:text-zinc-50">
                        <x-icons.pencil-square class="w-6" />
                        <span class="ml-4">編輯文章</span>
                    </div>

                    {{-- conflict modal --}}
                    @if ($conflictReason !== null)
                        <div
                            class="fixed inset-0 z-50 flex items-center justify-center bg-zinc-900/60 p-4 backdrop-blur-xs"
                            role="dialog"
                            aria-modal="true"
                            aria-labelledby="edit-conflict-title"
                            x-data="{
                                init() {
                                    document.documentElement.classList.add('overflow-hidden');
                                },
                                destroy() {
                                    document.documentElement.classList.remove('overflow-hidden');
                                },
                            }"
                        >
                            <div class="w-full max-w-md rounded-xl border border-zinc-200 bg-white p-6 shadow-xl dark:border-zinc-700 dark:bg-zinc-800">
                                <div class="flex items-center gap-2 text-lg font-semibold text-rose-600 dark:text-rose-400">
                                    <x-icons.exclamation-triangle class="size-6 shrink-0" />
                                    <h2 id="edit-conflict-title">偵測到編輯衝突</h2>
                                </div>

                                <p class="mt-3 text-sm leading-relaxed text-zinc-700 dark:text-zinc-200">
                                    {{
                                        $conflictReason === 'post_updated'
                                            ? '此文章已在其他分頁或裝置儲存更新，已暫停此頁自動儲存以避免覆蓋。'
                                            : '偵測到其他分頁有較新的編輯草稿，已暫停此頁自動儲存以避免互蓋。'
                                    }}
                                </p>

                                <div class="mt-6 flex items-center justify-end gap-3">
                                    <button
                                        class="cursor-pointer rounded-lg border border-zinc-300 bg-white px-4 py-2 text-sm font-medium text-zinc-700 transition hover:bg-zinc-50 disabled:opacity-50 dark:border-zinc-600 dark:bg-zinc-700 dark:text-zinc-200 dark:hover:bg-zinc-600"
                                        type="button"
                                        wire:click="reloadLatest"
                                        wire:loading.attr="disabled"
                                    >
                                        載入最新內容
                                    </button>

                                    <button
                                        class="cursor-pointer rounded-lg bg-rose-600 px-4 py-2 text-sm font-medium text-white transition hover:bg-rose-700 disabled:opacity-50 dark:bg-rose-700 dark:hover:bg-rose-600"
                                        type="button"
                                        wire:click="keepLocalChanges"
                                        wire:loading.attr="disabled"
                                    >
                                        以此頁內容覆蓋
                                    </button>
                                </div>
                            </div>
                        </div>
                    @endif

                    {{-- editor --}}
                    <x-card class="w-full">
                        {{-- validation error message --}}
                        <x-auth-validation-errors class="mb-4" :errors="$errors" />

                        <form id="edit-post" wire:submit="save({{ $post->id }})">
                            <div class="grid grid-cols-2 gap-5">
                                {{-- post cover image --}}
                                <div class="col-span-2">
                                    @if ($this->dirtyFields['cover_image_url'])
                                        <div class="mb-1.5 flex items-center gap-1.5 text-xs font-medium text-amber-600 dark:text-amber-400">
                                            <span class="size-2 rounded-full bg-amber-500"></span>
                                            <span>封面圖已修改</span>
                                        </div>
                                    @endif

                                    <livewire:posts.upload-cover-image wire:model.live="form.cover_image_url" />
                                </div>

                                {{-- post classfication --}}
                                <div class="col-span-2 md:col-span-1">
                                    @if ($this->dirtyFields['category_id'])
                                        <div class="mb-1.5 flex items-center gap-1.5 text-xs font-medium text-amber-600 dark:text-amber-400">
                                            <span class="size-2 rounded-full bg-amber-500"></span>
                                            <span>分類已修改</span>
                                        </div>
                                    @endif

                                    <x-select
                                        id="category_id"
                                        name="category_id"
                                        wire:model.change="form.category_id"
                                        required
                                    >
                                        @slot('label')
                                            分類
                                        @endslot

                                        @foreach ($categories as $category)
                                            <option value="{{ $category->id }}">{{ $category->name }}</option>
                                        @endforeach
                                    </x-select>
                                </div>

                                {{-- post private setting --}}
                                <div class="col-span-2 flex items-center gap-3 md:col-span-1">
                                    <x-checkbox id="is-private" name="is-private" wire:model.change="form.is_private">
                                        文章不公開
                                    </x-checkbox>

                                    @if ($this->dirtyFields['is_private'])
                                        <span class="inline-flex items-center gap-1.5 text-xs font-medium text-amber-600 dark:text-amber-400">
                                            <span class="size-2 rounded-full bg-amber-500"></span>
                                            <span>已修改</span>
                                        </span>
                                    @endif
                                </div>

                                {{-- post title --}}
                                <div class="col-span-2">
                                    @if ($this->dirtyFields['title'])
                                        <div class="mb-1.5 flex items-center gap-1.5 text-xs font-medium text-amber-600 dark:text-amber-400">
                                            <span class="size-2 rounded-full bg-amber-500"></span>
                                            <span>標題已修改</span>
                                        </div>
                                    @endif

                                    <x-input
                                        id="title"
                                        name="title"
                                        type="text"
                                        wire:model.live.debounce.500ms="form.title"
                                        placeholder="文章標題"
                                        required
                                        autofocus
                                    />
                                </div>

                                {{-- post tags --}}
                                <div class="col-span-2">
                                    @if ($this->dirtyFields['tags'])
                                        <div class="mb-1.5 flex items-center gap-1.5 text-xs font-medium text-amber-600 dark:text-amber-400">
                                            <span class="size-2 rounded-full bg-amber-500"></span>
                                            <span>標籤已修改</span>
                                        </div>
                                    @endif

                                    <livewire:posts.tagify wire:model.live="form.tags" />
                                </div>

                                {{-- post body --}}
                                <div class="col-span-2 max-w-none">
                                    <livewire:posts.ckeditor wire:model.live="form.body" :original-content="$post->body" />
                                </div>
                            </div>

                            {{-- show in mobile device --}}
                            <div class="mt-4 flex items-center justify-between xl:hidden">
                                {{-- show characters count --}}
                                <div class="dark:text-zinc-50" wire:ignore>
                                    <span class="character-counter"></span>
                                </div>

                                <div class="flex items-center gap-2">
                                    @if ($this->hasChanges)
                                        <button
                                            class="inline-flex cursor-pointer items-center justify-center gap-1.5 rounded-xl border border-amber-300 bg-amber-50 px-4 py-2 text-amber-700 transition duration-150 ease-in-out hover:bg-amber-100 disabled:opacity-25 dark:border-amber-700 dark:bg-amber-900/30 dark:text-amber-300 dark:hover:bg-amber-900/50"
                                            type="button"
                                            wire:click="restoreFromDatabase"
                                            wire:confirm="確定要放棄目前的編輯並還原為已儲存版本嗎？"
                                            wire:loading.attr="disabled"
                                        >
                                            <x-icons.arrow-counterclockwise class="size-5" />
                                            <span>還原</span>
                                        </button>
                                    @endif

                                    {{-- save button --}}
                                    <x-button wire:loading.attr="disabled">
                                        <x-icons.save class="w-6" wire:loading.remove />

                                        <span class="h-5 w-5" wire:loading>
                                            <x-icons.animate-spin />
                                        </span>

                                        <span class="ml-2">儲存</span>
                                    </x-button>
                                </div>
                            </div>
                        </form>
                    </x-card>
                </div>
            </div>

            <x-posts.editor-desktop-side-menu :form-id="'edit-post'">
                @if ($this->hasChanges)
                    <button
                        class="mt-3 inline-flex h-14 w-14 cursor-pointer items-center justify-center rounded-xl border border-amber-300 bg-amber-50 text-amber-700 transition duration-150 ease-in-out hover:bg-amber-100 disabled:opacity-50 dark:border-amber-700 dark:bg-amber-900/30 dark:text-amber-300 dark:hover:bg-amber-900/50"
                        type="button"
                        title="還原為已儲存版本"
                        aria-label="還原為已儲存版本"
                        wire:click="restoreFromDatabase"
                        wire:confirm="確定要放棄目前的編輯並還原為已儲存版本嗎？"
                        wire:loading.attr="disabled"
                    >
                        <x-icons.arrow-counterclockwise class="size-6" />
                    </button>
                @endif
            </x-posts.editor-desktop-side-menu>
        </div>
    </div>
</x-layouts.main>
