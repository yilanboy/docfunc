<?php

use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

use function Pest\Laravel\get;
use function Pest\Laravel\put;

describe('user password', function () {
    test('non-logged-in users cannot access the update password page', function () {
        $user = User::factory()->create();

        get(route('settings.users.password.edit', ['id' => $user->id]))
            ->assertStatus(302)
            ->assertRedirect(route('login'));
    });

    test('users cannot access the others update password page', function () {
        $user = User::factory()->create();

        loginAsUser();

        get(route('settings.users.password.edit', ['id' => $user->id]))
            ->assertStatus(403);
    });

    test('users can access the update password page', function () {
        $user = User::factory()->create();

        $this->actingAs($user);

        get(route('settings.users.password.edit', ['id' => $user->id]))
            ->assertSuccessful()
            ->assertInertia(fn (Assert $page) => $page
                ->component('settings/users/password/Edit')
                ->where('userId', $user->id));
    });

    test('users can update their passwords', function () {
        $oldPassword = 'Password101';
        $newPassword = 'NewPassword101';

        $user = User::factory()->create(['password' => bcrypt($oldPassword)]);

        $this->actingAs($user);

        put(route('settings.users.password.update', $user), [
            'current_password'          => $oldPassword,
            'new_password'              => $newPassword,
            'new_password_confirmation' => $newPassword,
        ])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('toast', [
                'status'  => 'success',
                'message' => '密碼更新成功！',
            ]);

        $user->refresh();

        expect(Hash::check($newPassword, $user->password))->toBeTrue();
    });

    test('can\'t update password with wrong old password', function () {
        $oldPassword = 'Password101';
        $wrongPassword = 'WrongPassword101';
        $newPassword = 'NewPassword101';

        $user = User::factory()->create(['password' => bcrypt($oldPassword)]);

        $this->actingAs($user);

        put(route('settings.users.password.update', $user), [
            'current_password'          => $wrongPassword,
            'new_password'              => $newPassword,
            'new_password_confirmation' => $newPassword,
        ])->assertSessionHasErrors('current_password');

        $user->refresh();

        expect(Hash::check($oldPassword, $user->password))->toBeTrue();
    });

    test('can\'t update password if the "new password" is different from the "confirm new password"', function () {
        $oldPassword = 'Password101';
        $newPassword = 'NewPassword101';
        $wrongNewPasswordConfirmation = 'NewPassword102';

        $user = User::factory()->create(['password' => bcrypt($oldPassword)]);

        $this->actingAs($user);

        put(route('settings.users.password.update', $user), [
            'current_password'          => $oldPassword,
            'new_password'              => $newPassword,
            'new_password_confirmation' => $wrongNewPasswordConfirmation,
        ])->assertSessionHasErrors('new_password');

        $user->refresh();

        expect(Hash::check($oldPassword, $user->password))->toBeTrue();
    });
});
