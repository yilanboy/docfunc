<?php

declare(strict_types=1);

use App\Actions\CreatePasskeyAction;
use App\Models\User;
use Illuminate\Support\Facades\Session;
use Livewire\Attributes\Locked;
use Livewire\Component;

new class extends Component
{
    public User $user;

    public string $name = '';

    public string $passkey = '';

    #[Locked]
    public string $optionEndpoint = '';

    public function mount(int $id): void
    {
        $this->user = User::findOrFail($id);
        $this->optionEndpoint = route('passkeys.register-options');

        $this->authorize('update', $this->user);
    }

    public function store(CreatePasskeyAction $createPasskey): void
    {
        $this->authorize('update', $this->user);

        $data = $this->validate([
            'name'    => ['required', 'string', 'min:3', 'max:255'],
            'passkey' => ['required', 'json'],
        ]);

        $options = Session::get('passkey-registration-options');

        if (! is_string($options) || $options === '') {
            $this->dispatch('toast', status: 'danger', message: '密碼金鑰無效');

            return;
        }

        $passkey = $createPasskey->handle(
            $this->user,
            $data['name'],
            $data['passkey'],
            $options,
            request()->getHost(),
        );

        if ($passkey === null) {
            $this->dispatch('toast', status: 'danger', message: '密碼金鑰無效');

            return;
        }

        $this->reset('name', 'passkey');

        $this->dispatch('toast', status: 'success', message: '成功建立密碼金鑰！');
        $this->dispatch('reset-passkey-name');
    }

    public function destroy(int $passkeyId): void
    {
        $passkey = $this->user->passkeys()->findOrFail($passkeyId);

        $this->authorize('delete', $passkey);

        $passkey->delete();

        $this->dispatch('toast', status: 'success', message: '成功刪除密碼金鑰！');
    }
};
?>

@assets
    @vite('resources/ts/webauthn.ts')
@endassets

<script>
    Alpine.data('settingsUsersPasskeysEditPage', () => ({
        passkey: {
            optionEndpoint: $wire.optionEndpoint,
        },
        name: '',
        browserSupportsWebAuthn,
        async register() {
            if (!this.browserSupportsWebAuthn()) {
                this.$wire.$dispatch('toast', {
                    status: 'danger',
                    message: '不支援 WebAuthn',
                });

                return;
            }

            if (this.name === '') {
                this.$wire.$dispatch('toast', {
                    status: 'danger',
                    message: '請輸入密碼金鑰名稱',
                });

                return;
            }

            const response = await fetch(this.passkey.optionEndpoint);
            const optionsJSON = await response.json();

            try {
                this.$wire.passkey = JSON.stringify(
                    await startRegistration({
                        optionsJSON,
                    }),
                );
            } catch (e) {
                this.$wire.$dispatch('toast', {
                    status: 'danger',
                    message: '註冊失敗，請重新註冊',
                });

                return;
            }

            this.$wire.name = this.name;
            this.$wire.store();
        },
        init() {
            this.$wire.$on('reset-passkey-name', () => {
                this.name = '';
            });
        },
    }));
</script>

@php
    $cardClass = 'rounded-2xl border border-zinc-200/80 bg-zinc-50/95 p-6 dark:border-zinc-700/70 dark:bg-zinc-800/95';
    $inputClass = 'w-full rounded-xl border border-zinc-300 bg-white px-4 py-2.5 text-base text-zinc-900 placeholder:text-zinc-400 transition-colors focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 focus:outline-hidden dark:border-zinc-600 dark:bg-zinc-900/60 dark:text-zinc-50 dark:placeholder:text-zinc-500 dark:focus:border-lividus-400 dark:focus:ring-lividus-400/20';
@endphp

<x-layouts.main x-data="settingsUsersPasskeysEditPage">
    <div class="container mx-auto grow">
        <div class="flex flex-col items-center justify-start px-4 pb-12">
            <div class="w-full max-w-3xl">
                <x-users.member-center-side-menu active-route="settings.users.passkeys.edit" />

                <div class="space-y-4">
                    {{-- Add Passkey Card --}}
                    <section class="{{ $cardClass }}">
                        <div>
                            <h1 class="text-xl font-semibold text-zinc-900 dark:text-zinc-50">密碼金鑰</h1>
                            <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">
                                使用裝置生物辨識或安全金鑰登入，免輸入密碼
                            </p>
                        </div>

                        <div class="mt-5 flex items-center gap-2.5 rounded-xl border border-emerald-200/80 bg-emerald-50/70 px-4 py-3 text-sm text-emerald-800 dark:border-lividus-600/60 dark:bg-lividus-900/30 dark:text-zinc-200">
                            <x-icons.info-circle class="size-4 shrink-0" />
                            <span>註冊密碼金鑰後，將無法使用密碼進行登入。</span>
                        </div>

                        <form class="mt-5 space-y-2" id="passkey" x-on:submit.prevent="register">
                            <label class="block text-sm font-medium text-zinc-700 dark:text-zinc-300" for="name">
                                密碼金鑰名稱
                            </label>

                            <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
                                <input
                                    id="name"
                                    class="{{ $inputClass }} flex-1"
                                    type="text"
                                    placeholder="例如：MacBook Pro Touch ID"
                                    x-model="name"
                                />

                                <x-button class="shrink-0 gap-2 rounded-xl px-5 py-2.5 text-base font-medium normal-case tracking-normal">
                                    <x-icons.fingerprint class="size-4" />
                                    <span>新增密碼金鑰</span>
                                </x-button>
                            </div>

                            @error('name')
                                <p class="text-sm font-medium text-red-600 dark:text-red-400">{{ $message }}</p>
                            @enderror
                            @error('passkey')
                                <p class="text-sm font-medium text-red-600 dark:text-red-400">{{ $message }}</p>
                            @enderror
                        </form>
                    </section>

                    {{-- Registered Passkeys List Card --}}
                    <section class="{{ $cardClass }}">
                        <h2 class="text-lg font-semibold text-zinc-900 dark:text-zinc-50">已註冊的金鑰</h2>

                        @if ($user->passkeys->isNotEmpty())
                            <ul class="mt-4 space-y-2.5" role="list">
                                @foreach ($user->passkeys as $passkey)
                                    <li
                                        class="flex items-center justify-between gap-4 rounded-xl border border-zinc-200/80 bg-white/80 px-4 py-3.5 dark:border-zinc-700/70 dark:bg-zinc-900/40"
                                        wire:key="passkey-{{ $passkey->id }}"
                                    >
                                        <div class="flex min-w-0 items-center gap-3.5">
                                            @if (in_array('usb', $passkey->data['transports']))
                                                <x-icons.usb-drive-fill class="size-8 shrink-0 text-emerald-600 dark:text-lividus-400" />
                                            @else
                                                <x-icons.fingerprint class="size-8 shrink-0 text-emerald-600 dark:text-lividus-400" />
                                            @endif

                                            <div class="min-w-0">
                                                <p class="truncate text-base font-semibold text-zinc-900 dark:text-zinc-50">
                                                    {{ $passkey->name }}
                                                </p>
                                                <p class="mt-0.5 truncate text-sm text-zinc-500 dark:text-zinc-400">
                                                    建立於 {{ $passkey->created_at->diffForHumans() }}
                                                    ·
                                                    @if ($passkey->last_used_at)
                                                        上次使用於
                                                        <time datetime="{{ $passkey->last_used_at }}">
                                                            {{ $passkey->last_used_at->diffForHumans() }}
                                                        </time>
                                                    @else
                                                        尚未使用
                                                    @endif
                                                </p>
                                            </div>
                                        </div>

                                        <div class="flex shrink-0 items-center gap-4">
                                            <span class="font-jetbrains-mono hidden text-sm text-zinc-500 sm:inline dark:text-zinc-400">
                                                {{ strtoupper(implode(' / ', $passkey->data['transports'])) }}
                                            </span>

                                            <button
                                                class="inline-flex size-8 cursor-pointer items-center justify-center rounded-lg text-zinc-500 transition-colors hover:bg-red-100 hover:text-red-700 dark:text-zinc-400 dark:hover:bg-red-950/60 dark:hover:text-red-300"
                                                type="button"
                                                title="刪除密碼金鑰"
                                                aria-label="刪除密碼金鑰"
                                                wire:click="destroy({{ $passkey->id }})"
                                                wire:confirm="你確定要刪除這個密碼金鑰嗎？"
                                            >
                                                <x-icons.x class="size-5" />
                                            </button>
                                        </div>
                                    </li>
                                @endforeach
                            </ul>
                        @else
                            <div class="mt-4 py-6 text-center text-base text-zinc-500 dark:text-zinc-400">
                                目前尚未註冊任何密碼金鑰
                            </div>
                        @endif
                    </section>
                </div>
            </div>
        </div>
    </div>
</x-layouts.main>
