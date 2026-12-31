<?php

namespace Tests\Feature\Auth;

use App\Mail\PasswordResetCodeMail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Tests\TestCase;

class ForgotPasswordTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_request_password_reset_link(): void
    {
        $user = User::create([
            'id' => Str::uuid(),
            'email' => 'test@example.com',
            'password_hash' => Hash::make('Password123!'),
        ]);

        Mail::fake();

        $response = $this->postJson('/api/v1/auth/forgot-password', [
            'email' => $user->email,
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'message' => 'If an account exists for this address, a code has been sent to it.',
            ]);

        Mail::assertSent(PasswordResetCodeMail::class, fn ($mail) => $mail->hasTo($user->email)
            && Hash::check($mail->code, DB::table('password_reset_tokens')->value('token')));

        // Verify token was created
        $this->assertDatabaseHas('password_reset_tokens', [
            'email' => $user->email,
        ]);
    }

    public function test_the_answer_does_not_tell_whether_an_account_exists(): void
    {
        Mail::fake();

        $this->postJson('/api/v1/auth/forgot-password', ['email' => 'nonexistent@example.com'])
            ->assertOk()
            ->assertJson(['message' => 'If an account exists for this address, a code has been sent to it.']);

        Mail::assertNothingSent();
        $this->assertDatabaseEmpty('password_reset_tokens');
    }

    public function test_the_mail_is_written_in_the_language_of_the_phone(): void
    {
        $user = User::factory()->create();
        Mail::fake();

        $this->withHeader('Accept-Language', 'fr-BE')
            ->postJson('/api/v1/auth/forgot-password', ['email' => $user->email])
            ->assertOk();

        Mail::assertSent(PasswordResetCodeMail::class, fn ($mail) => $mail->locale === 'fr');
    }

    public function test_the_code_is_written_in_every_language_of_the_app(): void
    {
        $subjects = [];

        foreach (['fr', 'en', 'nl', 'it', 'de', 'es'] as $locale) {
            $user = User::factory()->create();
            Mail::fake();

            $this->withHeader('Accept-Language', $locale)
                ->postJson('/api/v1/auth/forgot-password', ['email' => $user->email])
                ->assertOk();

            Mail::assertSent(PasswordResetCodeMail::class, fn ($mail) => $mail->locale === $locale);
            $this->assertTrue(Lang::hasForLocale('password-reset.outro', $locale));
            $subjects[] = __('password-reset.subject', [], $locale);
        }

        $this->assertCount(6, array_unique($subjects));
    }

    public function test_another_language_gets_english(): void
    {
        $user = User::factory()->create();
        Mail::fake();

        $this->withHeader('Accept-Language', 'ja')
            ->postJson('/api/v1/auth/forgot-password', ['email' => $user->email])
            ->assertOk();

        Mail::assertSent(PasswordResetCodeMail::class, fn ($mail) => $mail->locale === 'en');
    }

    public function test_user_cannot_request_password_reset_with_missing_email(): void
    {
        $response = $this->postJson('/api/v1/auth/forgot-password', []);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    }

    public function test_requesting_password_reset_deletes_old_tokens(): void
    {
        $user = User::create([
            'id' => Str::uuid(),
            'email' => 'test@example.com',
            'password_hash' => Hash::make('Password123!'),
        ]);

        // Create old token
        DB::table('password_reset_tokens')->insert([
            'email' => $user->email,
            'token' => Hash::make('old-token'),
            'created_at' => now()->subHour(),
        ]);

        // Request new token
        $this->postJson('/api/v1/auth/forgot-password', [
            'email' => $user->email,
        ]);

        // Should only have one token
        $this->assertEquals(1, DB::table('password_reset_tokens')->where('email', $user->email)->count());
    }
}
