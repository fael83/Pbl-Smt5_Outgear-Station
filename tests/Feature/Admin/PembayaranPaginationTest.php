<?php

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('shows pagination controls for both payment lists', function () {
    $admin = User::create([
        'name' => 'Admin',
        'email' => 'admin-payment-pagination@example.test',
        'password' => 'password',
        'role' => Role::Admin,
        'status_akun' => 'aktif',
    ]);

    $response = $this->actingAs($admin)
        ->get(route('admin.pembayaran.index'))
        ->assertOk();

    $response
        ->assertSee('Baris per halaman')
        ->assertSee('Showing')
        ->assertSee('aria-label="Halaman sebelumnya"', false)
        ->assertSee('aria-label="Halaman selanjutnya"', false)
        ->assertSee('x-for="item in dpPagination.items"', false)
        ->assertSee('x-for="item in pelunasanPagination.items"', false);

    $content = $response->getContent();
    $dpTableRows = strpos($content, 'x-for="item in dpPagination.items"');
    $dpTableEnd = strpos($content, '</table>', $dpTableRows);
    $dpPagination = strpos($content, 'id="dp-per-page"');
    $pelunasanTableRows = strpos($content, 'x-for="item in pelunasanPagination.items"');
    $pelunasanTableEnd = strpos($content, '</table>', $pelunasanTableRows);
    $pelunasanPagination = strpos($content, 'id="pelunasan-per-page"');

    expect($dpPagination)->toBeGreaterThan($dpTableEnd)
        ->and($pelunasanPagination)->toBeGreaterThan($pelunasanTableEnd);
});
