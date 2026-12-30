<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class UserDestroyController extends Controller
{
    public function show(Request $request, int $id): Response
    {
        $user = User::query()->findOrFail($id);

        return Inertia::render('users/Destroy', [
            'userId'     => $user->id,
            'confirmUrl' => $request->fullUrl(),
        ]);
    }

    public function destroy(Request $request, int $id): RedirectResponse
    {
        $user = User::query()->findOrFail($id);

        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        // Must run after session invalidation so the clear flag survives into the redirect response
        Inertia::clearHistory();

        $user->delete();

        return redirect()->route('posts.index')->with('toast', [
            'status'  => 'success',
            'message' => '帳號已刪除！',
        ]);
    }
}
