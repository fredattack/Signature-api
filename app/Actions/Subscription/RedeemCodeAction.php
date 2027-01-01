<?php

namespace App\Actions\Subscription;

use App\Models\InvitationCode;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class RedeemCodeAction
{
    public function __construct(private readonly CheckPremiumAccessAction $plus) {}

    /**
     * Open one month of signIdol+ with a code. Each code works once.
     *
     * @return string|null why it was refused
     */
    public function execute(User $user, string $value): ?string
    {
        return DB::transaction(function () use ($user, $value): ?string {
            // Two phones on one account wait for each other, as do two accounts on one code
            $user->setRawAttributes(User::lockForUpdate()->findOrFail($user->id)->getAttributes(), true);
            $code = InvitationCode::where('code', $value)->lockForUpdate()->first();

            if (! $code) {
                return 'code_unknown';
            }

            $hasPlus = $this->plus->execute($user);

            if ($code->redeemed_at) {
                // The answer may have been lost on its way: the same fan tries again
                return $hasPlus && $code->redeemed_by === $user->id ? null : 'code_used';
            }

            // Kept for someone else, rather than lost
            if ($hasPlus) {
                return 'already_plus';
            }

            $code->update([
                'used_at' => $code->used_at ?? now(),
                'redeemed_at' => now(),
                'redeemed_by' => $user->id,
            ]);
            $user->update(['is_premium' => true, 'premium_expires_at' => now()->addMonthNoOverflow()]);

            return null;
        });
    }
}
