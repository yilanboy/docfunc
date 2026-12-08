@props(['userId', 'activeRoute' => null])

@php
    use App\Enums\UserInfoOptions;
@endphp

<x-tabs.nav :cols="3" class="mb-6 md:w-fit" aria-label="個人頁面">
    @foreach (UserInfoOptions::cases() as $userInfoTab)
        <x-tabs.link
            :href="route($userInfoTab->routeName(), ['id' => $userId])"
            :active="$activeRoute !== null ? $userInfoTab->routeName() === $activeRoute : request()->routeIs($userInfoTab->routeName())"
            wire:key="profile-nav-{{ $userInfoTab->value }}"
            wire:navigate
        >
            <x-dynamic-component class="size-3.5 shrink-0" :component="$userInfoTab->iconComponentName()" />
            <span>{{ $userInfoTab->label() }}</span>
        </x-tabs.link>
    @endforeach
</x-tabs.nav>
