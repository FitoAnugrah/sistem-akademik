<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;

beforeEach(function () {
    RateLimiter::clear('reset-password|127.0.0.1');
});

test('user can reset password with valid token', function () {
    $user = User::create([
        'name' => 'Budi Santoso',
        'email' => 'budi@academic.ac.id',
        'password' => Hash::make('old-password-123'),
        'status' => 'active',
    ]);

    $token = Password::broker()->createToken($user);

    $response = $this->postJson('/api/v1/auth/reset-password', [
        'token' => $token,
        'email' => 'budi@academic.ac.id',
        'password' => 'new-secure-password-456',
        'password_confirmation' => 'new-secure-password-456',
    ]);

    $response->assertOk()
        ->assertJson([
            'success' => true,
        ]);

    $user->refresh();
    $this->assertTrue(Hash::check('new-secure-password-456', $user->password));
});

test('reset password fails with invalid token', function () {
    User::create([
        'name' => 'Budi Santoso',
        'email' => 'budi@academic.ac.id',
        'password' => Hash::make('old-password-123'),
        'status' => 'active',
    ]);

    $response = $this->postJson('/api/v1/auth/reset-password', [
        'token' => 'invalid-token-12345',
        'email' => 'budi@academic.ac.id',
        'password' => 'new-secure-password-456',
        'password_confirmation' => 'new-secure-password-456',
    ]);

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['email']);
});

test('reset password validates password confirmation and minimum length', function () {
    $response = $this->postJson('/api/v1/auth/reset-password', [
        'token' => 'some-token',
        'email' => 'budi@academic.ac.id',
        'password' => 'short',
        'password_confirmation' => 'mismatch',
    ]);

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['password']);
});
