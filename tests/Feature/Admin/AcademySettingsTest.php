<?php

namespace Tests\Feature\Admin;

use App\Mail\StudentVerifyEmail;
use App\Models\Setting;
use App\Models\Student;
use App\Support\Academy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * The academy's own details, edited on the dashboard.
 *
 * The name used to be written into the code in two languages and several
 * places that disagreed with each other. It is one settings row now, and the
 * whole site reads it: the header, the dashboard, the tab and the messages.
 */
class AcademySettingsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedSiteWideContent();
    }

    /**
     * The form, filled in the way the page fills it.
     *
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        $settings = Setting::first();

        return array_merge([
            'name' => $settings->name,
            'city' => $settings->city,
            'address' => $settings->address,
            'phone' => $settings->phone,
            'work_hours' => $settings->work_hours,
            'email' => $settings->email,
            'map' => $settings->map,
            'fb' => $settings->fb,
            'twitter' => $settings->twitter,
            'insta' => $settings->insta,
            'currency' => 'EGP',
            'seat_hold_hours' => 48,
            'link_hours' => 72,
            'lesson_video_max_mb' => 64,
            'lesson_file_max_mb' => 16,
            'lesson_file_extensions' => 'pdf, docx, xlsx, pptx, zip, txt, csv',
        ], $overrides);
    }

    /**
     * A file of this test's own for the row to point at, so replacing it never
     * touches the logo the project ships.
     */
    private function ownLogo(): string
    {
        $name = 'test-'.Str::lower(Str::random(12)).'.png';

        File::copy(public_path('uploads/settings/logo.png'), public_path('uploads/settings/'.$name));
        Setting::first()->update(['logo' => $name]);

        return $name;
    }

    public function test_the_page_and_the_save_are_for_an_admin_only(): void
    {
        $this->get(route('admin.settings.academy.edit'))->assertRedirect(route('admin.login'));

        $this->post(route('admin.settings.academy.update'), $this->payload(['name' => 'Someone Else']))
            ->assertRedirect(route('admin.login'));

        $this->assertSame('Learning Academy', Setting::first()->name);
    }

    public function test_the_page_opens_with_what_the_academy_already_has(): void
    {
        $this->signInAsAdmin();

        $response = $this->get(route('admin.settings.academy.edit'));

        $response->assertOk();
        $response->assertSee('Learning Academy');
        $response->assertSee('50 El-Nozha, Pyramids Gardens');
        $response->assertSee('contact@learningacademy.test');

        // The payment rules show the values in force, which are the configured
        // ones until somebody saves their own.
        $response->assertSee('value="EGP"', false);
        $response->assertSee('value="48"', false);
        $response->assertSee('value="72"', false);
    }

    public function test_the_dashboard_carries_a_link_to_the_page(): void
    {
        $this->signInAsAdmin();

        $this->get(route('admin.home'))
            ->assertOk()
            ->assertSee(route('admin.settings.academy.edit'), false)
            ->assertSee(__('admin.academy.title'));
    }

    public function test_the_name_saved_here_is_the_name_the_site_shows(): void
    {
        $this->signInAsAdmin();

        $this->from(route('admin.settings.academy.edit'))
            ->post(route('admin.settings.academy.update'), $this->payload(['name' => 'Nile Academy']))
            ->assertRedirect(route('admin.settings.academy.edit'))
            ->assertSessionHasNoErrors();

        $this->assertSame('Nile Academy', Setting::first()->name);

        // the public header: the tab, the name beside the mark, the search result
        $home = $this->get(route('front.homepage'))->assertOk()->getContent();
        $this->assertStringContainsString('<title>Courses and trainers · Nile Academy</title>', $home);
        $this->assertStringContainsString('brand-academy">Nile Academy<', $home);
        $this->assertStringContainsString('content="Nile Academy in Giza, Egypt', $home);
        // the mark stands as the name's first letter until a logo is uploaded
        $this->assertStringContainsString('<span class="brand-monogram" aria-hidden="true">N</span>', $home);
        $this->assertStringNotContainsString('Etrain', $home);

        // the dashboard, signed in
        $dashboard = $this->get(route('admin.home'))->assertOk()->getContent();
        $this->assertStringContainsString('<title>Dashboard · Nile Academy Admin</title>', $dashboard);
        $this->assertStringContainsString('<strong>Nile Academy</strong>', $dashboard);
        $this->assertStringNotContainsString('Etrain', $dashboard);

        // and the sign-in page, where nobody is signed in yet
        auth('admin')->logout();
        $login = $this->get(route('admin.login'))->assertOk()->getContent();
        $this->assertStringContainsString('<title>Sign in · Nile Academy Admin</title>', $login);
        $this->assertStringContainsString('<strong>Nile Academy</strong>', $login);
        $this->assertStringNotContainsString('Etrain', $login);

        // and a message, which leaves on the same name
        $student = Student::factory()->create();
        $email = (new StudentVerifyEmail($student))->render();
        $this->assertStringContainsString('Nile Academy', $email);
        $this->assertStringNotContainsString('Etrain', $email);
    }

    public function test_a_new_logo_replaces_the_file_before_it(): void
    {
        $this->signInAsAdmin();
        $previous = $this->ownLogo();

        $this->post(route('admin.settings.academy.update'), $this->payload([
            'logo' => UploadedFile::fake()->image('academy-logo.png', 320, 80),
        ]))->assertSessionHasNoErrors();

        $saved = Setting::first()->logo;

        $this->assertNotSame($previous, $saved);
        $this->assertFileExists(public_path('uploads/settings/'.$saved));
        $this->assertFileDoesNotExist(public_path('uploads/settings/'.$previous));

        // the site draws the new one
        $this->get(route('front.homepage'))
            ->assertOk()
            ->assertSee('/uploads/settings/'.$saved, false);

        // and the logo the project ships is exactly where it was
        $this->assertFileExists(public_path('uploads/settings/logo.png'));
    }

    public function test_a_block_saves_only_its_own_fields(): void
    {
        $this->signInAsAdmin();

        $before = Setting::first();
        $logo = $this->ownLogo();
        $before->update(['logo' => $logo]);

        $this->post(route('admin.settings.academy.update'), [
            'section' => 'identity',
            'name' => 'Nile Academy',
            'email' => 'hello@nile.test',
            'phone' => '012025325665',
            'work_hours' => 'Sun to Thu',
            'city' => 'Giza',
            'address' => 'Somewhere in Giza',
        ])->assertSessionHasNoErrors()
            ->assertSessionHas('status', __('admin.academy.saved_section', ['section' => __('admin.academy.section.identity')]));

        $after = Setting::first();

        $this->assertSame('Nile Academy', $after->name);
        $this->assertSame('Giza', $after->city);

        // nothing outside the block moved, the logo least of all
        $this->assertSame($logo, $after->logo);
        $this->assertSame($before->seat_hold_hours, $after->seat_hold_hours);
        $this->assertSame($before->currency, $after->currency);
    }

    public function test_a_mistake_in_one_block_does_not_stop_another(): void
    {
        $this->signInAsAdmin();

        // the identity block refuses an empty name ...
        $this->from(route('admin.settings.academy.edit'))
            ->post(route('admin.settings.academy.update'), [
                'section' => 'identity',
                'name' => '',
                'email' => 'hello@nile.test',
                'phone' => '012025325665',
                'work_hours' => 'Sun to Thu',
                'city' => 'Giza',
                'address' => 'Somewhere in Giza',
            ])->assertSessionHasErrors('name');

        // ... and the marks block still saves on its own
        $this->post(route('admin.settings.academy.update'), [
            'section' => 'marks',
            'logo' => UploadedFile::fake()->image('academy-logo.png', 320, 80),
        ])->assertSessionHasNoErrors();

        $this->assertNotEmpty(Setting::first()->logo);
        $this->assertFileExists(public_path('uploads/settings/'.Setting::first()->logo));
    }

    public function test_the_marks_block_does_not_blank_the_name(): void
    {
        $this->signInAsAdmin();

        $name = Setting::first()->name;

        $this->post(route('admin.settings.academy.update'), [
            'section' => 'marks',
            'remove_logo' => 1,
        ])->assertSessionHasNoErrors();

        $this->assertSame($name, Setting::first()->name);
        $this->assertSame('', (string) Setting::first()->logo);
    }

    public function test_the_page_is_one_card_per_block_with_its_own_save(): void
    {
        $this->signInAsAdmin();

        $response = $this->get(route('admin.settings.academy.edit'))->assertOk();

        foreach (array_keys(\App\Http\Requests\Admin\AcademySettingsRequest::SECTIONS) as $section) {
            $response->assertSee('id="section-'.$section.'"', false);
        }

        // the one bar at the foot of the page is gone
        $response->assertDontSee('class="form-actions"', false);
        $response->assertSee(__('admin.academy.save_block'));
    }

    public function test_the_default_course_picture_is_uploaded_replaced_and_removed(): void
    {
        $this->signInAsAdmin();

        $this->post(route('admin.settings.academy.update'), $this->payload([
            'default_course_image' => UploadedFile::fake()->image('course-default.png', 360, 313),
        ]))->assertSessionHasNoErrors();

        $first = Setting::first()->default_course_image;
        $this->assertNotEmpty($first);
        $this->assertFileExists(public_path('uploads/settings/'.$first));

        // a card with no picture of its own now draws it
        $category = \App\Models\Category::factory()->create(['name' => 'Programming']);
        $trainer = \App\Models\Trainer::factory()->create(['name' => 'James Carter']);
        $course = \App\Models\Course::factory()->create([
            'category_id' => $category->id, 'trainer_id' => $trainer->id, 'img' => '', 'price' => 1500,
        ]);

        $this->assertSame(asset('uploads/settings/'.$first), $course->imageUrl());

        // replacing it deletes the one before
        $this->post(route('admin.settings.academy.update'), $this->payload([
            'default_course_image' => UploadedFile::fake()->image('course-default-2.png', 360, 313),
        ]))->assertSessionHasNoErrors();

        $second = Setting::first()->default_course_image;
        $this->assertNotSame($first, $second);
        $this->assertFileDoesNotExist(public_path('uploads/settings/'.$first));

        // and removing it goes back to the picture the project ships
        $this->post(route('admin.settings.academy.update'), $this->payload([
            'remove_default_course_image' => 1,
        ]))->assertSessionHasNoErrors();

        $this->assertEmpty(Setting::first()->default_course_image);
        $this->assertFileDoesNotExist(public_path('uploads/settings/'.$second));
        $this->assertSame(asset(\App\Support\DefaultImages::COURSE_PLACEHOLDER), $course->fresh()->imageUrl());
    }

    public function test_the_default_trainer_photo_is_uploaded_and_removed(): void
    {
        $this->signInAsAdmin();

        $this->post(route('admin.settings.academy.update'), $this->payload([
            'default_trainer_image' => UploadedFile::fake()->image('trainer-default.png', 50, 50),
        ]))->assertSessionHasNoErrors();

        $name = Setting::first()->default_trainer_image;
        $this->assertNotEmpty($name);
        $this->assertSame(asset('uploads/settings/'.$name), \App\Support\DefaultImages::trainer(''));

        $this->post(route('admin.settings.academy.update'), $this->payload([
            'remove_default_trainer_image' => 1,
        ]))->assertSessionHasNoErrors();

        $this->assertEmpty(Setting::first()->default_trainer_image);
        $this->assertSame(asset(\App\Support\DefaultImages::TRAINER_PLACEHOLDER), \App\Support\DefaultImages::trainer(''));
    }

    public function test_a_file_that_is_not_an_image_is_refused(): void
    {
        $this->signInAsAdmin();
        $previous = $this->ownLogo();

        // A real file carrying a picture's name: the fake uploader reports the
        // type its name suggests, and the point here is what the bytes are.
        $path = tempnam(sys_get_temp_dir(), 'not-an-image');
        file_put_contents($path, 'this is not an image');
        $notAnImage = new UploadedFile($path, 'logo.png', 'image/png', null, true);

        $response = $this->from(route('admin.settings.academy.edit'))
            ->post(route('admin.settings.academy.update'), $this->payload(['logo' => $notAnImage]));

        $response->assertSessionHasErrors('logo');
        $this->assertSame($previous, Setting::first()->logo);
        $this->assertFileExists(public_path('uploads/settings/'.$previous));
    }

    public function test_the_payment_rules_are_saved_from_the_page(): void
    {
        $this->signInAsAdmin();

        $this->post(route('admin.settings.academy.update'), $this->payload([
            'currency' => 'usd',
            'seat_hold_hours' => '6',
            'link_hours' => '3',
        ]))->assertSessionHasNoErrors();

        $settings = Setting::first();

        // a currency is written in capitals wherever it is used, so it is
        // accepted in any case and stored in one
        $this->assertSame('USD', $settings->currency);
        $this->assertSame(6, (int) $settings->seat_hold_hours);
        $this->assertSame(3, (int) $settings->link_hours);
    }

    public function test_the_rules_the_gateway_could_not_use_are_refused(): void
    {
        $this->signInAsAdmin();

        $this->post(route('admin.settings.academy.update'), $this->payload([
            'currency' => 'pounds',
            'seat_hold_hours' => '-2',
            'link_hours' => '0',
        ]))->assertSessionHasErrors(['currency', 'seat_hold_hours', 'link_hours']);

        $this->assertNull(Setting::first()->currency);
    }

    public function test_the_page_reads_in_arabic(): void
    {
        $this->signInAsAdmin();

        $response = $this->withLocale('ar')->get(route('admin.settings.academy.edit'));

        $response->assertOk();
        $response->assertSee('إعدادات الأكاديمية');
        $response->assertSee('اسم الأكاديمية');
        $response->assertDontSee('Academy settings');
    }

    public function test_the_configured_name_stands_in_when_there_is_no_settings_row(): void
    {
        config(['app.name' => 'Fallback Academy']);
        Setting::query()->delete();

        $this->assertSame('Fallback Academy', Academy::name());

        $home = $this->get(route('front.homepage'))->assertOk()->getContent();
        $this->assertStringContainsString('Fallback Academy', $home);
    }
}
