<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Actions\RegisterUserAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Services\SettingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class RegisteredUserController extends Controller
{
    public function create(): Response
    {
        return Inertia::render('auth/Register');
    }

    public function store(RegisterRequest $request, RegisterUserAction $registerUser): RedirectResponse
    {
        abort_if(! SettingService::isRegisterAllowed(), 503);

        $user = $registerUser->handle([
            'name'     => $request->string('name')->value(),
            'email'    => $request->string('email')->value(),
            'password' => $request->string('password')->value(),
        ]);

        Auth::login($user);
        Inertia::clearHistory();

        return redirect()->route('verification.notice');
    }
}
