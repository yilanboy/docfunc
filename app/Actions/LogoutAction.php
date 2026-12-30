<?php

declare(strict_types=1);

namespace App\Actions;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Inertia\Inertia;

final readonly class LogoutAction
{
    /**
     * Log the current user out of the application.
     */
    public function handle(): void
    {
        Auth::guard('web')->logout();

        Session::invalidate();
        Session::regenerateToken();

        // Must run after Session::invalidate() so the clear flag survives into the redirect response
        Inertia::clearHistory();
    }
}
