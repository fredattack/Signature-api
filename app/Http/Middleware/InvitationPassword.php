<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

class InvitationPassword
{
    private const WRONG_TRIES_PER_MINUTE = 5;

    /**
     * Let in whoever knows the password. Only wrong ones are counted.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $password = config('invitations.password');

        abort_unless(is_string($password) && $password !== '', 404);

        $key = 'invitations:'.$request->ip();

        if (RateLimiter::tooManyAttempts($key, self::WRONG_TRIES_PER_MINUTE)) {
            return response()->json(['message' => 'Too many attempts.'], 429)
                ->header('Retry-After', (string) RateLimiter::availableIn($key));
        }

        if (! hash_equals($password, (string) $request->bearerToken())) {
            RateLimiter::hit($key);

            return response()->json(['message' => 'Wrong password.'], 401);
        }

        return $next($request);
    }
}
