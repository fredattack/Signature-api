<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EmailTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_tells_whether_an_address_has_an_account(): void
    {
        User::create(['email' => 'fan@example.com']);

        $this->postJson('/api/v1/auth/email', ['email' => ' Fan@Example.com '])
            ->assertOk()
            ->assertExactJson(['data' => ['known' => true]]);
        $this->postJson('/api/v1/auth/email', ['email' => 'new@example.com'])
            ->assertOk()
            ->assertExactJson(['data' => ['known' => false]]);
    }

    public function test_an_address_is_needed(): void
    {
        $this->postJson('/api/v1/auth/email', ['email' => 'nonsense'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('email');
    }

    public function test_many_addresses_cannot_be_tried(): void
    {
        foreach (range(1, 10) as $number) {
            $this->postJson('/api/v1/auth/email', ['email' => "fan{$number}@example.com"])->assertOk();
        }

        $this->postJson('/api/v1/auth/email', ['email' => 'fan11@example.com'])->assertTooManyRequests();
    }
}
