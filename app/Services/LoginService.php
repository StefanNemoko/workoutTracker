<?php

namespace App\Services;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginService
{
    private const MAX_ATTEMPTS = 5;

    /**
     * Logs in and keeps the phone logged in. Attempts are limited per email address and visitor.
     *
     * @throws ValidationException when the login fails or there were too many attempts
     */
    public function attempt(string $email, string $password, string $ip): void
    {
        $rateLimitKey = 'login:'.Str::lower($email).'|'.$ip;

        if (RateLimiter::tooManyAttempts($rateLimitKey, self::MAX_ATTEMPTS)) {
            $minutes = (int) ceil(RateLimiter::availableIn($rateLimitKey) / 60);
            throw ValidationException::withMessages([
                'email' => "Too many attempts. Try again in {$minutes} ".Str::plural('minute', $minutes).'.',
            ]);
        }

        if (! Auth::attempt(['email' => $email, 'password' => $password], remember: true)) {
            RateLimiter::hit($rateLimitKey, 60);
            throw ValidationException::withMessages(['email' => 'Email or password is incorrect.']);
        }

        RateLimiter::clear($rateLimitKey);
    }
}
