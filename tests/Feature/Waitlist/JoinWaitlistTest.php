<?php

namespace Tests\Feature\Waitlist;

use App\Models\WaitlistEntry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class JoinWaitlistTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_visitor_can_join_without_an_account(): void
    {
        $this->withHeader('Accept-Language', 'fr-BE')
            ->postJson('/api/v1/waitlist', ['email' => ' Fan@Example.com '])
            ->assertStatus(202);

        $this->assertDatabaseHas('waitlist_entries', ['email' => 'fan@example.com', 'locale' => 'fr']);
    }

    public function test_joining_twice_keeps_one_entry_and_gives_the_same_answer(): void
    {
        $first = $this->postJson('/api/v1/waitlist', ['email' => 'fan@example.com']);
        $second = $this->postJson('/api/v1/waitlist', ['email' => 'FAN@example.com']);

        $second->assertStatus($first->getStatusCode());
        $this->assertSame($first->getContent(), $second->getContent());
        $this->assertSame(1, WaitlistEntry::count());
    }

    #[DataProvider('invalidEmails')]
    public function test_an_invalid_address_is_refused(mixed $email): void
    {
        $this->postJson('/api/v1/waitlist', ['email' => $email])
            ->assertStatus(422)
            ->assertJsonValidationErrors('email');

        $this->assertDatabaseEmpty('waitlist_entries');
    }

    /**
     * @return array<string, array{mixed}>
     */
    public static function invalidEmails(): array
    {
        return [
            'missing' => [null],
            'not an address' => ['fan'],
            'a list' => [['fan@example.com']],
            'too long' => [str_repeat('a', 250).'@example.com'],
        ];
    }

    public function test_repeated_calls_are_slowed_down(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->postJson('/api/v1/waitlist', ['email' => "fan{$i}@example.com"])->assertStatus(202);
        }

        $this->postJson('/api/v1/waitlist', ['email' => 'fan10@example.com'])->assertStatus(429);
    }

    public function test_calls_made_by_the_app_do_not_use_up_the_limit(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->postJson('/api/v1/auth/refresh');
        }

        $this->postJson('/api/v1/waitlist', ['email' => 'fan@example.com'])->assertStatus(202);
    }

    public function test_the_landing_page_may_call_it_from_another_domain(): void
    {
        $this->withHeaders(['Origin' => 'https://example.com', 'Access-Control-Request-Method' => 'POST'])
            ->options('/api/v1/waitlist')
            ->assertHeader('Access-Control-Allow-Origin', '*');
    }
}
