<?php

use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;

use function Pest\Laravel\get;
use function Pest\Laravel\post;

beforeEach(function () {
    Setting::query()
        ->where('key', 'allow_register')
        ->firstOrFail()
        ->update(['value' => true]);

    Cache::forget('setting:allow_register');
});

test('registration screen can be rendered', function () {
    $registerSetting = Setting::query()
        ->where('key', 'allow_register')
        ->firstOrFail();

    expect($registerSetting->value)->toBeTrue();

    get('/register')
        ->assertStatus(200)
        ->assertInertia(fn (Assert $page) => $page->component('auth/register'));
});

test('guest can register', function () {
    post(route('register.store'), [
        'name'                  => 'Test User',
        'email'                 => 'test@example.com',
        'password'              => 'Password101',
        'password_confirmation' => 'Password101',
        'captchaToken'          => 'fake-captcha-response',
    ])
        ->assertRedirect(route('verification.notice'));

    $this->assertAuthenticated();

    $this->assertDatabaseHas('users', [
        'name'  => 'Test User',
        'email' => 'test@example.com',
    ]);
});

test('password will be hashed', function () {
    post(route('register.store'), [
        'name'                  => 'Test User',
        'email'                 => 'test@example.com',
        'password'              => 'Password101',
        'password_confirmation' => 'Password101',
        'captchaToken'          => 'fake-captcha-response',
    ])
        ->assertRedirect(route('verification.notice'));

    $this->assertAuthenticated();

    $user = User::query()
        ->where('email', 'test@example.com')
        ->firstOrFail();

    expect(Hash::check('Password101', $user->password))->toBeTrue();
});

test('name is required', function () {
    post(route('register.store'), [
        'name'                  => '',
        'email'                 => 'test@example.com',
        'password'              => 'Password101',
        'password_confirmation' => 'Password101',
        'captchaToken'          => 'fake-captcha-response',
    ])
        ->assertSessionHasErrors('name');
});

test('name must be unique', function () {
    $user = User::factory()->create([
        'name' => 'Test User',
    ]);

    post(route('register.store'), [
        'name'                  => $user->name,
        'email'                 => 'test@example.com',
        'password'              => 'Password101',
        'password_confirmation' => 'Password101',
        'captchaToken'          => 'fake-captcha-response',
    ])
        ->assertSessionHasErrors('name');
});

test('the number of characters in the name must be between 3 and 25.', function (string $name) {
    post(route('register.store'), [
        'name'                  => $name,
        'email'                 => 'test@example.com',
        'password'              => 'Password101',
        'password_confirmation' => 'Password101',
        'captchaToken'          => 'fake-captcha-response',
    ])
        ->assertSessionHasErrors('name');
})->with([
    'ya',
    'ThisIsAVeryLongNameThatExceedsTheMaximumNumberOfCharacters',
]);

test('name must be alphanumeric, \'-\' and \'_\'', function (string $name) {
    post(route('register.store'), [
        'name'                  => $name,
        'email'                 => 'test@example.com',
        'password'              => 'Password101',
        'password_confirmation' => 'Password101',
        'captchaToken'          => 'fake-captcha-response',
    ])
        ->assertSessionHasErrors('name');
})->with([
    'Allen@', 'Allen$', 'Allen#', 'Allen%', 'Allen^',
    'Allen&', 'Allen*', 'Allen(', 'Allen)', 'Allen=',
    'Allen+', 'Allen[', 'Allen]', 'Allen{', 'Allen}',
    'Allen|', 'Allen\\', 'Allen:', 'Allen;', 'Allen"',
    'Allen\'', 'Allen<', 'Allen>', 'Allen,', 'Allen.',
    'Allen?', 'Allen/', 'Allen~', 'Allen`', 'Allen!',
]);

test('name input will be trimmed', function () {
    post(route('register.store'), [
        'name'                  => ' Test User ',
        'email'                 => 'test@example.com',
        'password'              => 'Password101',
        'password_confirmation' => 'Password101',
        'captchaToken'          => 'fake-captcha-response',
    ])
        ->assertRedirect(route('verification.notice'));

    $this->assertDatabaseHas('users', [
        'name' => 'Test User',
    ]);
});

test('email is required', function () {
    post(route('register.store'), [
        'name'                  => 'Test User',
        'email'                 => '',
        'password'              => 'Password101',
        'password_confirmation' => 'Password101',
        'captchaToken'          => 'fake-captcha-response',
    ])
        ->assertSessionHasErrors('email');
});

test('email must be valid', function () {
    post(route('register.store'), [
        'name'                  => 'Test User',
        'email'                 => 'wrongEmail',
        'password'              => 'Password101',
        'password_confirmation' => 'Password101',
        'captchaToken'          => 'fake-captcha-response',
    ])
        ->assertSessionHasErrors('email');
});

test('email must be unique', function () {
    $user = User::factory()->create([
        'name'  => 'Test User',
        'email' => 'test@example.com',
    ]);

    post(route('register.store'), [
        'name'                  => 'Test User 2',
        'email'                 => $user->email,
        'password'              => 'Password101',
        'password_confirmation' => 'Password101',
        'captchaToken'          => 'fake-captcha-response',
    ])
        ->assertSessionHasErrors('email');
});

test('password is required', function () {
    post(route('register.store'), [
        'name'                  => 'Test User',
        'email'                 => 'test@example.com',
        'password'              => '',
        'password_confirmation' => 'Password101',
        'captchaToken'          => 'fake-captcha-response',
    ])
        ->assertSessionHasErrors('password');
});

test('password must be confirmed', function () {
    post(route('register.store'), [
        'name'                  => 'Allen',
        'email'                 => 'test@example.com',
        'password'              => 'Password101',
        'password_confirmation' => 'Password102',
        'captchaToken'          => 'fake-captcha-response',
    ])
        ->assertSessionHasErrors('password');
});

test('password must be at least 8 characters, mixed case, numbers and letters', function (string $password) {
    post(route('register.store'), [
        'name'                  => 'Allen',
        'email'                 => 'test@example.com',
        'password'              => $password,
        'password_confirmation' => $password,
        'captchaToken'          => 'fake-captcha-response',
    ])
        ->assertSessionHasErrors('password');
})->with([
    'password', 'PASSWORD', 'Password', 'password101',
    'PASSWORD101', '12345678', 'abcdefgh',
]);

test('guests cannot visit the registration page when registration is not allowed', function () {
    Setting::query()
        ->where('key', 'allow_register')
        ->firstOrFail()
        ->update(['value' => false]);

    Cache::forget('setting:allow_register');

    get(route('register'))->assertStatus(503);
});

test('guests cannot see the register button', function () {
    Setting::query()
        ->where('key', 'allow_register')
        ->firstOrFail()
        ->update(['value' => false]);

    Cache::forget('setting:allow_register');

    get('/login')
        ->assertInertia(fn (Assert $page) => $page->where('allowRegister', false));
});
