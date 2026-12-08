<?php

declare(strict_types=1);

use App\Models\User;
use Livewire\Component;

new class extends Component
{
    public string $name;

    public ?string $introduction;

    public User $user;

    public function mount(int $id): void
    {
        $this->user = User::findOrFail($id);

        // 會員只能進入自己的頁面，規則寫在 UserPolicy
        $this->authorize('update', $this->user);

        $this->name = $this->user->name;
        $this->introduction = $this->user->introduction;
    }

    protected function rules(): array
    {
        return [
            'name'         => [
                'required', 'string', 'regex:/^[A-Za-z0-9\-\_]+$/u', 'between:3,25',
                'unique:users,name,'.$this->user->id,
            ],
            'introduction' => ['max:120'],
        ];
    }

    protected function messages(): array
    {
        return [
            'name.required'    => '請填寫會員名稱',
            'name.string'      => '會員名稱必須為字串',
            'name.regex'       => '會員名稱只支持英文、數字、橫槓和底線',
            'name.between'     => '會員名稱必須介於 3 - 25 個字元之間。',
            'name.unique'      => '會員名稱已被使用，請重新填寫',
            'introduction.max' => '個人簡介至多 120 個字元',
        ];
    }

    public function update(User $user): void
    {
        $this->authorize('update', $user);

        $this->validate();

        // 更新會員資料
        $user->update([
            'name'         => $this->name,
            'introduction' => $this->introduction,
        ]);

        $this->dispatch('toast', status: 'success', message: '個人資料更新成功');
    }
};
?>

@php
    $emailLength = strlen($user->email);
    $startToMask = (int) round($emailLength / 4);
    $maskLength = (int) ceil($emailLength / 2);
    $maskedEmail = str()->mask($user->email, '*', $startToMask, $maskLength);
    $cardClass = 'rounded-2xl border border-zinc-200/80 bg-zinc-50/95 p-6 dark:border-zinc-700/70 dark:bg-zinc-800/95';
    $inputClass = 'w-full rounded-xl border border-zinc-300 bg-white px-4 py-2.5 text-base text-zinc-900 placeholder:text-zinc-400 transition-colors focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 focus:outline-hidden dark:border-zinc-600 dark:bg-zinc-900/60 dark:text-zinc-50 dark:placeholder:text-zinc-500 dark:focus:border-lividus-400 dark:focus:ring-lividus-400/20';
@endphp

<x-layouts.main>
    <div class="container mx-auto grow">
        <div class="flex flex-col items-center justify-start px-4 pb-12">
            <div class="w-full max-w-3xl">
                <x-users.member-center-side-menu active-route="settings.users.edit" />

                <div class="space-y-4">
                    {{-- Avatar & Account Identity --}}
                    <section class="{{ $cardClass }}">
                        <div class="flex flex-col items-start gap-4 sm:flex-row sm:items-center">
                            <img
                                class="dark:ring-lividus-400/30 size-20 shrink-0 rounded-full object-cover ring-2 ring-emerald-500/20"
                                src="{{ $user->gravatar_url }}"
                                alt="{{ $name }}"
                            />

                            <div class="min-w-0 space-y-1">
                                <p class="truncate text-xl font-semibold text-zinc-900 dark:text-zinc-50">
                                    {{ $name }}
                                </p>
                                <p class="font-jetbrains-mono truncate text-sm text-zinc-600 dark:text-zinc-400">
                                    {{ $maskedEmail }}
                                </p>
                                <a
                                    class="dark:text-lividus-400 inline-flex items-center gap-1 text-sm font-medium text-emerald-600 hover:underline"
                                    href="https://zh-tw.gravatar.com/"
                                    target="_blank"
                                    rel="nofollow noopener noreferrer"
                                >
                                    <span>透過 Gravatar 更換頭像</span>
                                </a>
                            </div>
                        </div>
                    </section>

                    {{-- Profile Form --}}
                    <section class="{{ $cardClass }}">
                        <div>
                            <h1 class="text-xl font-semibold text-zinc-900 dark:text-zinc-50">編輯個人資料</h1>
                            <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">更新你的顯示名稱與個人簡介</p>
                        </div>

                        <form class="mt-6 space-y-5" wire:submit="update({{ $user->id }})">
                            <div class="space-y-2">
                                <label class="block text-sm font-medium text-zinc-700 dark:text-zinc-300" for="name">
                                    會員名稱
                                </label>
                                <input
                                    id="name"
                                    class="{{ $inputClass }}"
                                    type="text"
                                    wire:model.blur="name"
                                    placeholder="輸入會員名稱"
                                    required
                                    autofocus
                                />
                                <p class="text-sm text-zinc-500 dark:text-zinc-400">
                                    只能使用英文、數字、底線 (_) 或橫槓 (-)，長度 3 至 25 字元
                                </p>
                                @error('name')
                                    <p class="text-sm font-medium text-red-600 dark:text-red-400">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="space-y-2" x-data="{ count: @js(mb_strlen((string) ($introduction ?? ''))) }">
                                <div class="flex items-center justify-between gap-2">
                                    <label
                                        class="block text-sm font-medium text-zinc-700 dark:text-zinc-300"
                                        for="introduction"
                                    >
                                        個人簡介
                                    </label>
                                    <span class="font-jetbrains-mono text-sm text-zinc-500 tabular-nums dark:text-zinc-400">
                                        <span x-text="count"></span> / 120
                                    </span>
                                </div>

                                <textarea
                                    id="introduction"
                                    name="introduction"
                                    class="{{ $inputClass }}"
                                    wire:model.blur="introduction"
                                    x-on:input="count = $el.value.length"
                                    placeholder="介紹一下你自己吧！（最多 120 個字）"
                                    rows="4"
                                    maxlength="120"
                                ></textarea>

                                @error('introduction')
                                    <p class="text-sm font-medium text-red-600 dark:text-red-400">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="flex items-center justify-end">
                                <x-button class="gap-2 rounded-xl px-5 py-2.5 text-base font-medium tracking-normal normal-case">
                                    <x-icons.save class="size-4" />
                                    <span>儲存變更</span>
                                </x-button>
                            </div>
                        </form>
                    </section>
                </div>
            </div>
        </div>
    </div>
</x-layouts.main>
