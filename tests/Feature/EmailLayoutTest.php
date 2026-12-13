<?php

namespace Tests\Feature;

use App\Mail\CourseAnnouncement;
use App\Mail\EnrollmentSubmitted;
use App\Mail\StudentResetPassword;
use App\Mail\StudentVerifyEmail;
use App\Mail\TrainerResetPasswordLink;
use App\Models\Course;
use App\Notifications\EnrollmentDecided;
use App\Notifications\EnrollmentRequested;
use App\Models\Setting;
use App\Models\Student;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Every message the academy sends is drawn from one shared layout, so these
 * tests are about the layout as much as about the messages: the language and
 * direction, the identity and the contact details, and the link.
 */
class EmailLayoutTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedSiteWideContent();
    }

    public function test_every_message_is_written_in_the_readers_language_and_direction(): void
    {
        foreach (['en', 'ar'] as $locale) {
            $direction = $locale === 'ar' ? 'rtl' : 'ltr';
            $side = $locale === 'ar' ? 'right' : 'left';

            foreach ($this->messages($locale) as $name => $message) {
                $html = $message['mailable']->render();

                $this->assertStringContainsString(
                    '<html lang="'.$locale.'" dir="'.$direction.'">',
                    $html,
                    $name.' should be marked as '.$locale.' '.$direction
                );

                $this->assertStringContainsString(
                    'text-align: '.$side.';">',
                    $html,
                    $name.' should align its text to the '.$side.' side'
                );
            }
        }
    }

    public function test_every_message_carries_the_academy_identity_and_its_contact_details(): void
    {
        $settings = Setting::first();

        foreach (['en', 'ar'] as $locale) {
            foreach ($this->messages($locale) as $name => $message) {
                $html = $message['mailable']->render();

                // No logo of the academy's own has been uploaded, so the
                // masthead carries its name instead of the theme's wordmark.
                $this->assertStringContainsString($settings->name, $html, $name.' should carry the academy name');
                $this->assertStringNotContainsString(
                    '/uploads/settings/'.Setting::SHIPPED_LOGO,
                    $html,
                    $name.' should not print the mark the theme ships with'
                );

                // The same contact details the site footer shows.
                $this->assertStringContainsString($settings->address, $html, $name.' should carry the address');
                $this->assertStringContainsString($settings->phone, $html, $name.' should carry the phone number');
                $this->assertStringContainsString($settings->email, $html, $name.' should carry the email address');

                // And one line saying why it arrived.
                $this->assertStringContainsString(__($message['reason']), $html, $name.' should say why it was sent');
            }
        }
    }

    public function test_an_uploaded_logo_is_printed_by_its_absolute_url(): void
    {
        Setting::first()->update(['logo' => 'an-uploaded-logo.png']);

        foreach ($this->messages('en') as $name => $message) {
            $html = $message['mailable']->render();

            $this->assertStringContainsString(
                'src="'.rtrim(config('app.url'), '/').'/uploads/settings/an-uploaded-logo.png"',
                $html,
                $name.' should show the logo the academy uploaded'
            );
        }
    }

    public function test_the_link_is_the_button_and_appears_nowhere_else(): void
    {
        foreach (['en', 'ar'] as $locale) {
            foreach (['student-verify', 'student-reset-password', 'trainer-reset-password'] as $name) {
                $html = $this->messages($locale)[$name]['mailable']->render();

                $links = $this->linksIntoTheSite($html);

                $this->assertCount(1, $links, $name.' should link to the site once');
                $this->assertSame(1, substr_count($html, $links[0]), $name.' should carry the link only in the button');
                $this->assertStringNotContainsString(
                    '>'.$links[0],
                    $html,
                    $name.' should not print the link as text as well'
                );
            }
        }
    }

    public function test_no_message_spaces_out_its_punctuation(): void
    {
        // A space before a comma or a full stop reads as a mistake in either
        // language, and in Arabic it also strands the comma on the wrong side
        // of the word. It is cheap to notice here and expensive to notice in a
        // message that has already gone out.
        foreach (['en', 'ar'] as $locale) {
            foreach ($this->messages($locale) as $name => $message) {
                $text = html_entity_decode(strip_tags($message['mailable']->render()), ENT_QUOTES, 'UTF-8');

                $this->assertDoesNotMatchRegularExpression(
                    '/\s[.,;:،](?=\s|$)/u',
                    $text,
                    $name.' should not put a space before its punctuation'
                );
            }
        }
    }

    public function test_every_message_uses_one_shell_and_no_style_sheet(): void
    {
        foreach (['en', 'ar'] as $locale) {
            foreach ($this->messages($locale) as $name => $message) {
                $html = $message['mailable']->render();

                $this->assertSame(1, substr_count(strtolower($html), '<!doctype html>'), $name.' should have one document');
                $this->assertSame(1, substr_count(strtolower($html), '<html'), $name.' should have one page element');

                // Mail clients strip these, so the layout must not depend on them.
                $this->assertStringNotContainsString('<link', $html, $name.' should not load anything external');
                $this->assertStringNotContainsString('<style', $html, $name.' should not rely on a style sheet');
                $this->assertStringNotContainsString('@import', $html, $name.' should not import a font');
            }
        }
    }

    public function test_the_logo_is_the_only_image_so_nothing_else_breaks_when_images_are_blocked(): void
    {
        // A logo the academy uploaded: without one the masthead carries the
        // name and the message has no images at all.
        Setting::first()->update(['logo' => 'an-uploaded-logo.png']);

        foreach (['en', 'ar'] as $locale) {
            foreach ($this->messages($locale) as $name => $message) {
                $html = $message['mailable']->render();

                $this->assertSame(1, preg_match_all('/<img\s/', $html), $name.' should carry the logo and no other image');

                // The button is words in an anchor, so it survives image blocking.
                $this->assertMatchesRegularExpression(
                    '/<a href="[^"]+"[^>]*>'.preg_quote(__('emails.verify.button'), '/').'<\/a>/u',
                    $this->messages($locale)['student-verify']['mailable']->render(),
                    'the button should be an anchor with words in it'
                );
            }
        }
    }

    /**
     * Every message, with the language it is drawn in and the reason its footer
     * carries.
     *
     * @return array<string, array{mailable: \Illuminate\Mail\Mailable, reason: string}>
     */
    private function messages(string $locale): array
    {
        // NewEnrollmentRequest is written in the dashboard's language rather
        // than a student's, so the application's own locale is set as well.
        config(['app.locale' => $locale]);

        $student = Student::factory()->make([
            'id' => 7,
            'name' => $locale === 'ar' ? 'منى إبراهيم' : 'Mona Ibrahim',
            'email' => 'mona@example.com',
            'speciality' => 'Backend development',
            'locale' => $locale,
        ]);

        $course = Course::factory()->make(['name' => 'Laravel From Scratch', 'price' => 2300]);

        return [
            'student-verify' => [
                'mailable' => new StudentVerifyEmail($student),
                'reason' => 'emails.reason.verify',
            ],
            'student-reset-password' => [
                'mailable' => new StudentResetPassword($student),
                'reason' => 'emails.reason.reset_password',
            ],
            'enrollment-submitted' => [
                'mailable' => new EnrollmentSubmitted($student, $course),
                'reason' => 'emails.reason.submitted',
            ],
            // The decision and the request are notices now, not mailables: the
            // notification builds the message and this reads the mail it builds.
            'enrollment-decision' => [
                'mailable' => (new EnrollmentDecided($student, $course, 'approve'))->toMail($student),
                'reason' => 'emails.reason.decision',
            ],
            'new-enrollment-request' => [
                'mailable' => (new EnrollmentRequested($student, $course))->toMail($student),
                'reason' => 'emails.reason.new_request',
            ],
            'course-announcement' => [
                'mailable' => new CourseAnnouncement($student, $course, 'A new time', "The first session moves to 6pm.\nBring your laptop."),
                'reason' => 'emails.reason.course_message',
            ],
            'trainer-reset-password' => [
                'mailable' => new TrainerResetPasswordLink(
                    rtrim(config('app.url'), '/').'/trainer/reset-password/sample-token?email=trainer%40example.com',
                    30
                ),
                'reason' => 'emails.reason.trainer_reset',
            ],
        ];
    }

    /**
     * The links in a message that point back into the site, escaped the way the
     * HTML carries them.
     *
     * @return array<int, string>
     */
    private function linksIntoTheSite(string $html): array
    {
        preg_match_all('/href="([^"]*)"/', $html, $matches);

        $origin = e(rtrim(config('app.url'), '/'));

        return array_values(array_filter($matches[1], function ($href) use ($origin) {
            return strpos($href, $origin) === 0;
        }));
    }
}
