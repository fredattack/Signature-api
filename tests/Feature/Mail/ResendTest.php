<?php

namespace Tests\Feature\Mail;

use App\Mail\PasswordResetCodeMail;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ResendTest extends TestCase
{
    public function test_a_code_leaves_through_resend_and_answers_go_to_the_contact_address(): void
    {
        config([
            'mail.default' => 'resend',
            'services.resend.key' => 're_test',
            'mail.from' => ['address' => 'bonjour@example.com', 'name' => 'signIdol'],
            'mail.reply_to' => ['address' => 'contact@example.com', 'name' => 'signIdol'],
        ]);

        $this->assertSame('resend', (string) Mail::mailer()->getSymfonyTransport());

        config(['mail.mailers.resend.transport' => 'array']);
        Mail::purge('resend');
        Mail::to('fan@example.com')->send(new PasswordResetCodeMail('ABC123'));

        $sent = Mail::mailer()->getSymfonyTransport()->messages()->sole()->getOriginalMessage();
        $this->assertSame('bonjour@example.com', $sent->getFrom()[0]->getAddress());
        $this->assertSame('contact@example.com', $sent->getReplyTo()[0]->getAddress());
    }
}
