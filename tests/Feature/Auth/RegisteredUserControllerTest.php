
<?php

use App\Enums\Role;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

// TC 01 - Registrasi dengan data valid
it('registers a customer successfully with valid data', function () {
    $response = $this->post('/register', [
        'name' => 'Customer Testing',
        'email' => 'customer-register@example.test',
        'no_telepon' => '081234567890',
        'password' => 'OutgearTest123!',
        'password_confirmation' => 'OutgearTest123!',
    ]);

    $response->assertRedirect('/katalog');

    $this->assertAuthenticated();

    $user = User::where(
        'email',
        'customer-register@example.test'
    )->first();

    expect($user)->not->toBeNull();
    expect($user->isCustomer())->toBeTrue();
    expect($user->status_akun)->toBe('aktif');

    expect(
        Hash::check('OutgearTest123!', $user->password)
    )->toBeTrue();
});

// TC 02 - Registrasi dengan email yang sudah digunakan
it('rejects registration with an existing email', function () {
    User::create([
        'name' => 'Existing Customer',
        'email' => 'existing@example.test',
        'no_telepon' => '081234567891',
        'password' => 'OutgearTest123!',
        'role' => Role::Customer,
        'status_akun' => 'aktif',
    ]);

    $response = $this->post('/register', [
        'name' => 'New Customer',
        'email' => 'existing@example.test',
        'no_telepon' => '081234567892',
        'password' => 'OutgearTest123!',
        'password_confirmation' => 'OutgearTest123!',
    ]);

    $response->assertSessionHasErrors('email');

    $this->assertGuest();
});

// TC 03 - Registrasi dengan field wajib kosong
it('rejects registration when required fields are empty', function () {
    $response = $this->post('/register', [
        'name' => '',
        'email' => '',
        'no_telepon' => '',
        'password' => '',
        'password_confirmation' => '',
    ]);

    $response->assertSessionHasErrors([
        'name',
        'email',
        'no_telepon',
        'password',
    ]);

    $this->assertGuest();
});

// TC 04 - Registrasi dengan format nomor telepon tidak valid
it('rejects registration with an invalid phone number', function () {
    $response = $this->post('/register', [
        'name' => 'Customer Testing',
        'email' => 'invalid-phone@example.test',
        'no_telepon' => '123456789',
        'password' => 'OutgearTest123!',
        'password_confirmation' => 'OutgearTest123!',
    ]);

    $response->assertSessionHasErrors('no_telepon');

    $this->assertGuest();
});

// TC 05 - Registrasi dengan konfirmasi password berbeda
it('rejects registration when password confirmation does not match', function () {
    $response = $this->post('/register', [
        'name' => 'Customer Testing',
        'email' => 'mismatch@example.test',
        'no_telepon' => '081234567893',
        'password' => 'OutgearTest123!',
        'password_confirmation' => 'DifferentPassword123!',
    ]);

    $response->assertSessionHasErrors('password');

    $this->assertGuest();
});
