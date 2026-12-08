<?php

use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('displays landing page for guests', function () {
    $this->get('/')
        ->assertOk()
        ->assertViewIs('welcome');
});