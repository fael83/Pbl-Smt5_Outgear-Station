<?php

use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('allows guest to view rental guide and terms without logging in', function () {
    $this->get('/panduan-sewa')
        ->assertOk()
        ->assertSee('Panduan Penyewaan Alat')
        ->assertSee('Ambil di Basecamp')
        ->assertSee('Kembalikan Alat')
        ->assertSee('OutGear Station');
});