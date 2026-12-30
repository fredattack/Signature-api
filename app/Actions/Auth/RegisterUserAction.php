<?php

namespace App\Actions\Auth;

use App\Models\User;
use App\Services\JwtService;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class RegisterUserAction
{
    public function __construct(
        private readonly JwtService $jwtService
    ) {}

    /**
     * Register a new user and return tokens
     *
     * @param  array{email: string, password: string, first_name?: string, last_name?: string}  $data
     * @return array{user: User, access_token: string, refresh_token: string, expires_in: int}
     */
    public function execute(array $data): array
    {
        $user = User::create([
            'id' => Str::uuid(),
            'email' => $data['email'],
            'password_hash' => Hash::make($data['password']),
            'first_name' => $data['first_name'] ?? null,
            'last_name' => $data['last_name'] ?? null,
            'is_premium' => false,
            'mfa_enabled' => false,
            'locale' => app()->getLocale(),
            'timezone' => 'UTC',
        ]);

        return $this->jwtService->openSession($user);
    }
}
