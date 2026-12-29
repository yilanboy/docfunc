<?php

declare(strict_types=1);

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\UpdateUserPasswordRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class UserPasswordController extends Controller
{
    public function edit(int $id): Response
    {
        $user = User::query()->findOrFail($id);

        Gate::authorize('update', $user);

        return Inertia::render('settings/users/password/Edit', [
            'userId' => $user->id,
        ]);
    }

    public function update(UpdateUserPasswordRequest $request, User $user): RedirectResponse
    {
        $user->update([
            'password' => $request->string('new_password')->value(),
        ]);

        return back()->with('toast', [
            'status'  => 'success',
            'message' => '密碼更新成功！',
        ]);
    }
}
