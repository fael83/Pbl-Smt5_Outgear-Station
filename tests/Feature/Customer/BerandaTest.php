<?php

use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('redirects guests to login from landing page', function () {
    $this->get('/')
        ->assertRedirect(route('login'));
});