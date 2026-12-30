<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\Category;
use App\Models\User;
use App\Services\SettingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Inertia\Inertia;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Define the props that are shared by default.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        /** @var User|null $user */
        $user = $request->user();

        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                'user' => $user ? [
                    'id'                => $user->id,
                    'name'              => $user->name,
                    'email'             => $user->email,
                    'gravatar_url'      => $user->gravatar_url,
                    'email_verified_at' => $user->email_verified_at?->toIso8601String(),
                ] : null,
            ],
            'hasUnreadNotifications' => fn (): bool => $user?->unreadNotifications()->exists() ?? false,
            'flash'                  => [
                'status' => fn (): mixed => $request->session()->get('status'),
                'toast'  => fn (): mixed => $request->session()->get('toast'),
            ],
            'categories' => Inertia::once(fn (): array => Cache::remember('categories', now()->addDay(), fn (): array => Category::all(['id', 'name', 'icon'])
                ->map(fn (Category $category): array => [
                    'id'             => $category->id,
                    'name'           => $category->name,
                    'icon'           => $category->icon,
                    'link_with_name' => $category->link_with_name,
                ])->toArray())),
            'allowRegister'  => fn (): bool => SettingService::isRegisterAllowed(),
            'assetUrl'       => Inertia::once(function (): string {
                $assetUrl = config('app.asset_url');

                return is_string($assetUrl) ? rtrim($assetUrl, '/') : '';
            }),
            'captchaSiteKey' => Inertia::once(fn (): ?string => is_string(config('services.captcha.site_key')) ? config('services.captcha.site_key') : null),
        ];
    }
}
