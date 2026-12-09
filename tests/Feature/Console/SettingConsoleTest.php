<?php

use App\Models\Setting;
use App\Services\SettingService;

test('setting:register switches registration and clears the cached value', function () {
    Setting::query()->where('key', 'allow_register')->firstOrFail()->update(['value' => true]);

    expect(SettingService::isRegisterAllowed())->toBeTrue();

    $this->mockArtisan('setting:register')
        ->expectsQuestion('Allow guests to register?', 'No')
        ->expectsOutput('Guests cannot register')
        ->assertSuccessful();

    expect(SettingService::isRegisterAllowed())->toBeFalse();

    $this->mockArtisan('setting:register')
        ->expectsQuestion('Allow guests to register?', 'Yes')
        ->expectsOutput('Guests can register')
        ->assertSuccessful();

    expect(SettingService::isRegisterAllowed())->toBeTrue();
});
