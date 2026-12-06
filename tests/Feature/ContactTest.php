<?php

namespace Tests\Feature;

use App\Mail\ContactMail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ContactTest extends TestCase
{
    use RefreshDatabase;

    private array $form = [
        'name' => 'Ada Lovelace',
        'email' => 'ada@example.com',
        'message' => 'Hello there, this is a long enough message.',
        'cf-turnstile-response' => 'token',
    ];

    public function test_sends_only_to_owner_when_captcha_passes(): void
    {
        Mail::fake();
        Http::fake(['challenges.cloudflare.com/*' => Http::response(['success' => true])]);

        $this->post('/contact', $this->form)->assertSessionHas('message_sent');

        Mail::assertSent(ContactMail::class, 1);
        Mail::assertSentCount(1); // no auto-reply to the visitor
    }

    public function test_rejects_failed_captcha(): void
    {
        Mail::fake();
        Http::fake(['challenges.cloudflare.com/*' => Http::response(['success' => false])]);

        $this->post('/contact', $this->form)->assertSessionHasErrors('cf-turnstile-response');

        Mail::assertNothingSent();
    }

    public function test_requires_captcha_token(): void
    {
        Mail::fake();

        $this->post('/contact', array_diff_key($this->form, ['cf-turnstile-response' => 1]))
            ->assertSessionHasErrors('cf-turnstile-response');

        Mail::assertNothingSent();
    }
}
