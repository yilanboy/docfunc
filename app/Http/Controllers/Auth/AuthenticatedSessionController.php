<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Actions\LogoutAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class AuthenticatedSessionController extends Controller
{
    public function create(): Response
    {
        return Inertia::render('auth/login', [
            'optionEndpoint'   => route('passkeys.authentication-options'),
            'canResetPassword' => Route::has('password.request'),
        ]);
    }

    /**
     * @throws ValidationException
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $request->ensureIsNotRateLimited();

        $hasPasskey = false;

        $authenticated = Auth::attemptWhen(
            [
                'email'    => $request->string('email')->value(),
                'password' => $request->string('password')->value(),
            ],
            function (User $user) use (&$hasPasskey): bool {
                $hasPasskey = $user->passkeys()->exists();

                return ! $hasPasskey;
            },
            $request->boolean('remember'),
        );

        if (! $authenticated) {
            RateLimiter::hit($request->throttleKey());

            if ($hasPasskey) {
                return back()->with('status', '您的帳號已註冊密碼金鑰，請使用密碼金鑰進行登入');
            }

            throw ValidationException::withMessages([
                'email' => __('auth.failed'),
            ]);
        }

        RateLimiter::clear($request->throttleKey());
        $request->session()->regenerate();

        return redirect()->intended(route('root', absolute: false))->with('toast', [
            'status'  => 'success',
            'message' => '登入成功！',
        ]);
    }

    public function destroy(LogoutAction $logout): RedirectResponse
    {
        $logout->handle();

        return redirect()->route('login')->with('toast', [
            'status'  => 'success',
            'message' => '成功登出！',
        ]);
    }
}
