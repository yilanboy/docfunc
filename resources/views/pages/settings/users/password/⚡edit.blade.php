<?php

declare(strict_types=1);

use App\Models\User;
use App\Rules\MatchOldPassword;
use Illuminate\Validation\Rules\Password;
use Livewire\Component;

new class extends Component
{
    public User $user;

    public string $current_password = '';

    public string $new_password = '';

    public string $new_password_confirmation = '';

    public function mount(int $id): void
    {
        $this->user = User::findOrFail($id);

        $this->authorize('update', $this->user);
    }

    protected function rules(): array
    {
        $passwordRule = Password::min(8)->letters()->mixedCase()->numbers();

        return [
            'current_password' => ['required', new MatchOldPassword],
            'new_password'     => ['required', 'confirmed', $passwordRule],
        ];
    }

    protected function messages(): array
    {
        return [
            'current_password.required' => '請輸入現在的密碼',
            'new_password.required'     => '請輸入新密碼',
            'new_password.confirmed'    => '新密碼與確認新密碼不符合',
        ];
    }

    public function update(User $user): void
    {
        $this->authorize('update', $user);

        $this->validate();

        $user->update(['password' => $this->new_password]);

        $this->dispatch('toast', status: 'success', message: '密碼更新成功！');

        $this->reset(['current_password', 'new_password', 'new_password_confirmation']);
    }
};
?>

@php
    $cardClass = 'rounded-2xl border border-zinc-200/80 bg-zinc-50/95 p-6 dark:border-zinc-700/70 dark:bg-zinc-800/95';
    $inputClass = 'w-full rounded-xl border border-zinc-300 bg-white px-4 py-2.5 text-base text-zinc-900 placeholder:text-zinc-400 transition-colors focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 focus:outline-hidden dark:border-zinc-600 dark:bg-zinc-900/60 dark:text-zinc-50 dark:placeholder:text-zinc-500 dark:focus:border-lividus-400 dark:focus:ring-lividus-400/20';
@endphp

<x-layouts.main>
    <div class="container mx-auto grow">
        <div class="flex flex-col items-center justify-start px-4 pb-12">
            <div class="w-full max-w-3xl">
                <x-users.member-center-side-menu active-route="settings.users.password.edit" />

                <section class="{{ $cardClass }}">
                    <div>
                        <h1 class="text-xl font-semibold text-zinc-900 dark:text-zinc-50">修改密碼</h1>
                        <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">
                            新密碼須至少 8 個字元，並包含大小寫英文字母與數字
                        </p>
                    </div>

                    <form class="mt-6 space-y-5" wire:submit="update({{ $user->id }})">
                        <div class="space-y-2">
                            <label
                                class="block text-sm font-medium text-zinc-700 dark:text-zinc-300"
                                for="current_password"
                            >
                                目前密碼
                            </label>
                            <input
                                id="current_password"
                                class="{{ $inputClass }}"
                                type="password"
                                autocomplete="current-password"
                                placeholder="輸入目前的密碼"
                                wire:model="current_password"
                                required
                            />
                            @error('current_password')
                                <p class="text-sm font-medium text-red-600 dark:text-red-400">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="space-y-2">
                            <label
                                class="block text-sm font-medium text-zinc-700 dark:text-zinc-300"
                                for="new_password"
                            >
                                新密碼
                            </label>
                            <input
                                id="new_password"
                                class="{{ $inputClass }}"
                                type="password"
                                autocomplete="new-password"
                                placeholder="輸入新密碼"
                                wire:model="new_password"
                                required
                            />
                            @error('new_password')
                                <p class="text-sm font-medium text-red-600 dark:text-red-400">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="space-y-2">
                            <label
                                class="block text-sm font-medium text-zinc-700 dark:text-zinc-300"
                                for="new_password_confirmation"
                            >
                                確認新密碼
                            </label>
                            <input
                                id="new_password_confirmation"
                                class="{{ $inputClass }}"
                                type="password"
                                autocomplete="new-password"
                                placeholder="再次輸入新密碼"
                                wire:model="new_password_confirmation"
                                required
                            />
                        </div>

                        <div class="flex items-center justify-end">
                            <x-button class="gap-2 rounded-xl px-5 py-2.5 text-base font-medium tracking-normal normal-case">
                                <x-icons.save class="size-4" />
                                <span>更新密碼</span>
                            </x-button>
                        </div>
                    </form>
                </section>
            </div>
        </div>
    </div>
</x-layouts.main>
