<?php

namespace Tests\Feature;

use App\Mail\ContactAutoReplyMail;
use App\Mail\NewContactMessageMail;
use App\Models\Admin;
use App\Models\Message;
use App\Notifications\NewContactMessage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class ContactAutoReplyTest extends TestCase
{
    use RefreshDatabase;

    private function newMessage(array $attrs = []): Message
    {
        return Message::create(array_merge([
            'name' => 'Jane Visitor',
            'email' => 'jane@example.com',
            'subject' => 'ESIA enquiry',
            'message' => 'I would like to discuss an ESIA for our coastal project.',
            'status' => Message::STATUS_UNREAD,
        ], $attrs));
    }

    public function test_message_gets_a_unique_reference_number(): void
    {
        $a = $this->newMessage();
        $b = $this->newMessage(['email' => 'other@example.com']);

        $this->assertMatchesRegularExpression('/^EQ-\d{8}-\d{6}$/', $a->reference);
        $this->assertSame(
            'EQ-'.$a->created_at->format('Ymd').'-'.str_pad((string) $a->id, 6, '0', STR_PAD_LEFT),
            $a->reference
        );
        $this->assertNotSame($a->reference, $b->reference);
    }

    public function test_auto_reply_is_queued_to_the_visitor(): void
    {
        Mail::fake();
        $message = $this->newMessage();

        Mail::to($message->email)->send(new ContactAutoReplyMail($message));

        // ContactAutoReplyMail is a ShouldQueue mailable, so it must be QUEUED
        // (not sent inline) — the visitor's request never waits on SMTP.
        Mail::assertQueued(ContactAutoReplyMail::class, fn ($mail) => $mail->hasTo('jane@example.com'));
    }

    public function test_auto_reply_renders_in_both_locales_with_required_content(): void
    {
        $message = $this->newMessage();

        app()->setLocale('en');
        $en = (new ContactAutoReplyMail($message))->render();
        $this->assertStringContainsString($message->reference, $en);          // reference number
        $this->assertStringContainsString('Thank you for reaching out', $en); // thanks + confirmation
        $this->assertStringContainsString('one business day', $en);           // response-time estimate
        $this->assertStringContainsString('Team', $en);                       // company signature

        app()->setLocale('id');
        $id = (new ContactAutoReplyMail($message))->render();
        $this->assertStringContainsString($message->reference, $id);
        $this->assertStringContainsString('Terima kasih telah menghubungi', $id);
        $this->assertStringContainsString('satu hari kerja', $id);

        app()->setLocale('en');
    }

    public function test_contact_submission_notifies_admin_and_auto_replies_to_visitor(): void
    {
        $admin = Admin::factory()->create(['status' => 'active']);

        // Make Turnstile pass without a real Cloudflare call.
        config(['services.turnstile.secret_key' => 'test-secret']);
        Http::fake(['*siteverify*' => Http::response(['success' => true])]);

        Mail::fake();
        Notification::fake();

        $this->post('/contact', [
            'name' => 'Jane Visitor',
            'email' => 'jane@example.com',
            'subject' => 'ESIA enquiry',
            'message' => 'I would like to discuss an ESIA for our coastal project.',
            'cf-turnstile-response' => 'dummy-token',
        ])->assertRedirect()->assertSessionHas('success');

        $message = Message::where('email', 'jane@example.com')->firstOrFail();
        $this->assertMatchesRegularExpression('/^EQ-\d{8}-\d{6}$/', $message->reference);

        // 1) Admin notification (office email + in-app bell) still fires.
        Mail::assertQueued(NewContactMessageMail::class);
        Notification::assertSentTo($admin, NewContactMessage::class);

        // 2) Visitor auto-reply queued in the active locale.
        Mail::assertQueued(
            ContactAutoReplyMail::class,
            fn ($mail) => $mail->hasTo('jane@example.com') && $mail->locale === 'en'
        );
    }
}
