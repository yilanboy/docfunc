<?php

test('home page does not render background framework tags', function () {
    $this->get('/')
        ->assertOk()
        ->assertDontSee('Laravel 13')
        ->assertDontSee('Livewire 4')
        ->assertDontSee('declare(strict_types=1)');
});
