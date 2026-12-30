<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Services\JwtService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use OTPHP\TOTP;
use Tests\TestCase;

class DisableMfaTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_disable_mfa(): void
    {
        $user = User::create([
            'id' => Str::uuid(),
            'email' => 'test@example.com',
            'password_hash' => Hash::make('Password123!'),
            'mfa_enabled' => true,
            'mfa_secret' => 'JBSWY3DPEHPK3PXP',
        ]);

        $jwtService = app(JwtService::class);
        $accessToken = $jwtService->generateAccessToken($user);

        $response = $this->withHeader('Authorization', 'Bearer '.$accessToken)
            ->postJson('/api/v1/auth/mfa/disable', [
                'code' => TOTP::createFromSecret('JBSWY3DPEHPK3PXP')->now(),
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'message' => 'MFA has been disabled successfully.',
            ]);

        // Verify MFA was disabled
        $user->refresh();
        $this->assertFalse($user->mfa_enabled);
        $this->assertNull($user->mfa_secret);
    }

    public function test_user_cannot_disable_mfa_when_not_enabled(): void
    {
        $user = User::create([
            'id' => Str::uuid(),
            'email' => 'test@example.com',
            'password_hash' => Hash::make('Password123!'),
            'mfa_enabled' => false,
        ]);

        $jwtService = app(JwtService::class);
        $accessToken = $jwtService->generateAccessToken($user);

        $response = $this->withHeader('Authorization', 'Bearer '.$accessToken)
            ->postJson('/api/v1/auth/mfa/disable', [
                'code' => TOTP::createFromSecret('JBSWY3DPEHPK3PXP')->now(),
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['mfa']);
    }

    public function test_user_cannot_disable_mfa_without_authentication(): void
    {
        $user = User::create([
            'id' => Str::uuid(),
            'email' => 'test@example.com',
            'password_hash' => Hash::make('Password123!'),
            'mfa_enabled' => true,
            'mfa_secret' => 'JBSWY3DPEHPK3PXP',
        ]);

        $response = $this->postJson('/api/v1/auth/mfa/disable', [
            'code' => TOTP::createFromSecret('JBSWY3DPEHPK3PXP')->now(),
        ]);

        $response->assertStatus(401);
    }

    public function test_user_cannot_disable_mfa_with_a_wrong_code(): void
    {
        $user = User::factory()->create(['mfa_enabled' => true, 'mfa_secret' => 'JBSWY3DPEHPK3PXP']);

        $this->withToken(app(JwtService::class)->generateAccessToken($user))
            ->postJson('/api/v1/auth/mfa/disable', ['code' => 'abcdef'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['code']);

        $this->assertTrue($user->refresh()->mfa_enabled);
    }
}
