<?php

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
