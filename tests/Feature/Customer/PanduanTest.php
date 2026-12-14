<?php

use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('displays rental guide page for guests', function () {
    $this->get('/panduan-sewa')
        ->assertOk()
        ->assertViewIs('customer.panduan');
});