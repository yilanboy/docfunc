<?php

declare(strict_types=1);

namespace App\Http\Controllers\Settings;

use App\Actions\CreatePasskeyAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\StorePasskeyRequest;
use App\Models\Passkey;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Session;
use Inertia\Inertia;
use Inertia\Response;

class UserPasskeyController extends Controller
{
    public function edit(int $id): Response
    {
        $user = User::query()->with('passkeys')->findOrFail($id);

        Gate::authorize('update', $user);

        $passkeys = $user->passkeys
            ->map(fn (Passkey $passkey): array => [
                'id'                 => $passkey->id,
                'name'               => $passkey->name,
                'created_at_human'   => $passkey->created_at?->diffForHumans(),
                'last_used_at'       => $passkey->last_used_at?->toIso8601String(),
                'last_used_at_human' => $passkey->last_used_at?->diffForHumans(),
                'authenticator_name' => $passkey->authenticator_name,
                'is_usb'             => is_array($passkey->data['transports'] ?? null)
                    && in_array('usb', $passkey->data['transports'], true),
            ])
            ->values()
            ->all();

        return Inertia::render('settings/users/passkeys/edit', [
            'userId'         => $user->id,
            'optionEndpoint' => route('passkeys.register-options'),
            'passkeys'       => $passkeys,
        ]);
    }

    public function store(StorePasskeyRequest $request, CreatePasskeyAction $createPasskey, User $user): RedirectResponse
    {
        $options = Session::get('passkey-registration-options');

        if (! is_string($options) || $options === '') {
            return back()->with('toast', [
                'status'  => 'danger',
                'message' => '密碼金鑰無效',
            ]);
        }

        $passkey = $createPasskey->handle(
            $user,
            $request->string('name')->value(),
            $request->string('passkey')->value(),
            $options,
            $request->getHost(),
        );

        if ($passkey === null) {
            return back()->with('toast', [
                'status'  => 'danger',
                'message' => '密碼金鑰無效',
            ]);
        }

        return back()->with('toast', [
            'status'  => 'success',
            'message' => '成功建立密碼金鑰！',
        ]);
    }

    public function destroy(User $user, int $passkeyId): RedirectResponse
    {
        Gate::authorize('update', $user);

        $passkey = $user->passkeys()->findOrFail($passkeyId);

        Gate::authorize('delete', $passkey);

        $passkey->delete();

        return back()->with('toast', [
            'status'  => 'success',
            'message' => '成功刪除密碼金鑰！',
        ]);
    }
}
