<?php

namespace Tests\Feature\Waitlist;

use App\Models\WaitlistEntry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Lang;
use Tests\TestCase;

class LeaveWaitlistTest extends TestCase
{
    use RefreshDatabase;

    public function test_opening_the_link_asks_first_and_removes_nothing(): void
    {
        $entry = $this->entry('fan@example.com');

        $this->get($entry->leaveUrl())->assertOk()->assertSee('Efface mon e-mail');

        $this->assertModelExists($entry);
    }

    public function test_confirming_erases_only_that_address(): void
    {
        $entry = $this->entry('fan@example.com');
        $other = $this->entry('other@example.com');

        $this->post($entry->leaveUrl())->assertOk()->assertSee('C’est fait !');

        $this->assertModelMissing($entry);
        $this->assertModelExists($other);
    }

    public function test_the_link_still_answers_once_the_address_is_gone(): void
    {
        $entry = $this->entry('fan@example.com');
        $url = $entry->leaveUrl();
        $entry->delete();

        $this->withHeader('Accept-Language', 'en')->get($url)->assertOk()->assertSee('All done!');
        $this->withHeader('Accept-Language', 'en')->post($url)->assertOk()->assertSee('All done!');
    }

    public function test_the_page_speaks_the_language_of_the_visitor(): void
    {
        foreach (['fr', 'en', 'nl', 'it', 'de', 'es'] as $locale) {
            $entry = WaitlistEntry::create(['email' => "{$locale}@example.com", 'locale' => $locale]);

            $this->assertTrue(Lang::hasForLocale('waitlist.title', $locale));
            $this->get($entry->leaveUrl())->assertOk()->assertSee(__('waitlist.title', [], $locale));
            $this->post($entry->leaveUrl())->assertOk()->assertSee(__('waitlist.left', [], $locale));
        }
    }

    public function test_the_link_of_one_address_does_not_open_another(): void
    {
        $entry = $this->entry('fan@example.com');
        $other = $this->entry('other@example.com');

        $this->post(str_replace($entry->id, $other->id, $entry->leaveUrl()))->assertForbidden();
        $this->post("/waitlist/{$other->id}/leave")->assertForbidden();

        $this->assertModelExists($other);
    }

    private function entry(string $email): WaitlistEntry
    {
        return WaitlistEntry::create(['email' => $email, 'locale' => 'fr']);
    }
}
