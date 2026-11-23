<?php

use App\Models\User;

it('renders pages with the Indonesian language attribute', function () {
    $response = $this->get(route('login'));

    $response->assertOk()->assertSee('<html lang="id"', false);
});

it('shows a failed login message in Indonesian', function () {
    $user = User::factory()->create();

    $response = $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'wrong-password',
    ]);

    $response->assertSessionHasErrors(['email' => 'Email atau kata sandi salah.']);
});

it('shows validation messages with Indonesian attribute names', function () {
    $response = $this->post(route('register.store'), [
        'name' => '',
        'email' => 'bukan-email',
        'password' => 'rahasia-panjang-123',
        'password_confirmation' => 'tidak-sama-123',
    ]);

    $response->assertSessionHasErrors([
        'name' => 'Kolom nama wajib diisi.',
        'email' => 'Kolom email harus berupa alamat email yang valid.',
        'password' => 'Konfirmasi kata sandi tidak cocok.',
    ]);
});
