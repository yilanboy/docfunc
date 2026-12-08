<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Component;

new class extends Component
{
    // only set in mount(), which the signed route protects
    #[Locked]
    public int $userId;

    public function mount(int $id): void
    {
        $this->userId = $id;
    }

    public function destroy(): void
    {
        $user = User::findOrFail($this->userId);

        Auth::guard('web')->logout();

        session()->invalidate();

        session()->regenerateToken();

        $user->delete();

        session()->flash('alert', ['status' => 'success', 'message' => '帳號已刪除！']);

        $this->redirect(route('posts.index'));
    }
};
?>

<x-layouts.main>
    <div class="container mx-auto grow px-4">
        <x-card class="mx-auto flex w-full max-w-md flex-col items-center gap-6 p-4 dark:text-zinc-50">
            <h1 class="text-2xl">刪除帳號</h1>

            <p>按下按鈕後，帳號與所有文章將永久刪除，無法復原。</p>

            <button
                class="rounded-lg bg-red-600 px-4 py-2 text-white hover:bg-red-700"
                type="button"
                wire:click="destroy"
            >
                確認刪除帳號
            </button>
        </x-card>
    </div>
</x-layouts.main>
