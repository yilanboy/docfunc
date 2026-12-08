<?php

declare(strict_types=1);

use App\Mail\DestroyUserMail;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Livewire\Component;

new class extends Component
{
    public User $user;

    public function mount(int $id): void
    {
        $this->user = User::findOrFail($id);

        $this->authorize('update', $this->user);
    }

    public function sendDestroyEmail(User $user): void
    {
        $this->authorize('update', $user);

        // 生成一次性連結，並設定 5 分鐘後失效
        $destroyUserLink = URL::temporarySignedRoute('users.destroy', now()->addMinutes(5), ['id' => $user->id]);

        Mail::to($user)->queue(new DestroyUserMail($destroyUserLink));

        $this->dispatch('toast', status: 'success', message: '已寄出信件！');
    }
};
?>

<x-layouts.main>
    <div class="container mx-auto grow">
        <div class="flex flex-col items-center justify-start px-4 pb-12">
            <div class="w-full max-w-3xl">
                <x-users.member-center-side-menu active-route="settings.users.destroy" />

                <section class="rounded-2xl border border-red-200/80 bg-zinc-50/95 p-6 dark:border-red-900/60 dark:bg-zinc-800/95">
                    <div>
                        <h1 class="text-xl font-semibold text-zinc-900 dark:text-zinc-50">刪除帳號</h1>
                        <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">永久移除你的帳號與所有個人資料</p>
                    </div>

                    <div class="mt-5 flex items-start gap-3 rounded-xl border border-red-200 bg-red-50/80 p-4 text-base text-red-700 dark:border-red-900/60 dark:bg-red-950/30 dark:text-red-300">
                        <x-icons.exclamation-triangle class="mt-0.5 size-5 shrink-0" />
                        <span>請注意！您撰寫的文章與留言都會一起刪除，而且無法恢復！</span>
                    </div>

                    <p class="mt-5 text-base leading-relaxed text-zinc-700 dark:text-zinc-300">
                        很遺憾您要離開。如果您確定要刪除帳號，請點擊下方按鈕，系統將寄出一封 5
                        分鐘內有效的確認信件至您的信箱。
                    </p>

                    <div class="mt-6 flex justify-end">
                        <button
                            class="inline-flex cursor-pointer items-center justify-center gap-2 rounded-xl bg-red-600 px-5 py-2.5 text-base font-medium text-white transition-colors hover:bg-red-700 focus:ring-2 focus:ring-red-500/30 focus:outline-hidden disabled:opacity-50"
                            type="button"
                            wire:confirm="您確定要寄出刪除帳號信件嗎？"
                            wire:click="sendDestroyEmail({{ $user->id }})"
                        >
                            <x-icons.person-x class="size-4" />
                            <span>寄出刪除帳號信件</span>
                        </button>
                    </div>
                </section>
            </div>
        </div>
    </div>
</x-layouts.main>
