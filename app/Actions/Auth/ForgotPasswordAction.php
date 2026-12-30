<?php

namespace App\Actions\Auth;

use App\Mail\PasswordResetCodeMail;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;

class ForgotPasswordAction
{
    /** No letter or digit that can be mistaken for another one */
    private const ALPHABET = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';

    private const CODE_LENGTH = 8;

    /**
     * Send a code to reset the password
     *
     * The answer is the same for an unknown address, so that nobody can
     * find out who has an account.
     *
     * @param  array{email: string}  $data
     * @return array{message: string}
     */
    public function execute(array $data): array
    {
        if (User::where('email', $data['email'])->exists()) {
            $code = $this->createCode();

            DB::table('password_reset_tokens')->updateOrInsert(
                ['email' => $data['email']],
                ['token' => Hash::make($code), 'created_at' => now()]
            );

            Mail::to($data['email'])->locale(app()->getLocale())->send(new PasswordResetCodeMail($code));
        }

        return [
            'message' => 'If an account exists for this address, a code has been sent to it.',
        ];
    }

    private function createCode(): string
    {
        $code = '';
        for ($i = 0; $i < self::CODE_LENGTH; $i++) {
            $code .= self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)];
        }

        return $code;
    }
}
