<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;

beforeEach(function () {
    RateLimiter::clear('forgot-password|registered@academic.ac.id|127.0.0.1');
    RateLimiter::clear('forgot-password|unregistered@academic.ac.id|127.0.0.1');
});

test('forgot password endpoint accepts valid registered email', function () {
    User::create([
        'name' => 'Budi Santoso',
        'email' => 'registered@academic.ac.id',
        'password' => Hash::make('password123'),
        'status' => 'active',
    ]);

    $response = $this->postJson('/api/v1/auth/forgot-password', [
        'email' => 'registered@academic.ac.id',
    ]);

    $response->assertOk()
        ->assertJson([
            'success' => true,
            'message' => 'Jika email Anda terdaftar di sistem kami, tautan pemulihan kata sandi telah dikirimkan.',
        ]);
});

test('forgot password endpoint returns identical response for unregistered email without leaking user existence', function () {
    $response = $this->postJson('/api/v1/auth/forgot-password', [
        'email' => 'unregistered@academic.ac.id',
    ]);

    $response->assertOk()
        ->assertJson([
            'success' => true,
            'message' => 'Jika email Anda terdaftar di sistem kami, tautan pemulihan kata sandi telah dikirimkan.',
        ]);
});

test('forgot password endpoint validates email format', function () {
    $response = $this->postJson('/api/v1/auth/forgot-password', [
        'email' => 'not-an-email',
    ]);

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['email']);
});

test('forgot password endpoint rate limits after 3 requests', function () {
    for ($i = 0; $i < 3; $i++) {
        $this->postJson('/api/v1/auth/forgot-password', [
            'email' => 'registered@academic.ac.id',
        ]);
    }

    $response = $this->postJson('/api/v1/auth/forgot-password', [
        'email' => 'registered@academic.ac.id',
    ]);

    $response->assertStatus(429);
});
