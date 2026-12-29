<?php

declare(strict_types=1);

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\UpdateUserProfileRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class UserProfileController extends Controller
{
    public function edit(int $id): Response
    {
        $user = User::query()->findOrFail($id);

        Gate::authorize('update', $user);

        $emailLength = strlen($user->email);
        $startToMask = (int) round($emailLength / 4);
        $maskLength = (int) ceil($emailLength / 2);
        $maskedEmail = Str::mask($user->email, '*', $startToMask, $maskLength);

        return Inertia::render('settings/users/edit', [
            'profile' => [
                'id'           => $user->id,
                'name'         => $user->name,
                'introduction' => $user->introduction ?? '',
                'gravatar_url' => $user->gravatar_url,
                'masked_email' => $maskedEmail,
            ],
        ]);
    }

    public function update(UpdateUserProfileRequest $request, User $user): RedirectResponse
    {
        $user->update([
            'name'         => $request->string('name')->value(),
            'introduction' => $request->input('introduction'),
        ]);

        return back()->with('toast', [
            'status'  => 'success',
            'message' => '個人資料更新成功',
        ]);
    }
}
