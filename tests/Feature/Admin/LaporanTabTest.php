<?php

use App\Enums\Role;
use App\Models\User;

it('hides the fines report tab and falls back to revenue for legacy requests', function () {
    $admin = User::create([
        'name' => 'Admin',
        'email' => 'admin-report-tabs@example.test',
        'password' => 'password',
        'role' => Role::Admin,
        'status_akun' => 'aktif',
    ]);

    $response = $this->actingAs($admin)
        ->getJson(route('admin.laporan.tabel', ['tipe' => 'denda']));

    $response->assertOk();
    expect($response->json('html'))
        ->toContain('Ringkasan Pendapatan')
        ->toContain('Histori Penyewaan')
        ->not->toContain('Laporan Denda');
});
