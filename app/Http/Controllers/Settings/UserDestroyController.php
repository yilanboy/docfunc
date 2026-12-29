<?php

declare(strict_types=1);

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Mail\DestroyUserMail;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Inertia\Inertia;
use Inertia\Response;

class UserDestroyController extends Controller
{
    public function edit(int $id): Response
    {
        $user = User::query()->findOrFail($id);

        Gate::authorize('update', $user);

        return Inertia::render('settings/users/Destroy', [
            'userId' => $user->id,
        ]);
    }

    public function store(User $user): RedirectResponse
    {
        Gate::authorize('update', $user);

        $destroyUserLink = URL::temporarySignedRoute('users.destroy', now()->addMinutes(5), ['id' => $user->id]);

        Mail::to($user)->queue(new DestroyUserMail($destroyUserLink));

        return back()->with('toast', [
            'status'  => 'success',
            'message' => '已寄出信件！',
        ]);
    }
}
