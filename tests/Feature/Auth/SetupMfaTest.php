<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Services\JwtService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class SetupMfaTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_setup_mfa(): void
    {
        $user = User::create([
            'id' => Str::uuid(),
            'email' => 'test@example.com',
            'password_hash' => Hash::make('Password123!'),
        ]);

        $jwtService = app(JwtService::class);
        $accessToken = $jwtService->generateAccessToken($user);

        $response = $this->withHeader('Authorization', 'Bearer '.$accessToken)
            ->postJson('/api/v1/auth/mfa/setup', [
            ]);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    'secret',
                    'qr_code',
                ],
            ]);

        // Verify secret was saved
        $user->refresh();
        $this->assertNotNull($user->mfa_secret);
        $this->assertFalse($user->mfa_enabled); // Not enabled yet
    }

    public function test_user_cannot_setup_mfa_without_authentication(): void
    {
        $user = User::create([
            'id' => Str::uuid(),
            'email' => 'test@example.com',
            'password_hash' => Hash::make('Password123!'),
        ]);

        $response = $this->postJson('/api/v1/auth/mfa/setup', [
        ]);

        $response->assertStatus(401);
    }

    public function test_setup_always_concerns_the_authenticated_user(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();

        $this->withToken(app(JwtService::class)->generateAccessToken($user))
            ->postJson('/api/v1/auth/mfa/setup', ['user_id' => $other->id])
            ->assertOk();

        $this->assertNotNull($user->refresh()->mfa_secret);
        $this->assertNull($other->refresh()->mfa_secret);
    }

    public function test_user_cannot_replace_the_secret_while_mfa_is_enabled(): void
    {
        $user = User::factory()->create(['mfa_enabled' => true, 'mfa_secret' => 'JBSWY3DPEHPK3PXP']);

        $this->withToken(app(JwtService::class)->generateAccessToken($user))
            ->postJson('/api/v1/auth/mfa/setup')
            ->assertStatus(422)
            ->assertJsonValidationErrors(['mfa']);
    }
}
