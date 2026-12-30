<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Services\JwtService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use OTPHP\TOTP;
use Tests\TestCase;

class AccountTest extends TestCase
{
    use RefreshDatabase;

    public function test_me_returns_the_authenticated_user(): void
    {
        $user = User::factory()->create();

        $this->withToken(app(JwtService::class)->generateAccessToken($user))
            ->getJson('/api/v1/me')
            ->assertOk()
            ->assertJsonPath('data.email', $user->email);
    }

    public function test_deleting_the_account_leaves_nothing_behind(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        app(JwtService::class)->generateRefreshToken($user);
        $this->withToken(app(JwtService::class)->generateAccessToken($user))
            ->postJson('/api/v1/signatures', ['client_id' => 'sig_1', 'image' => UploadedFile::fake()->image('a.jpg')])
            ->assertCreated();

        $this->deleteJson('/api/v1/me', ['password' => 'password'])->assertOk();

        foreach (['users', 'sessions', 'signatures'] as $table) {
            $this->assertDatabaseEmpty($table);
        }
        $this->assertSame([], Storage::allFiles());
        $this->postJson('/api/v1/auth/register', ['email' => $user->email, 'password' => 'Password123!'])
            ->assertCreated();
    }

    public function test_deleting_the_account_requires_the_password(): void
    {
        $user = User::factory()->create();

        $this->withToken(app(JwtService::class)->generateAccessToken($user))
            ->deleteJson('/api/v1/me', ['password' => 'wrong'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['password']);

        $this->assertModelExists($user);
    }

    public function test_login_requires_the_mfa_code_once_enabled(): void
    {
        $user = User::factory()->create(['mfa_enabled' => true, 'mfa_secret' => 'JBSWY3DPEHPK3PXP']);
        $credentials = ['email' => strtoupper($user->email), 'password' => 'password'];

        $this->postJson('/api/v1/auth/login', $credentials)
            ->assertStatus(422)
            ->assertJsonValidationErrors(['mfa_code']);
        $this->postJson('/api/v1/auth/login', [...$credentials, 'mfa_code' => TOTP::createFromSecret('JBSWY3DPEHPK3PXP')->now()])
            ->assertOk();
    }

    public function test_repeated_wrong_passwords_are_slowed_down(): void
    {
        $user = User::factory()->create();

        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => 'wrong'])->assertStatus(422);
        }

        $this->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => 'password'])->assertStatus(429);
    }
}
