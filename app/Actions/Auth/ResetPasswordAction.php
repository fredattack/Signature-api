<?php

namespace App\Actions\Auth;

use App\Models\User;
use App\Services\JwtService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class ResetPasswordAction
{
    private const VALID_MINUTES = 60;

    public function __construct(
        private readonly JwtService $jwtService
    ) {}

    /**
     * Reset the password with the code received by email
     *
     * @param  array{token: string, email: string, password: string}  $data
     * @return array{message: string}
     *
     * @throws ValidationException
     */
    public function execute(array $data): array
    {
        /** @var object{token: string, created_at: string}|null $request */
        $request = DB::table('password_reset_tokens')->where('email', $data['email'])->first();
        $user = User::where('email', $data['email'])->first();

        if (
            ! $request
            || ! $user
            || Carbon::parse($request->created_at)->addMinutes(self::VALID_MINUTES)->isPast()
            || ! Hash::check($data['token'], $request->token)
        ) {
            throw ValidationException::withMessages([
                'token' => ['This code is invalid or has expired.'],
            ]);
        }

        DB::transaction(function () use ($user, $data): void {
            $user->update(['password_hash' => Hash::make($data['password'])]);
            DB::table('password_reset_tokens')->where('email', $data['email'])->delete();
            // A stolen phone or password must not keep its access
            $this->jwtService->revokeAllUserSessions($user);
        });

        return [
            'message' => 'Password has been reset successfully.',
        ];
    }
}
