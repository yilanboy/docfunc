<?php

declare(strict_types=1);

use App\Actions\UpdatePostAction;
use App\Livewire\Forms\PostForm;
use App\Models\Category;
use App\Models\Post;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Component;
use Livewire\WithFileUploads;

new class extends Component
{
    use WithFileUploads;

    public PostForm $form;

    public Collection $categories;

    public Post $post;

    public function mount(int $id): void
    {
        $this->post = Post::findOrFail($id);

        $this->authorize('update', $this->post);

        $this->categories = Category::all(['id', 'name']);

        $this->form->user_id = auth()->id();

        $this->form->setPost($this->post);
    }

    public function save(Post $post, UpdatePostAction $updatePost): void
    {
        $this->authorize('update', $post);

        $this->form->validatePost();

        $post = $updatePost->handle($post, $this->form->toUpdateData());

        $this->dispatch('toast', status: 'success', message: '成功更新文章！');

        $this->redirect($post->link_with_slug, navigate: true);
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

                    {{-- editor --}}
                    <x-card class="w-full">
                        {{-- validation error message --}}
                        <x-auth-validation-errors class="mb-4" :errors="$errors" />

                        <form id="edit-post" wire:submit="save({{ $post->id }})">
                            <div class="grid grid-cols-2 gap-5">
                                {{-- post cover image --}}
                                <livewire:posts.upload-cover-image wire:model.live="form.cover_image_url" />

                                {{-- post classfication --}}
                                <div class="col-span-2 md:col-span-1">
                                    <x-select
                                        id="category_id"
                                        name="category_id"
                                        wire:model="form.category_id"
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
                                <div class="col-span-2 flex items-center md:col-span-1">
                                    <x-checkbox id="is-private" name="is-private" wire:model="form.is_private">
                                        文章不公開
                                    </x-checkbox>
                                </div>

                                {{-- post title --}}
                                <div class="col-span-2">
                                    <x-input
                                        id="title"
                                        name="title"
                                        type="text"
                                        wire:model="form.title"
                                        placeholder="文章標題"
                                        required
                                        autofocus
                                    />
                                </div>

                                {{-- post tags --}}
                                <div class="col-span-2">
                                    <livewire:posts.tagify wire:model.live="form.tags" />
                                </div>

                                {{-- post body --}}
                                <div class="col-span-2 max-w-none">
                                    <livewire:posts.ckeditor wire:model.live="form.body" />
                                </div>
                            </div>

                            {{-- show in mobile device --}}
                            <div class="mt-4 flex items-center justify-between xl:hidden">
                                {{-- show characters count --}}
                                <div class="dark:text-zinc-50" wire:ignore>
                                    <span class="character-counter"></span>
                                </div>

                                {{-- save button --}}
                                <x-button wire:loading.attr="disabled">
                                    <x-icons.save class="w-6" wire:loading.remove />

                                    <span class="h-5 w-5" wire:loading>
                                        <x-icons.animate-spin />
                                    </span>

                                    <span class="ml-2">儲存</span>
                                </x-button>
                            </div>
                        </form>
                    </x-card>
                </div>
            </div>

            <x-posts.editor-desktop-side-menu :form-id="'edit-post'" />
        </div>
    </div>
</x-layouts.main>
