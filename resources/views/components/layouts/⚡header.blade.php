<?php

declare(strict_types=1);

use App\Livewire\Actions\Logout;
use App\Models\Category;
use App\Services\SettingService;
use Illuminate\Support\Facades\Cache;
use Livewire\Component;

new class extends Component
{
    public array $categories;

    public bool $showRegisterButton;

    public function mount(): void
    {
        $this->categories = Cache::remember('categories', now()->addDay(), function () {
            return Category::all(['id', 'name', 'icon'])->map(fn (Category $category) => [
                'id'             => $category->id,
                'name'           => $category->name,
                'icon'           => $category->icon,
                'link_with_name' => $category->link_with_name,
            ])->toArray();
        });

        $this->showRegisterButton = SettingService::isRegisterAllowed();
    }

    public function logout(Logout $logout): void
    {
        $logout();

        $this->dispatch('toast', status: 'success', message: '成功登出！');

        $this->redirect(route('login'), navigate: true);
    }
};
?>

<script>
    Alpine.data('layoutsHeaderPart', () => ({
        html: document.documentElement,
        // the dropdown only shows in mobile
        dropdownMenuIsOpen: false,
        profileMenuIsOpen: false,
        switchTheme() {
            if (this.html.getAttribute('data-theme') === 'light') {
                this.html.setAttribute('data-theme', 'dark');
                localStorage.setItem('theme', 'dark');
            } else {
                this.html.setAttribute('data-theme', 'light');
                localStorage.setItem('theme', 'light');
            }
        },
    }));
</script>

@php
    $hasUnreadNotifications = auth()->check() && auth()->user()->unreadNotifications()->exists();
@endphp

<header
    class="relative z-20 mb-6 border-b border-zinc-300/80 bg-zinc-50/95 transition-colors duration-200 dark:border-zinc-700/60 dark:bg-zinc-800/95"
    id="header"
    x-data="layoutsHeaderPart"
>
    <div class="mx-auto flex h-16 w-full items-center justify-between gap-4 px-4 sm:px-6 lg:grid lg:grid-cols-[1fr_auto_1fr] lg:px-8">
        {{-- Left: Mobile menu button + Brand logo --}}
        <div class="flex items-center gap-2 lg:justify-self-start">
            <button
                class="dark:focus-visible:ring-lividus-400/60 inline-flex size-10 cursor-pointer items-center justify-center rounded-lg text-zinc-500 transition-colors hover:bg-zinc-200/70 hover:text-zinc-900 focus-visible:ring-2 focus-visible:ring-emerald-500/60 focus-visible:outline-hidden lg:hidden dark:text-zinc-400 dark:hover:bg-zinc-700/60 dark:hover:text-zinc-50"
                type="button"
                aria-controls="mobile-menu"
                x-bind:aria-expanded="dropdownMenuIsOpen.toString()"
                x-on:click="dropdownMenuIsOpen = ! dropdownMenuIsOpen"
            >
                <span class="sr-only">Open main menu</span>
                <x-icons.list class="size-6" x-cloak x-show="! dropdownMenuIsOpen" />
                <x-icons.x class="size-6" x-cloak x-show="dropdownMenuIsOpen" />
            </button>

            <a
                class="dark:focus-visible:ring-lividus-400/60 flex items-center gap-2.5 rounded-lg py-1 focus-visible:ring-2 focus-visible:ring-emerald-500/60 focus-visible:outline-hidden"
                href="{{ route('root') }}"
                wire:navigate
            >
                <img class="block size-7 dark:hidden" src="{{ asset('images/icon/logo.svg') }}" alt="logo" />
                <img class="hidden size-7 dark:block" src="{{ asset('images/icon/dark-logo.svg') }}" alt="logo" />
                <span class="font-jetbrains-mono text-lg font-bold tracking-tight text-zinc-900 sm:text-xl dark:text-zinc-50">
                    {{ config('app.name') }}
                </span>
            </a>
        </div>

        {{-- Center: Desktop category navigation (styles preserved) --}}
        <nav class="hidden items-center space-x-6 lg:flex lg:justify-self-center">
            <x-skew-underline-link
                :link="route('posts.index')"
                {{-- make sure both url are decode in aws lambda --}}
                :selected="urldecode(request()->url()) === urldecode(route('posts.index'))"
            >
                全部文章
            </x-skew-underline-link>

            @foreach ($categories as $category)
                <x-skew-underline-link
                    :link="$category['link_with_name']"
                    :selected="urldecode(request()->url()) === urldecode($category['link_with_name'])"
                    :icon="$category['icon']"
                    wire:key="category-{{ $category['id'] }}"
                >
                    {{ $category['name'] }}
                </x-skew-underline-link>
            @endforeach
        </nav>

        {{-- Right: Search + Theme toggle + User actions --}}
        <div class="flex items-center gap-2.5 sm:gap-3 lg:justify-self-end">
            {{-- search --}}
            <livewire:search />

            {{-- light / dark mode toggle --}}
            <button
                class="group dark:focus-visible:ring-lividus-400/60 relative flex size-9 cursor-pointer items-center justify-center overflow-hidden rounded-lg text-zinc-500 transition-colors hover:bg-zinc-200/70 focus-visible:ring-2 focus-visible:ring-emerald-500/60 focus-visible:outline-hidden dark:text-zinc-400 dark:hover:bg-zinc-700/60"
                type="button"
                aria-label="Toggle Dark Mode"
                x-on:click="switchTheme"
            >
                <x-icons.sun class="absolute size-5 translate-y-0 text-amber-500 opacity-100 transition-[transform,opacity] duration-300 ease-out group-hover:text-amber-600 dark:translate-y-8 dark:opacity-0" />

                <x-icons.moon-stars class="absolute size-5 -translate-y-8 text-amber-200 opacity-0 transition-[transform,opacity] duration-300 ease-out group-hover:text-amber-100 dark:translate-y-0 dark:opacity-100" />
            </button>

            @guest
                <span class="hidden h-4 w-px bg-zinc-300/80 sm:block dark:bg-zinc-700" aria-hidden="true"></span>

                <div class="flex items-center gap-2">
                    @if ($showRegisterButton)
                        <a
                            class="dark:focus-visible:ring-lividus-400/60 inline-flex h-8 items-center justify-center rounded-lg px-2.5 text-sm font-medium text-zinc-600 transition-colors hover:bg-zinc-200/70 hover:text-zinc-900 focus-visible:ring-2 focus-visible:ring-emerald-500/60 focus-visible:outline-hidden dark:text-zinc-300 dark:hover:bg-zinc-700/60 dark:hover:text-zinc-50"
                            href="{{ route('register') }}"
                            wire:navigate
                        >
                            註冊
                        </a>
                    @endif

                    <a
                        class="dark:border-lividus-400/35 dark:bg-lividus-900/50 dark:text-lividus-200 dark:hover:border-lividus-400/55 dark:hover:bg-lividus-800/60 dark:focus-visible:ring-lividus-400/60 inline-flex h-8 items-center justify-center rounded-lg border border-emerald-600/35 bg-emerald-50/80 px-3 text-sm font-medium text-emerald-700 transition-colors hover:border-emerald-600/50 hover:bg-emerald-100/80 focus-visible:ring-2 focus-visible:ring-emerald-500/60 focus-visible:outline-hidden"
                        href="{{ route('login') }}"
                        wire:navigate
                    >
                        登入
                    </a>
                </div>
            @endguest

            @auth
                {{-- notification --}}
                <a
                    class="dark:focus-visible:ring-lividus-400/60 relative inline-flex size-9 items-center justify-center rounded-lg text-zinc-500 transition-colors hover:bg-zinc-200/70 hover:text-zinc-900 focus-visible:ring-2 focus-visible:ring-emerald-500/60 focus-visible:outline-hidden dark:text-zinc-400 dark:hover:bg-zinc-700/60 dark:hover:text-zinc-50"
                    href="{{ route('notifications.index') }}"
                    aria-label="Notifications"
                    wire:navigate
                >
                    <x-icons.bell class="size-5" />

                    @if ($hasUnreadNotifications)
                        <span class="absolute top-2 right-2 size-2 rounded-full bg-red-500 ring-2 ring-zinc-50 dark:ring-zinc-800"></span>
                    @endif
                </a>

                <span class="hidden h-4 w-px bg-zinc-300/80 sm:block dark:bg-zinc-700" aria-hidden="true"></span>

                {{-- profile menu --}}
                <div class="relative">
                    <button
                        class="dark:focus-visible:ring-lividus-400 dark:hover:ring-lividus-400/60 flex size-8 cursor-pointer items-center justify-center rounded-full ring-1 ring-zinc-300/80 transition hover:ring-emerald-500/60 focus-visible:ring-2 focus-visible:ring-emerald-500 focus-visible:ring-offset-2 focus-visible:ring-offset-zinc-50 focus-visible:outline-hidden dark:ring-zinc-600/80 dark:focus-visible:ring-offset-zinc-800"
                        id="user-menu-button"
                        type="button"
                        aria-haspopup="menu"
                        x-bind:aria-expanded="profileMenuIsOpen.toString()"
                        x-on:click="profileMenuIsOpen = ! profileMenuIsOpen"
                        x-on:keydown.escape.window="profileMenuIsOpen = false"
                    >
                        <span class="sr-only">Open user menu</span>
                        <img
                            class="size-8 rounded-full object-cover"
                            src="{{ auth()->user()->gravatar_url }}"
                            alt="{{ auth()->user()->name }}"
                        />
                    </button>

                    <x-dropdown.menu
                        class="absolute top-10 right-0 text-sm"
                        x-cloak=""
                        x-show="profileMenuIsOpen"
                        x-on:click.outside="profileMenuIsOpen = false"
                        x-transition.origin.top.right=""
                    >
                        <x-dropdown.link href="{{ route('posts.create') }}">
                            <x-icons.pencil class="size-4 shrink-0" />
                            <span class="ml-2.5">新增文章</span>
                        </x-dropdown.link>

                        <x-dropdown.link href="{{ route('users.show', ['id' => auth()->id()]) }}">
                            <x-icons.info-circle class="size-4 shrink-0" />
                            <span class="ml-2.5">個人資訊</span>
                        </x-dropdown.link>

                        <x-dropdown.link href="{{ route('settings.users.edit', ['id' => auth()->id()]) }}">
                            <x-icons.geer-fill class="size-4 shrink-0" />
                            <span class="ml-2.5">設定</span>
                        </x-dropdown.link>

                        <hr class="my-1.5 border-zinc-200 dark:border-zinc-700/70" />

                        <x-dropdown.button
                            class="text-red-600 hover:bg-red-50 dark:text-red-400 dark:hover:bg-red-950/40"
                            wire:confirm="你確定要登出嗎？"
                            wire:click="logout"
                        >
                            <x-icons.box-arrow-left class="size-4 shrink-0" />
                            <span class="ml-2.5">登出</span>
                        </x-dropdown.button>
                    </x-dropdown.menu>
                </div>
            @endauth
        </div>
    </div>

    {{-- category dropdown menu (styles preserved) --}}
    <nav
        class="space-y-1 border-t border-zinc-200/80 px-2 pt-2 pb-3 lg:hidden dark:border-zinc-700/60"
        id="mobile-menu"
        x-cloak
        x-show="dropdownMenuIsOpen"
        x-collapse
    >
        @php
            $inIndexPage = urldecode(request()->url()) === urldecode(route('posts.index'));
        @endphp

        <a
            href="{{ route('posts.index') }}"
            @if ($inIndexPage) aria-current="page" @endif
            @class([
                'flex items-center px-3 py-2 rounded-md font-medium',
                'bg-zinc-200 text-zinc-900 dark:bg-zinc-700 dark:text-zinc-50' => $inIndexPage,
                'text-zinc-500 dark:text-zinc-400 hover:bg-zinc-200 hover:text-zinc-900 dark:hover:bg-zinc-700 dark:hover:text-zinc-50' => ! $inIndexPage,
            ])
            wire:navigate
        >
            <x-icons.home class="w-4" />
            <span class="ml-2">全部文章</span>
        </a>

        @foreach ($categories as $category)
            @php
                $inCategoryPage = urldecode(request()->url()) === urldecode($category['link_with_name']);
            @endphp
            <a
                href="{{ $category['link_with_name'] }}"
                @if ($inCategoryPage) aria-current="page" @endif
                @class([
                    'block px-3 py-2 rounded-md font-medium flex items-center',
                    'bg-zinc-200 text-zinc-900 dark:bg-zinc-700 dark:text-zinc-50' => $inCategoryPage,
                    'text-zinc-500 dark:text-zinc-400 hover:bg-zinc-200 hover:text-zinc-900 dark:hover:bg-zinc-700 dark:hover:text-zinc-50' => ! $inCategoryPage,
                ])
                wire:navigate
            >
                <div class="w-4">{!! $category['icon'] !!}</div>
                <span class="ml-2">{{ $category['name'] }}</span>
            </a>
        @endforeach
    </nav>
</header>
