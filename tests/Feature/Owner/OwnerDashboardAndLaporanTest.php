<?php

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function createOwnerUser(): User
{
    return User::create([
        'name' => 'Owner Testing',
        'email' => 'owner-test@example.test',
        'no_telepon' => '081234567890',
        'password' => 'OutgearTest123!',
        'role' => Role::Owner,
        'status_akun' => 'aktif',
    ]);
}

// TC-OWN-01 - Akses halaman Dashboard Owner
it('allows owner to access the owner dashboard', function () {
    $owner = createOwnerUser();

    $response = $this->actingAs($owner)->get('/owner/dashboard');

    $response->assertStatus(200);
    $response->assertViewIs('owner.dashboard');
    $response->assertViewHas(['ringkasan', 'pemesananTerbaru', 'perhatian', 'alatPalingSeringDisewa']);
});

// TC-OWN-10 - Akses halaman Laporan Penyewaan dan Rekap Denda
it('allows owner to view rental report and fine recap pages', function () {
    $owner = createOwnerUser();

    $reportResponse = $this->actingAs($owner)->get('/owner/laporan?periode=bulanan');
    $reportResponse->assertStatus(200);
    $reportResponse->assertViewIs('owner.laporan');

    $dendaResponse = $this->actingAs($owner)->get('/owner/laporan/denda');
    $dendaResponse->assertStatus(200);
    $dendaResponse->assertViewIs('owner.laporan-denda');
});

// TC-OWN-11 - Ekspor Laporan Penyewaan ke CSV dan PDF
it('allows owner to export rental report to csv and pdf', function () {
    $owner = createOwnerUser();

    $csvResponse = $this->actingAs($owner)->get('/owner/laporan/export-csv');
    $csvResponse->assertStatus(200);
    expect($csvResponse->headers->get('content-type'))->toContain('text/csv');

    $pdfResponse = $this->actingAs($owner)->get('/owner/laporan/export');
    $pdfResponse->assertStatus(200);
    expect($pdfResponse->headers->get('content-type'))->toContain('application/pdf');
});

// TC-OWN-14 - Akses halaman Laporan Tren Pendapatan Bulanan
it('allows owner to view monthly revenue trend report page', function () {
    $owner = createOwnerUser();

    $response = $this->actingAs($owner)->get('/owner/laporan/pendapatan?tanggal_mulai=2026-01-01&tanggal_selesai=2026-12-31');

    $response->assertStatus(200);
    $response->assertViewIs('owner.laporan-pendapatan');
    $response->assertViewHas(['ringkasan', 'grafikPendapatan', 'pendapatanBulanan']);
});

// TC-OWN-15 - Filter AJAX dinamis pada halaman Laporan Penyewaan
it('returns json payload when owner filters rental report via ajax', function () {
    $owner = createOwnerUser();

    $response = $this->actingAs($owner)
        ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
        ->get('/owner/laporan?periode=harian');

    $response->assertStatus(200);
    $response->assertJsonStructure([
        'ringkasan_html',
        'tabel_html',
        'grafikTren',
        'grafikStatus',
        'periode',
    ]);
});

// TC-OWN-16 - Hak akses Read-Only Owner pada panel Admin
it('allows owner read-only access to admin pages but blocks write actions', function () {
    $owner = createOwnerUser();

    $readResponse = $this->actingAs($owner)->get('/admin/peralatan');
    $readResponse->assertStatus(200);

    $writeResponse = $this->actingAs($owner)->post('/admin/peralatan', [
        'nama' => 'Alat Ilegal dari Owner',
    ]);
    $writeResponse->assertStatus(403);
});