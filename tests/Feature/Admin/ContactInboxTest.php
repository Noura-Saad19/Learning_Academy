<?php

namespace Tests\Feature\Admin;

use App\Mail\ContactReplyMail;
use App\Models\Admin;
use App\Models\Message;
use App\Models\MessageReply;
use App\Models\Student;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/**
 * The contact form's inbox: the academy answers a message and the answer reaches
 * the sender by email, the whole exchange stays readable, and a send that failed
 * is visible rather than swallowed.
 */
class ContactInboxTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_reply_goes_to_the_address_on_the_message_and_is_kept(): void
    {
        Mail::fake();
        Notification::fake();

        $message = $this->contactMessage(['email' => 'visitor@example.test', 'name' => 'A Visitor']);
        $this->admin();

        $this->post(route('admin.inbox.reply', $message->id), [
            'body' => 'Thank you for writing. The course starts on the fifth.',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $reply = MessageReply::firstOrFail();
        $this->assertSame($message->id, $reply->message_id);
        $this->assertSame('visitor@example.test', $reply->sent_to);
        $this->assertNotNull($reply->sent_at);
        $this->assertNull($reply->failed_at);
        $this->assertTrue($reply->sent());

        Mail::assertSent(ContactReplyMail::class, function ($mail) use ($message) {
            return $mail->hasTo('visitor@example.test')
                && $mail->message->id === $message->id;
        });

        // The visitor has no account, so there is nobody to notify in the app.
        Notification::assertNothingSent();
        $this->assertSame(0, \DB::table('notifications')->count());
    }

    public function test_an_address_that_belongs_to_a_student_is_still_only_an_address(): void
    {
        Mail::fake();
        Notification::fake();

        // A student with that address exists. That proves the account holds the
        // address; it does not prove the person who filled the form is that
        // student, and anybody can type it.
        $student = Student::create([
            'name' => 'Mona Ibrahim',
            'email' => 'mona@example.test',
            'speciality' => 'Backend',
            'password' => Hash::make('midnight-academy-472'),
            'email_verified_at' => now(),
        ]);
        $message = $this->contactMessage(['email' => 'mona@example.test']);
        $this->admin();

        $this->post(route('admin.inbox.reply', $message->id), [
            'body' => 'Your place is confirmed.',
        ])->assertSessionHasNoErrors();

        // The email goes to the address that was typed, and it is the only copy:
        // nothing is written into the student's own inbox on the strength of it.
        Mail::assertSent(ContactReplyMail::class, fn ($mail) => $mail->hasTo('mona@example.test'));
        Notification::assertNothingSent();
    }

    public function test_the_message_is_not_attached_to_an_account_and_says_the_address_is_unverified(): void
    {
        Mail::fake();

        Student::create([
            'name' => 'Mona Ibrahim',
            'email' => 'mona@example.test',
            'speciality' => 'Backend',
            'password' => Hash::make('midnight-academy-472'),
            'email_verified_at' => now(),
        ]);
        $message = $this->contactMessage(['email' => 'mona@example.test']);
        $this->admin();

        $page = $this->get(route('admin.inbox.show', $message->id));

        $page->assertOk();
        $page->assertSee('typed into the contact form');
        $page->assertDontSee('belongs to a student');
        // No link into the student's own page, because there is no proof it is theirs.
        $page->assertDontSee(route('admin.students.showCourses', 1));
    }

    public function test_a_sent_reply_says_the_mail_server_took_it_not_that_it_arrived(): void
    {
        Mail::fake();

        $message = $this->contactMessage(['email' => 'visitor@example.test']);
        $this->admin();

        $this->post(route('admin.inbox.reply', $message->id), ['body' => 'Here is the answer.'])
            ->assertSessionHasNoErrors();

        $page = $this->get(route('admin.inbox.show', $message->id));

        $page->assertSee('Handed to the mail server');
        $page->assertSee('does not mean it arrived');
    }

    public function test_a_failed_send_is_recorded_and_shown_to_the_admin(): void
    {
        Notification::fake();

        $message = $this->contactMessage(['email' => 'wrong@example.test']);
        $this->admin();

        // The transport refuses: the row must stay, marked, with the reason.
        Mail::shouldReceive('to->send')->andThrow(new \RuntimeException('mailbox unavailable'));

        $this->from(route('admin.inbox.show', $message->id))
            ->post(route('admin.inbox.reply', $message->id), ['body' => 'Trying to answer.'])
            ->assertSessionHasErrors('reply');

        $reply = MessageReply::firstOrFail();
        $this->assertNull($reply->sent_at);
        $this->assertNotNull($reply->failed_at);
        $this->assertStringContainsString('mailbox unavailable', (string) $reply->error);
        $this->assertTrue($reply->failed());
    }

    public function test_the_same_thread_keeps_every_reply_in_order(): void
    {
        Mail::fake();
        Notification::fake();

        $message = $this->contactMessage(['email' => 'visitor@example.test']);
        $this->admin();

        $this->post(route('admin.inbox.reply', $message->id), ['body' => 'The first answer.'])->assertSessionHasNoErrors();
        $this->post(route('admin.inbox.reply', $message->id), ['body' => 'And a second one.'])->assertSessionHasNoErrors();

        $bodies = MessageReply::orderBy('id')->pluck('body')->all();
        $this->assertSame(['The first answer.', 'And a second one.'], $bodies);
        $this->assertTrue($message->fresh()->isAnswered());
    }

    public function test_a_reply_needs_words(): void
    {
        Mail::fake();
        Notification::fake();

        $message = $this->contactMessage();
        $this->admin();

        $this->from(route('admin.inbox.show', $message->id))
            ->post(route('admin.inbox.reply', $message->id), ['body' => ''])
            ->assertSessionHasErrors('body');

        $this->assertSame(0, MessageReply::count());
        Mail::assertNothingSent();
    }

    public function test_the_inbox_lists_the_messages_and_says_which_are_answered(): void
    {
        Mail::fake();
        Notification::fake();

        $waiting = $this->contactMessage(['email' => 'waiting@example.test', 'name' => 'Waiting Visitor']);
        $answered = $this->contactMessage(['email' => 'answered@example.test', 'name' => 'Answered Visitor', 'subject' => 'An old question']);
        $this->admin();

        $this->post(route('admin.inbox.reply', $answered->id), ['body' => 'Here is the answer.'])->assertSessionHasNoErrors();

        $this->get(route('admin.inbox.index'))
            ->assertOk()
            ->assertSee('Waiting Visitor')
            ->assertSee('Answered Visitor')
            ->assertSee(__('admin.inbox.waiting'))
            ->assertSee(__('admin.inbox.answered'))
            ->assertDontSee('admin.inbox.');

        // The filter keeps only what nobody has answered yet.
        $this->get(route('admin.inbox.index', ['filter' => 'unanswered']))
            ->assertOk()
            ->assertSee('Waiting Visitor')
            ->assertDontSee('Answered Visitor');
    }

    public function test_the_message_page_shows_the_whole_thread_in_both_languages(): void
    {
        Mail::fake();
        Notification::fake();

        $message = $this->contactMessage(['email' => 'thread@example.test', 'name' => 'Thread Visitor', 'message' => 'The first thing they wrote.']);
        $this->admin();

        $this->post(route('admin.inbox.reply', $message->id), ['body' => 'The answer to the first thing.'])->assertSessionHasNoErrors();
        $this->contactMessage(['email' => 'thread@example.test', 'name' => 'Thread Visitor', 'subject' => 'A second question', 'message' => 'And a second thing.']);

        $this->get(route('admin.inbox.show', $message->id))
            ->assertOk()
            ->assertSee('The first thing they wrote.')
            ->assertSee('The answer to the first thing.')
            ->assertSee('And a second thing.')
            ->assertSee('typed into the contact form');

        $this->withLocale('ar')->get(route('admin.inbox.show', $message->id))
            ->assertOk()
            ->assertSee('الوارد', false)
            ->assertDontSee('admin.inbox.');
    }

    private function contactMessage(array $attributes = []): Message
    {
        return Message::create(array_merge([
            'name' => 'A Visitor',
            'email' => 'visitor@example.test',
            'subject' => 'A question about the course',
            'message' => 'When does it start?',
        ], $attributes));
    }

    private function admin(): Admin
    {
        $admin = Admin::factory()->create();
        $this->actingAs($admin, 'admin');

        return $admin;
    }
    public function test_the_inbox_page_names_the_admin_who_replied(): void
    {
        Mail::fake();
        Notification::fake();

        $admin = $this->admin();
        $message = $this->contactMessage();

        $this->post(route('admin.inbox.reply', $message->id), ['body' => 'It starts in March.'])
            ->assertSessionHasNoErrors();

        // The reply block names the admin inside its own element; the inbox
        // header prints the signed-in admin's username too, so the assertion
        // is on the markup only that block emits.
        $this->get(route('admin.inbox.show', $message->id))
            ->assertOk()
            ->assertSee('<bdi>'.$admin->username.'</bdi>', false);
    }

}
