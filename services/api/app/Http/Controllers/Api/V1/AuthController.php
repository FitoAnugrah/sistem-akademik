<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Helpers\ApiResponse;
use App\Http\Requests\Auth\ForgotPasswordRequest;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    /**
     * Handle an incoming SPA authentication request using session / cookie.
     */
    public function login(LoginRequest $request): JsonResponse
    {
        $identifier = $request->getIdentifier();
        $throttleKey = Str::transliterate(Str::lower($identifier).'|'.$request->ip());

        // Check rate limiting: max 5 attempts per minute
        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            return ApiResponse::rateLimited("Terlalu banyak percobaan masuk. Coba lagi dalam {$seconds} detik.");
        }

        // Find user by email (or NIM in future phases)
        $user = User::where('email', $identifier)->first();

        if (! $user || ! Hash::check($request->string('password'), $user->password)) {
            RateLimiter::hit($throttleKey, 60);

            return ApiResponse::error('Kredensial yang Anda masukkan salah.', 422, [
                'email' => ['Kredensial yang Anda masukkan salah.'],
            ]);
        }

        // Check if user status is active
        if (! $user->isActive()) {
            return ApiResponse::forbidden('Akun Anda dinonaktifkan. Hubungi administrator.');
        }

        // Clear rate limiter on successful authentication
        RateLimiter::clear($throttleKey);

        // Update last login timestamp
        $user->forceFill([
            'last_login_at' => now(),
        ])->save();

        // Authenticate user via web session guard (HttpOnly cookie)
        Auth::guard('web')->login($user, $request->boolean('remember'));

        if ($request->hasSession()) {
            $request->session()->regenerate();
        }

        return ApiResponse::success([
            'user' => new UserResource($user->load('roles')),
        ], 'Berhasil masuk ke sistem.');
    }

    /**
     * Invalidate the current session and logout.
     */
    public function logout(Request $request): JsonResponse
    {
        Auth::guard('web')->logout();

        if ($request->hasSession()) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return ApiResponse::success(null, 'Berhasil keluar dari sistem.');
    }

    /**
     * Get the authenticated user.
     */
    public function me(Request $request): JsonResponse
    {
        $user = $request->user();

        if (! $user) {
            return ApiResponse::unauthorized();
        }

        return ApiResponse::success(
            new UserResource($user->load('roles')),
            'Data pengguna aktif.'
        );
    }

    /**
     * Send a password reset link to the given user.
     */
    public function forgotPassword(ForgotPasswordRequest $request): JsonResponse
    {
        $throttleKey = 'forgot-password|'.Str::transliterate(Str::lower($request->string('email'))).'|'.$request->ip();

        // Rate limit: max 3 requests per minute
        if (RateLimiter::tooManyAttempts($throttleKey, 3)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            return ApiResponse::rateLimited("Terlalu banyak permintaan reset kata sandi. Coba lagi dalam {$seconds} detik.");
        }

        RateLimiter::hit($throttleKey, 60);

        // Dispatch reset link via Laravel Password broker
        Password::broker()->sendResetLink($request->only('email'));

        // Always return generic success to avoid email enumeration / leakage
        return ApiResponse::success(
            null,
            'Jika email Anda terdaftar di sistem kami, tautan pemulihan kata sandi telah dikirimkan.'
        );
    }

    /**
     * Reset the user's password using the provided token.
     */
    public function resetPassword(ResetPasswordRequest $request): JsonResponse
    {
        $throttleKey = 'reset-password|'.$request->ip();

        // Rate limit: max 5 requests per minute
        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            return ApiResponse::rateLimited("Terlalu banyak percobaan reset kata sandi. Coba lagi dalam {$seconds} detik.");
        }

        $status = Password::broker()->reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password) {
                $user->forceFill([
                    'password' => Hash::make($password),
                    'remember_token' => Str::random(60),
                ])->save();

                event(new PasswordReset($user));
            }
        );

        if ($status === Password::PASSWORD_RESET) {
            RateLimiter::clear($throttleKey);

            return ApiResponse::success(
                null,
                'Kata sandi Anda berhasil diatur ulang. Silakan masuk menggunakan kata sandi baru Anda.'
            );
        }

        RateLimiter::hit($throttleKey, 60);

        return ApiResponse::error(
            __($status),
            422,
            ['email' => [__($status)]]
        );
    }
}
