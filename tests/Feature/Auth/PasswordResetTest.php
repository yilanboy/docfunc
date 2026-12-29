<?php

use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Inertia\Testing\AssertableInertia as Assert;

use function Pest\Laravel\get;
use function Pest\Laravel\post;

test('reset password link screen can be rendered', function () {
    get('/forgot-password')
        ->assertStatus(200)
        ->assertInertia(fn (Assert $page) => $page->component('auth/forgot-password'));
});

test('reset password link can be requested', function () {
    Notification::fake();

    $user = User::factory()->create();

    post(route('password.email'), [
        'email' => $user->email,
    ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    Notification::assertSentTo($user, ResetPassword::class);
});

test('reset password screen can be rendered, but url must be correct', function () {
    Notification::fake();

    $user = User::factory()->create();

    Password::sendResetLink(['email' => $user->email]);

    Notification::assertSentTo($user, ResetPassword::class, function ($notification) use ($user) {
        get(route('password.reset', [
            'token' => $notification->token,
            'email' => $user->email,
        ]))
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('auth/reset-password')
                ->where('token', $notification->token)
                ->where('email', $user->email));

        return true;
    });
});

test('password can be reset with valid token', function () {
    Notification::fake();
    Event::fake();

    $user = User::factory()->create();

    Password::sendResetLink(['email' => $user->email]);

    Notification::assertSentTo($user, ResetPassword::class, function ($notification) use ($user) {
        post(route('password.store'), [
            'token'                 => $notification->token,
            'email'                 => $user->email,
            'password'              => 'Banana101!',
            'password_confirmation' => 'Banana101!',
        ])
            ->assertRedirect(route('login'))
            ->assertSessionHasNoErrors();

        Event::assertDispatched(PasswordReset::class);

        return true;
    });

    expect(Hash::check('Banana101!', $user->fresh()->password))->toBeTrue();
});
