<?php

use Illuminate\Database\Migrations\Migration;

arch()->preset()->laravel();

arch()->preset()->security();

arch()
    ->expect('App\Enums')
    ->toBeEnums();

arch('Application uses strict typing')
    ->expect('App')
    ->toUseStrictTypes();

arch('actions must be readonly classes with a handle method')
    ->expect('App\Actions')
    ->toBeClasses()
    ->toBeReadonly()
    ->toHaveMethod('handle');

test('migrations are forward-only and do not define down()', function () {
    $migrationFiles = glob(database_path('migrations/*.php')) ?: [];

    expect($migrationFiles)->not->toBeEmpty();

    foreach ($migrationFiles as $file) {
        $migration = require $file;

        expect($migration)->toBeInstanceOf(Migration::class);
        expect(is_object($migration) && method_exists($migration, 'down'))->toBeFalse(
            sprintf('Migration [%s] must not define a down() method.', basename($file)),
        );
    }
});
