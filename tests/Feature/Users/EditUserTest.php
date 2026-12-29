<?php

use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

use function Pest\Faker\fake;
use function Pest\Laravel\get;
use function Pest\Laravel\patch;

describe('edit user', function () {
    test('non-logged-in users cannot access the user edit page', function () {
        $user = User::factory()->create();

        get(route('settings.users.edit', ['id' => $user->id]))
            ->assertStatus(302)
            ->assertRedirect(route('login'));
    });

    test('users can access their own user edit page', function () {
        $user = User::factory()->create();

        $this->actingAs($user);

        get(route('settings.users.edit', ['id' => $user->id]))
            ->assertSuccessful()
            ->assertInertia(fn (Assert $page) => $page
                ->component('settings/users/Edit')
                ->where('profile.id', $user->id)
                ->where('profile.name', $user->name));
    });

    test('users cannot access other people\'s user edit pages', function () {
        $user = User::factory()->create();

        $otherUser = User::factory()->create();

        $this->actingAs($user)
            ->get(route('settings.users.edit', ['id' => $otherUser->id]))
            ->assertStatus(403);
    });

    test('users can update their own information', function () {
        $user = User::factory()->create();
        $introduction = fake()->realText(120);

        $this->actingAs($user);

        patch(route('settings.users.update', $user), [
            'name'         => 'New_legal_name',
            'introduction' => $introduction,
        ])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('toast', [
                'status'  => 'success',
                'message' => '個人資料更新成功',
            ]);

        $user->refresh();

        expect($user->name)->toBe('New_legal_name')
            ->and($user->introduction)->toBe($introduction);
    });

    test('users cannot update other people\'s information', function () {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $this->actingAs($user);

        patch(route('settings.users.update', $otherUser), [
            'name'         => 'New_legal_name',
            'introduction' => 'Test intro',
        ])->assertForbidden();
    });

    test('if the name format is not correct, the name cannot be updated', function () {
        $user = User::factory()->create();

        $this->actingAs($user);

        patch(route('settings.users.update', $user), [
            'name'         => 'Wrong Format Name',
            'introduction' => fake()->realText(120),
        ])->assertSessionHasErrors('name');
    });

    test('if the number of words in the introduction exceeds the limit, the introduction cannot be updated',
        function () {
            $user = User::factory()->create();

            $this->actingAs($user);

            patch(route('settings.users.update', $user), [
                'name'         => 'New_legal_name',
                'introduction' => fake()->words(500, true),
            ])->assertSessionHasErrors('introduction');
        });
});
