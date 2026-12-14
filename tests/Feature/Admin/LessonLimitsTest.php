<?php

namespace Tests\Feature\Admin;

use App\Models\Admin;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\Setting;
use App\Models\Trainer;
use App\Support\LessonLimits;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * The lesson limits are the academy's, and the settings page is where they are
 * changed.
 *
 * The rule under test is that the number saved on that page is the number the
 * upload form applies, with no code edited: a file the site refused is accepted
 * once the limit is raised, and a file it accepted is refused once the limit is
 * lowered. The message a trainer reads has to name the limit that refused them
 * and the size of their own file, in megabytes rather than kilobytes.
 */
class LessonLimitsTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'midnight-academy-472';

    /** The first bytes of any MP4: the size box, then the ftyp brand. */
    private const MP4 = "\x00\x00\x00\x18ftypmp42\x00\x00\x00\x00mp42isom";

    /** The temporary files this test wrote, so none of them is left behind. */
    private array $tempFiles = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedSiteWideContent();
        Storage::fake('lessons');
    }

    protected function tearDown(): void
    {
        foreach ($this->tempFiles as $path) {
            if (is_file($path)) {
                unlink($path);
            }
        }

        parent::tearDown();
    }

    public function test_the_saved_file_limit_is_the_limit_the_form_applies(): void
    {
        [$trainer, $course] = $this->course();
        $this->signIn($trainer);

        // Two megabytes of PDF, and a one megabyte limit: refused.
        $this->saveLimits(['lesson_file_max_mb' => 1]);

        $this->post($this->storeUrl($course), $this->filePayload($this->twoMegabytePdf()))
            ->assertSessionHasErrors('file');

        $this->assertSame(0, Lesson::query()->count());

        // The same file, with the limit raised: accepted, no code edited.
        $this->saveLimits(['lesson_file_max_mb' => 4]);

        $this->post($this->storeUrl($course), $this->filePayload($this->twoMegabytePdf()))
            ->assertSessionHasNoErrors();

        $this->assertSame(1, Lesson::query()->count());
    }

    public function test_lowering_the_limit_refuses_a_file_that_was_accepted(): void
    {
        [$trainer, $course] = $this->course();
        $this->signIn($trainer);

        $this->saveLimits(['lesson_file_max_mb' => 4]);

        $this->post($this->storeUrl($course), $this->filePayload($this->twoMegabytePdf()))
            ->assertSessionHasNoErrors();

        $this->assertSame(1, Lesson::query()->count());

        $this->saveLimits(['lesson_file_max_mb' => 1]);

        $this->post($this->storeUrl($course), $this->filePayload($this->twoMegabytePdf()))
            ->assertSessionHasErrors('file');

        $this->assertSame(1, Lesson::query()->count());
    }

    public function test_the_video_limit_is_its_own_number(): void
    {
        [$trainer, $course] = $this->course();
        $this->signIn($trainer);

        $this->saveLimits(['lesson_video_max_mb' => 1, 'lesson_file_max_mb' => 8]);

        $this->post($this->storeUrl($course), [
            'title' => 'A long recording',
            'kind' => Lesson::KIND_VIDEO,
            'visibility' => Lesson::VISIBILITY_DRAFT,
            'video' => $this->upload('first-hour.mp4', self::MP4.str_repeat("\1", 2 * 1024 * 1024)),
        ])->assertSessionHasErrors('video');

        $this->saveLimits(['lesson_video_max_mb' => 4]);

        $this->post($this->storeUrl($course), [
            'title' => 'A long recording',
            'kind' => Lesson::KIND_VIDEO,
            'visibility' => Lesson::VISIBILITY_DRAFT,
            'video' => $this->upload('first-hour.mp4', self::MP4.str_repeat("\1", 2 * 1024 * 1024)),
        ])->assertSessionHasNoErrors();

        $this->assertSame(1, Lesson::query()->count());
    }

    public function test_the_over_size_message_names_the_limit_and_the_files_own_size(): void
    {
        [$trainer, $course] = $this->course();
        $this->signIn($trainer);

        $this->saveLimits(['lesson_file_max_mb' => 1]);

        $response = $this->post($this->storeUrl($course), $this->filePayload($this->twoMegabytePdf()));

        $response->assertSessionHasErrors('file');

        $message = session('errors')->first('file');

        $this->assertStringContainsString('2 MB', $message, $message);
        $this->assertStringContainsString('1 MB', $message, $message);
        $this->assertStringNotContainsString('kilobytes', $message, $message);
    }

    public function test_the_allowed_extensions_are_the_ones_the_form_accepts(): void
    {
        [$trainer, $course] = $this->course();
        $this->signIn($trainer);

        // A PDF is not on the list any more: refused, and the message names
        // what is.
        $this->saveLimits(['lesson_file_extensions' => 'docx, xlsx, pptx, zip']);

        $response = $this->post($this->storeUrl($course), $this->filePayload($this->pdfUpload()));

        $response->assertSessionHasErrors('file');
        $this->assertStringContainsString('docx', session('errors')->first('file'));
        $this->assertSame(0, Lesson::query()->count());

        // Put it back: the same file is stored.
        $this->saveLimits(['lesson_file_extensions' => 'pdf, docx, xlsx, pptx, zip']);

        $this->post($this->storeUrl($course), $this->filePayload($this->pdfUpload()))
            ->assertSessionHasNoErrors();

        $this->assertSame(1, Lesson::query()->count());
        $this->assertStringEndsWith('.pdf', Lesson::sole()->content_path);
    }

    public function test_the_page_saves_the_three_limits_and_shows_them_back(): void
    {
        $admin = Admin::factory()->create();
        $this->actingAs($admin, 'admin');

        $this->post(route('admin.settings.academy.update'), $this->settingsPayload([
            'lesson_video_max_mb' => '120',
            'lesson_file_max_mb' => '8',
            'lesson_file_extensions' => 'PDF, .Docx, xlsx',
        ]))->assertSessionHasNoErrors();

        $settings = Setting::first();

        $this->assertSame(120, (int) $settings->lesson_video_max_mb);
        $this->assertSame(8, (int) $settings->lesson_file_max_mb);
        // Typed any way at all, stored the same way.
        $this->assertSame('pdf, docx, xlsx', $settings->lesson_file_extensions);

        $this->assertSame(120, LessonLimits::videoMegabytes());
        $this->assertSame(8, LessonLimits::fileMegabytes());
        $this->assertSame(['pdf', 'docx', 'xlsx'], LessonLimits::fileExtensions());

        $this->get(route('admin.settings.academy.edit'))
            ->assertOk()
            ->assertSee('value="120"', false)
            ->assertSee('value="8"', false)
            ->assertSee('value="pdf, docx, xlsx"', false);
    }

    public function test_a_type_the_site_cannot_store_is_refused_with_the_choices(): void
    {
        $admin = Admin::factory()->create();
        $this->actingAs($admin, 'admin');

        $this->post(route('admin.settings.academy.update'), $this->settingsPayload([
            'lesson_file_extensions' => 'pdf, exe',
        ]))->assertSessionHasErrors('lesson_file_extensions');

        $this->assertNull(Setting::first()->lesson_file_extensions);
    }

    public function test_a_limit_outside_the_range_is_refused(): void
    {
        $admin = Admin::factory()->create();
        $this->actingAs($admin, 'admin');

        $this->post(route('admin.settings.academy.update'), $this->settingsPayload([
            'lesson_video_max_mb' => '0',
        ]))->assertSessionHasErrors('lesson_video_max_mb');

        $this->post(route('admin.settings.academy.update'), $this->settingsPayload([
            'lesson_file_max_mb' => (string) (LessonLimits::MAX_MB + 1),
        ]))->assertSessionHasErrors('lesson_file_max_mb');
    }

    public function test_the_form_shows_the_configured_limits_before_a_file_is_chosen(): void
    {
        [$trainer, $course] = $this->course();
        $this->signIn($trainer);

        $this->saveLimits([
            'lesson_video_max_mb' => 7,
            'lesson_file_max_mb' => 3,
            'lesson_file_extensions' => 'pdf, docx',
        ]);

        $page = $this->get('/trainer/courses/'.$course->id.'/lessons/create')->assertOk();
        $page->assertSee('7 MB');
        $page->assertSee('3 MB');
        $page->assertSee('pdf, docx');

        // The same page in Arabic, where the sentence is built the other way.
        $arabic = $this->withSession(['locale' => 'ar'])
            ->get('/trainer/courses/'.$course->id.'/lessons/create')->assertOk();
        $arabic->assertSee('7');
        $arabic->assertSee('pdf, docx');
        $arabic->assertSee('ميجابايت');
    }

    public function test_a_request_the_server_emptied_says_the_file_was_too_large(): void
    {
        [$trainer, $course] = $this->course();
        $this->signIn($trainer);

        // The ceiling this test can move: php.ini values cannot be changed at
        // runtime, so the reader takes a stated ceiling instead.
        config(['lessons.server_ceiling_kb' => 1024]);

        // What PHP leaves behind when post_max_size bit: the browser said how
        // much it was sending, and nothing of it arrived.
        $response = $this->call('POST', $this->storeUrl($course), [], [], [], [
            'CONTENT_LENGTH' => (string) (2 * 1024 * 1024),
        ]);

        $response->assertSessionHasErrors('video');

        $message = session('errors')->first('video');

        $this->assertStringContainsString('1 MB', $message, $message);
        $this->assertStringNotContainsString('Choose one before saving', $message, $message);
        $this->assertSame(0, Lesson::query()->count());
    }

    public function test_a_post_over_php_post_max_size_is_answered_with_the_site_page(): void
    {
        [$trainer, $course] = $this->course();
        $this->signIn($trainer);

        $ceiling = \App\Support\ServerUploadLimits::ceilingLabel();
        $this->assertNotNull($ceiling, 'This machine states no upload ceiling, so the test proves nothing.');

        // Larger than post_max_size: the framework refuses the request before
        // any session or form exists.
        $response = $this->call('POST', $this->storeUrl($course), [], [], [], [
            'CONTENT_LENGTH' => (string) (200 * 1024 * 1024),
        ]);

        $response->assertStatus(413);
        $response->assertSee('The server refused that upload');
        $response->assertSee($ceiling);
    }

    public function test_the_settings_page_warns_when_the_limit_is_above_the_server_ceiling(): void
    {
        $admin = Admin::factory()->create();
        $this->actingAs($admin, 'admin');

        config(['lessons.server_ceiling_kb' => 1024]);

        $this->get(route('admin.settings.academy.edit'))
            ->assertOk()
            ->assertSee('The server accepts uploads up to 1 MB', false);

        // A ceiling above the limit is nothing to warn about.
        config(['lessons.server_ceiling_kb' => 512 * 1024]);

        $this->get(route('admin.settings.academy.edit'))
            ->assertOk()
            ->assertDontSee('The server accepts uploads up to 512 MB', false);
    }

    public function test_the_form_carries_the_browser_guard_for_both_limits(): void
    {
        [$trainer, $course] = $this->course();
        $this->signIn($trainer);

        $this->saveLimits([
            'lesson_video_max_mb' => 7,
            'lesson_file_max_mb' => 3,
        ]);

        $page = $this->get('/trainer/courses/'.$course->id.'/lessons/create')->assertOk();

        $page->assertSee('data-upload-guard', false);
        $page->assertSee('data-upload-limit-video="'.(7 * 1024 * 1024).'"', false);
        $page->assertSee('data-upload-limit-file="'.(3 * 1024 * 1024).'"', false);
        // The sentence the guard prints is the server's sentence.
        $page->assertSee('This file is {size}, and the limit is {limit}.', false);
    }

    /**
     * Save the three limits on the settings row, as the page would.
     *
     * @param  array<string, mixed>  $values
     */
    private function saveLimits(array $values): void
    {
        Setting::first()->update($values);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function settingsPayload(array $overrides = []): array
    {
        $settings = Setting::first();

        return array_merge([
            'name' => $settings->name,
            'city' => $settings->city,
            'address' => $settings->address,
            'phone' => $settings->phone,
            'work_hours' => $settings->work_hours,
            'email' => $settings->email,
            'map' => (string) $settings->map,
            'fb' => (string) $settings->fb,
            'twitter' => (string) $settings->twitter,
            'insta' => (string) $settings->insta,
            'currency' => 'EGP',
            'seat_hold_hours' => 48,
            'link_hours' => 72,
            'lesson_video_max_mb' => 64,
            'lesson_file_max_mb' => 16,
            'lesson_file_extensions' => 'pdf, docx',
        ], $overrides);
    }

    private function storeUrl(Course $course): string
    {
        return '/trainer/courses/'.$course->id.'/lessons';
    }

    /**
     * @return array<string, mixed>
     */
    private function filePayload(UploadedFile $file): array
    {
        return [
            'title' => 'A handout',
            'kind' => Lesson::KIND_FILE,
            'visibility' => Lesson::VISIBILITY_DRAFT,
            'file' => $file,
        ];
    }

    private function twoMegabytePdf(): UploadedFile
    {
        return $this->upload('handout.pdf', $this->pdf().str_repeat(' ', 2 * 1024 * 1024));
    }

    private function pdfUpload(): UploadedFile
    {
        return $this->upload('handout.pdf', $this->pdf());
    }

    /**
     * A real file on disk rather than a fake, so the size the rule reads is the
     * size the server would read.
     */
    private function upload(string $name, string $bytes): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'lesson-limit');
        file_put_contents($path, $bytes);
        $this->tempFiles[] = $path;

        return new UploadedFile($path, $name, null, null, true);
    }

    private function pdf(): string
    {
        return "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF\n";
    }

    /**
     * @return array{0: Trainer, 1: Course}
     */
    private function course(): array
    {
        $trainer = Trainer::factory()->create();
        $trainer->email = 'trainer'.$trainer->id.'@example.test';
        $trainer->password = Hash::make(self::PASSWORD);
        $trainer->save();

        return [$trainer, Course::factory()->for($trainer)->create()];
    }

    private function signIn(Trainer $trainer): void
    {
        Auth::forgetGuards();
        $this->post('/trainer/login', ['email' => $trainer->email, 'password' => self::PASSWORD])->assertRedirect('/trainer');
    }
}
