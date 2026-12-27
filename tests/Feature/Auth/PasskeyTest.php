<?php

use App\Mail\CreatePasskeyMail;
use App\Models\Passkey;
use App\Models\User;
use Illuminate\Support\Uri;

test('passkey can be registered', function () {
    Mail::fake();

    $user = User::factory()->create([
        'name' => 'Allen',
    ]);

    loginAsUser($user);

    Session::flash('passkey-registration-options', json_encode([
        'challenge'              => 'SlhvbldrUGpJeldEUHNrSA',
        'rp'                     => [
            'id'   => Uri::of(config('app.url'))->host(),
            'name' => config('app.name'),
        ],
        'user'                   => [
            'id'          => 'MQ',
            'name'        => $user->name,
            'displayName' => $user->name,
        ],
        'pubKeyCredParams'       => [],
        'authenticatorSelection' => [
            'userVerification' => 'required',
            'residentKey'      => 'required',
        ],
        'excludeCredentials'     => [],
    ]));

    Livewire::test('pages::settings.users.passkeys.edit', [
        'id'      => $user->id,
        'name'    => 'passkey-1',
        'passkey' => json_encode([
            'id'                      => 'VJzplgZvT6WiyhirG1BR0g',
            'rawId'                   => 'VJzplgZvT6WiyhirG1BR0g',
            'response'                => [
                'attestationObject'  => 'o2NmbXRkbm9uZWdhdHRTdG10oGhhdXRoRGF0YViUa9ml1beJcKvWG7RE0SDYK4T4BGHPjPXzV-lTEeVjiGZdAAAAANVIgm55tNtAo9gREW9-g0kAEFSc6ZYGb0-losoYqxtQUdKlAQIDJiABIVggOZV5vaVqb4jBH_H7S33fH_ZpurfaSaH0Ami2LGpPTqEiWCAM4JdWtBALvJXYAZbW5JvHeBBOsWJ0zHlhb0RFB-TIsQ',
                'clientDataJSON'     => 'eyJ0eXBlIjoid2ViYXV0aG4uY3JlYXRlIiwiY2hhbGxlbmdlIjoiU2xodmJsZHJVR3BKZWxkRVVITnJTQSIsIm9yaWdpbiI6Imh0dHBzOi8vZG9jZnVuYy50ZXN0IiwiY3Jvc3NPcmlnaW4iOmZhbHNlfQ',
                'transports'         => [
                    'internal',
                    'hybrid',
                ],
                'publicKeyAlgorithm' => -7,
                'publicKey'          => 'MFkwEwYHKoZIzj0CAQYIKoZIzj0DAQcDQgAEOZV5vaVqb4jBH_H7S33fH_ZpurfaSaH0Ami2LGpPTqEM4JdWtBALvJXYAZbW5JvHeBBOsWJ0zHlhb0RFB-TIsQ',
                'authenticatorData'  => 'a9ml1beJcKvWG7RE0SDYK4T4BGHPjPXzV-lTEeVjiGZdAAAAANVIgm55tNtAo9gREW9-g0kAEFSc6ZYGb0-losoYqxtQUdKlAQIDJiABIVggOZV5vaVqb4jBH_H7S33fH_ZpurfaSaH0Ami2LGpPTqEiWCAM4JdWtBALvJXYAZbW5JvHeBBOsWJ0zHlhb0RFB-TIsQ',
            ],
            'type'                    => 'public-key',
            'clientExtensionResults'  => [],
            'authenticatorAttachment' => 'platform',
        ]),
    ])
        ->call('store')
        ->assertDispatched('toast', status: 'success', message: '成功建立密碼金鑰！')
        ->assertDispatched('reset-passkey-name');

    expect($user->passkeys)->toHaveCount(1);

    Mail::assertQueued(CreatePasskeyMail::class);
});

test('passkey settings page displays detected authenticator name from aaguid', function (string $aaguid, string $expectedName) {
    $user = loginAsUser();
    Passkey::factory()->create([
        'owner_id' => $user->id,
        'name'     => 'My Key',
        'data'     => [
            'transports' => ['internal', 'hybrid'],
            'aaguid'     => $aaguid,
        ],
    ]);

    Livewire::test('pages::settings.users.passkeys.edit', ['id' => $user->id])
        ->assertSee($expectedName)
        ->assertDontSee('INTERNAL / HYBRID');
})->with([
    'known lowercase' => ['d548826e-79b4-db40-a3d8-11116f7e8349', 'Bitwarden'],
    'known uppercase' => ['FBFC3007-154E-4ECC-8C0B-6E020557D7BD', 'Apple Passwords'],
]);

test('passkey settings page omits transports when aaguid is unknown', function () {
    $user = loginAsUser();
    Passkey::factory()->create([
        'owner_id' => $user->id,
        'name'     => 'My Key',
        'data'     => [
            'transports' => ['internal', 'hybrid'],
            'aaguid'     => '00000000-0000-0000-0000-000000000000',
        ],
    ]);

    Livewire::test('pages::settings.users.passkeys.edit', ['id' => $user->id])
        ->assertDontSee('INTERNAL / HYBRID');
});

test('passkey authenticator name returns null when aaguid is missing, zero, or unknown', function (array $data) {
    $passkey = Passkey::factory()->make(['data' => $data]);

    expect($passkey->authenticator_name)->toBeNull();
})->with([
    'missing'  => [['transports' => ['internal']]],
    'all zero' => [['transports' => ['internal'], 'aaguid' => '00000000-0000-0000-0000-000000000000']],
    'unknown'  => [['transports' => ['internal'], 'aaguid' => '11111111-2222-3333-4444-555555555555']],
    'non-str'  => [['transports' => ['internal'], 'aaguid' => 123]],
]);

test('users can delete their own passkey', function () {
    $user = loginAsUser();
    $passkey = Passkey::factory()->create(['owner_id' => $user->id]);

    Livewire::test('pages::settings.users.passkeys.edit', ['id' => $user->id])
        ->call('destroy', $passkey->id)
        ->assertDispatched('toast', status: 'success', message: '成功刪除密碼金鑰！');

    expect(Passkey::find($passkey->id))->toBeNull();
});

test('users cannot delete passkeys of other users', function () {
    $user = loginAsUser();
    $passkey = Passkey::factory()->create(['owner_id' => User::factory()->create()->id]);

    Livewire::test('pages::settings.users.passkeys.edit', ['id' => $user->id])
        ->call('destroy', $passkey->id)
        ->assertNotFound();

    expect(Passkey::find($passkey->id))->not->toBeNull();
});
