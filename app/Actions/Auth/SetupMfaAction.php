<?php

namespace App\Actions\Auth;

use App\Models\User;
use chillerlan\QRCode\QRCode;
use Illuminate\Validation\ValidationException;
use OTPHP\TOTP;

class SetupMfaAction
{
    /**
     * Setup MFA for user (generate secret and QR code)
     *
     * @return array{secret: string, qr_code: string}
     */
    public function execute(User $user): array
    {

        // A new secret would lock out the authenticator already in use
        if ($user->mfa_enabled) {
            throw ValidationException::withMessages([
                'mfa' => ['MFA is already enabled for this user.'],
            ]);
        }

        // Generate TOTP secret
        $totp = TOTP::generate();
        $totp->setLabel($user->email ?: 'user');
        $totp->setIssuer(config('app.name') ?: 'SignatureApp');

        $secret = $totp->getSecret();

        // Save secret (not enabled yet)
        $user->update([
            'mfa_secret' => $secret,
        ]);

        // Generate QR Code
        $provisioningUri = $totp->getProvisioningUri();
        $qrCode = (new QRCode)->render($provisioningUri);

        return [
            'secret' => $secret,
            'qr_code' => $qrCode,
        ];
    }
}
