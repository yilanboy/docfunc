<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Actions\AuthenticateWithPasskeyAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\PasskeyLoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Session;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class PasskeyAuthenticatedSessionController extends Controller
{
    /**
     * @throws ValidationException
     */
    public function __invoke(
        PasskeyLoginRequest $request,
        AuthenticateWithPasskeyAction $authenticateWithPasskey,
    ): RedirectResponse {
        $request->ensureIsNotRateLimited();

        $options = Session::get('passkey-authentication-options');

        if (! is_string($options) || $options === '') {
            RateLimiter::increment($request->throttleKey());

            return back()->with('toast', [
                'status'  => 'danger',
                'message' => '密碼金鑰無效',
            ]);
        }

        $passkey = $authenticateWithPasskey->handle(
            $request->string('answer')->value(),
            $options,
            $request->getHost(),
        );

        if ($passkey === null) {
            RateLimiter::increment($request->throttleKey());

            return back()->with('toast', [
                'status'  => 'danger',
                'message' => '密碼金鑰無效',
            ]);
        }

        Auth::loginUsingId(id: $passkey->owner_id, remember: true);

        RateLimiter::clear($request->throttleKey());
        $request->session()->regenerate();
        Inertia::clearHistory();

        return redirect()->intended(route('root', absolute: false))->with('toast', [
            'status'  => 'success',
            'message' => '登入成功！',
        ]);
    }
}
