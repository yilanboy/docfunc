@props(['activeRoute' => null])

@php
    $navItems = [
        [
            'route'  => 'settings.users.edit',
            'label'  => '個人資料',
            'icon'   => 'icons.person-lines',
            'danger' => false,
        ],
        [
            'route'  => 'settings.users.password.edit',
            'label'  => '修改密碼',
            'icon'   => 'icons.file-earmark-lock',
            'danger' => false,
        ],
        [
            'route'  => 'settings.users.passkeys.edit',
            'label'  => '密碼金鑰',
            'icon'   => 'icons.fingerprint',
            'danger' => false,
        ],
        [
            'route'  => 'settings.users.destroy',
            'label'  => '刪除帳號',
            'icon'   => 'icons.person-x',
            'danger' => true,
        ],
    ];
@endphp

<x-tabs.nav :cols="4" class="mb-6 md:w-fit" aria-label="會員設定">
    @foreach ($navItems as $item)
        <x-tabs.link
            :href="route($item['route'], ['id' => auth()->id()])"
            :active="$activeRoute !== null ? $item['route'] === $activeRoute : request()->routeIs($item['route'])"
            :danger="$item['danger']"
            wire:key="settings-nav-{{ $item['route'] }}"
            wire:navigate
        >
            <x-dynamic-component class="hidden size-3.5 shrink-0 sm:block" :component="$item['icon']" />
            <span>{{ $item['label'] }}</span>
        </x-tabs.link>
    @endforeach
</x-tabs.nav>
