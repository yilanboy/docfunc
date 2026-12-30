<?php

use App\Models\Passkey;
use App\Models\User;
use Illuminate\Auth\Events\Login;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Uri;
use Inertia\Testing\AssertableInertia as Assert;

use function Pest\Laravel\get;
use function Pest\Laravel\post;

test('login screen can be rendered', function () {
    get('/login')
        ->assertSuccessful()
        ->assertSee('<title data-inertia="title">登入</title>', false)
        ->assertInertia(fn (Assert $page) => $page
            ->component('auth/Login')
            ->where('canResetPassword', true));
});

test('users can authenticate using the login screen', function () {
    $password = 'Password101';

    $user = User::factory()->create([
        'password' => bcrypt($password),
    ]);

    post(route('login.store'), [
        'email'    => $user->email,
        'password' => $password,
    ])
        ->assertRedirect('/')
        ->assertSessionHas('toast', [
            'status'  => 'success',
            'message' => '登入成功！',
        ]);

    $this->assertAuthenticated();
});

test('email is required', function () {
    User::factory()->create();

    post(route('login.store'), [
        'email'    => '',
        'password' => 'Password101',
    ])
        ->assertSessionHasErrors('email');
});

test('password is required', function () {
    User::factory()->create();

    post(route('login.store'), [
        'email'    => 'email@examle.com',
        'password' => '',
    ])
        ->assertSessionHasErrors('password');
});

test('email must be a valid email address', function () {
    post(route('login.store'), [
        'email'    => 'wrongEmail',
        'password' => 'Password101',
    ])
        ->assertSessionHasErrors('email');
});

test('users cannot authenticate with an invalid password', function () {
    $user = User::factory()->create([
        'password' => bcrypt('correctPassword101'),
    ]);

    post(route('login.store'), [
        'email'    => $user->email,
        'password' => 'wrongPassword101',
    ])
        ->assertSessionHasErrors('email');

    $this->assertGuest();
});

test('a logged-in user can log out', function () {
    loginAsUser();

    post(route('logout'))
        ->assertRedirect(route('login'))
        ->assertSessionHas('toast', [
            'status'  => 'success',
            'message' => '成功登出！',
        ]);

    $this->assertGuest();
});

test('users cannot log in if they have a passkey', function () {
    Event::fake([Login::class]);

    $user = User::factory()->create([
        'password' => bcrypt('correctPassword101'),
    ]);

    Passkey::factory()
        ->create(['owner_id' => $user->id]);

    post(route('login.store'), [
        'email'    => $user->email,
        'password' => 'correctPassword101',
    ])
        ->assertRedirect()
        ->assertSessionHas('status', '您的帳號已註冊密碼金鑰，請使用密碼金鑰進行登入');

    Event::assertNotDispatched(Login::class);
    $this->assertGuest();
});

test('wrong password for passkey user returns generic auth failed message', function () {
    $user = User::factory()->create([
        'password' => bcrypt('correctPassword101'),
    ]);

    Passkey::factory()
        ->create(['owner_id' => $user->id]);

    post(route('login.store'), [
        'email'    => $user->email,
        'password' => 'wrongPassword101',
    ])
        ->assertSessionHasErrors(['email' => __('auth.failed')])
        ->assertSessionMissing('status');

    $this->assertGuest();
});

test('users can authenticate using passkey', function () {
    $user = User::factory()->create([
        'name' => 'Allen',
    ]);

    $user->passkeys()->create([
        'name'          => 'passkey-1',
        'credential_id' => 'VJzplgZvT6WiyhirG1BR0g',
        'data'          => [
            'publicKeyCredentialId' => 'VJzplgZvT6WiyhirG1BR0g',
            'type'                  => 'public-key',
            'transports'            => ['internal', 'hybrid'],
            'attestationType'       => 'none',
            'trustPath'             => [],
            'aaguid'                => 'd548826e-79b4-db40-a3d8-11116f7e8349',
            'credentialPublicKey'   => 'pQECAyYgASFYIDmVeb2lam-IwR_x-0t93x_2abq32kmh9AJotixqT06hIlggDOCXVrQQC7yV2AGW1uSbx3gQTrFidMx5YW9ERQfkyLE',
            'userHandle'            => 'MQ',
            'counter'               => 0,
            'backupEligible'        => true,
            'backupStatus'          => true,
            'uvInitialized'         => true,
        ],
    ]);

    Session::flash('passkey-authentication-options', json_encode([
        'challenge'        => 'OWZrbjlQR3FmMklJS3ZkYg',
        'rpId'             => Uri::of(config('app.url'))->host(),
        'allowCredentials' => [],
    ]));

    post(route('login.passkey'), [
        'answer' => json_encode([
            'id'                      => 'VJzplgZvT6WiyhirG1BR0g',
            'rawId'                   => 'VJzplgZvT6WiyhirG1BR0g',
            'response'                => [
                'authenticatorData' => 'a9ml1beJcKvWG7RE0SDYK4T4BGHPjPXzV-lTEeVjiGYdAAAAAA',
                'clientDataJSON'    => 'eyJ0eXBlIjoid2ViYXV0aG4uZ2V0IiwiY2hhbGxlbmdlIjoiT1dacmJqbFFSM0ZtTWtsSlMzWmtZZyIsIm9yaWdpbiI6Imh0dHBzOi8vZG9jZnVuYy50ZXN0IiwiY3Jvc3NPcmlnaW4iOmZhbHNlfQ',
                'signature'         => 'MEUCIQD_JBxx5UnwFrsML3wOgo6Pfe5bZh2DTEtBg148k-z4mQIgJ6HGBTtLJwy2IVkIXB4X2MWhKq5l4HjVNx4PQ3dLDFk',
                'userHandle'        => 'MQ',
            ],
            'type'                    => 'public-key',
            'clientExtensionResults'  => [],
            'authenticatorAttachment' => 'platform',
        ]),
    ])
        ->assertRedirect('/')
        ->assertSessionHas('toast', [
            'status'  => 'success',
            'message' => '登入成功！',
        ]);

    $this->assertAuthenticatedAs($user);
});

test('users are locked out after 5 failed login attempts, even with the right password', function () {
    $user = User::factory()->create(['password' => bcrypt('correctPassword101')]);

    foreach (range(1, 5) as $attempt) {
        post(route('login.store'), [
            'email'    => $user->email,
            'password' => 'wrongPassword101',
        ]);
    }

    post(route('login.store'), [
        'email'    => $user->email,
        'password' => 'correctPassword101',
    ])
        ->assertSessionHasErrors('email');

    $this->assertGuest();
});

test('inertia enables history encryption and clears history after login and logout', function () {
    $password = 'Password101';
    $user = User::factory()->create([
        'password' => bcrypt($password),
    ]);

    get('/login')
        ->assertSuccessful()
        ->assertInertia(function (Assert $page): void {
            expect($page->toArray()['encryptHistory'] ?? false)->toBeTrue();
        });

    $this->followingRedirects()
        ->post(route('login.store'), [
            'email'    => $user->email,
            'password' => $password,
        ])
        ->assertSuccessful()
        ->assertInertia(function (Assert $page): void {
            expect($page->toArray()['clearHistory'] ?? false)->toBeTrue();
        });

    $this->followingRedirects()
        ->post(route('logout'))
        ->assertSuccessful()
        ->assertInertia(function (Assert $page): void {
            expect($page->toArray()['clearHistory'] ?? false)->toBeTrue();
        });
});
