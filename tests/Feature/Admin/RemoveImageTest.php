<?php

namespace Tests\Feature\Admin;

use App\Models\Category;
use App\Models\Course;
use App\Models\Setting;
use App\Models\Trainer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * The remove box on every form that carries an optional picture.
 *
 * A ticked box clears the column and deletes the file, so the picture is gone
 * from the site and from the disk rather than just from the page. Leaving the
 * box alone never touches the picture, and the box arrives unticked, so a save
 * that was about something else cannot delete a photo by accident. A new
 * upload beside a ticked box wins: the admin chose a file, and the new picture
 * replaces the old one instead of leaving the form with nothing.
 */
class RemoveImageTest extends TestCase
{
    use RefreshDatabase;

    /** @var string[] */
    private $madeFiles = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedSiteWideContent();
    }

    protected function tearDown(): void
    {
        foreach ($this->madeFiles as $path) {
            File::delete($path);
        }

        parent::tearDown();
    }

    /**
     * A real 1x1 PNG, so the image rule accepts it without the GD extension.
     */
    private function photo(): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'upload') . '.png';
        file_put_contents($path, base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg=='
        ));

        return new UploadedFile($path, 'photo.png', 'image/png', null, true);
    }

    /**
     * A file of this test's own for a row to point at, so nothing here can
     * touch a picture the project ships.
     */
    private function ownFile(string $directory, string $contents = 'an old picture'): string
    {
        $name = 'test-remove-' . Str::lower(Str::random(12)) . '.png';

        File::ensureDirectoryExists(public_path($directory));
        File::put(public_path($directory . '/' . $name), $contents);

        $this->madeFiles[] = public_path($directory . '/' . $name);

        return $name;
    }

    private function remember(string $path): void
    {
        $this->madeFiles[] = $path;
    }

    private function trainerWithPhoto(): array
    {
        $old = $this->ownFile('uploads/trainers');
        $trainer = Trainer::factory()->create(['name' => 'Hassan Ali', 'speciality' => 'Laravel', 'img' => $old]);

        return [$trainer, $old];
    }

    private function courseWithPhoto(): array
    {
        $old = $this->ownFile('uploads/Courses');
        $course = Course::factory()->create(['name' => 'Laravel Basics', 'img' => $old]);

        return [$course, $old];
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function coursePayload(Course $course, array $overrides = []): array
    {
        return array_merge([
            'id' => $course->id,
            'name' => $course->name,
            'price' => (string) $course->price,
            'small_desc' => $course->small_desc,
            'desc' => $course->desc,
            'category_id' => $course->category_id,
            'trainer_id' => $course->trainer_id,
            'language' => 'en',
        ], $overrides);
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

    // ---- trainers

    public function test_removing_a_trainers_photo_clears_it_and_deletes_the_file(): void
    {
        $this->signInAsAdmin();
        [$trainer, $old] = $this->trainerWithPhoto();

        $this->post(route('admin.trainers.update'), [
            'id' => $trainer->id,
            'name' => 'Hassan Ali',
            'speciality' => 'Laravel',
            'remove_img' => '1',
        ])->assertSessionHasNoErrors()->assertRedirect(route('admin.trainers.index'));

        $this->assertSame('', (string) $trainer->fresh()->img);
        $this->assertFileDoesNotExist(public_path('uploads/trainers/' . $old));
    }

    public function test_a_trainers_save_that_leaves_the_box_alone_keeps_the_photo(): void
    {
        $this->signInAsAdmin();
        [$trainer, $old] = $this->trainerWithPhoto();

        $this->post(route('admin.trainers.update'), [
            'id' => $trainer->id,
            'name' => 'Hassan Ali',
            'speciality' => 'Laravel',
            'remove_img' => '0',
        ])->assertSessionHasNoErrors();

        $this->assertSame($old, $trainer->fresh()->img);
        $this->assertFileExists(public_path('uploads/trainers/' . $old));
    }

    public function test_a_new_trainer_photo_wins_over_the_ticked_box(): void
    {
        $this->signInAsAdmin();
        [$trainer, $old] = $this->trainerWithPhoto();

        $this->post(route('admin.trainers.update'), [
            'id' => $trainer->id,
            'name' => 'Hassan Ali',
            'speciality' => 'Laravel',
            'remove_img' => '1',
            'img' => $this->photo(),
        ])->assertSessionHasNoErrors();

        $saved = $trainer->fresh();
        $this->remember(public_path('uploads/trainers/' . $saved->img));

        $this->assertNotSame('', (string) $saved->img);
        $this->assertNotSame($old, $saved->img);
        $this->assertFileExists(public_path('uploads/trainers/' . $saved->img));
        $this->assertFileDoesNotExist(public_path('uploads/trainers/' . $old));
    }

    public function test_the_trainers_remove_box_starts_unticked(): void
    {
        $this->signInAsAdmin();
        [$trainer] = $this->trainerWithPhoto();

        $html = $this->get(route('admin.trainers.edit', $trainer->id))->assertOk()->getContent();

        // the form always posts the field, so an untouched box means "keep"
        $this->assertStringContainsString('name="remove_img" value="0"', $html);

        preg_match('/<input[^>]*name="remove_img"[^>]*>/', $html, $matches);
        $this->assertNotEmpty($matches, 'the remove box should be on the edit form');
        $this->assertStringNotContainsString('checked', $matches[0]);
    }

    // ---- courses

    public function test_removing_a_courses_photo_clears_it_and_deletes_the_file(): void
    {
        $this->signInAsAdmin();
        [$course, $old] = $this->courseWithPhoto();

        $this->post(route('admin.courses.update'), $this->coursePayload($course, ['remove_img' => '1']))
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('admin.courses.index'));

        $this->assertSame('', (string) $course->fresh()->img);
        $this->assertFileDoesNotExist(public_path('uploads/Courses/' . $old));
    }

    public function test_a_courses_save_that_leaves_the_box_alone_keeps_the_photo(): void
    {
        $this->signInAsAdmin();
        [$course, $old] = $this->courseWithPhoto();

        $this->post(route('admin.courses.update'), $this->coursePayload($course, ['remove_img' => '0']))
            ->assertSessionHasNoErrors();

        $this->assertSame($old, $course->fresh()->img);
        $this->assertFileExists(public_path('uploads/Courses/' . $old));
    }

    public function test_a_new_course_photo_wins_over_the_ticked_box(): void
    {
        $this->signInAsAdmin();
        [$course, $old] = $this->courseWithPhoto();

        $this->post(route('admin.courses.update'), $this->coursePayload($course, [
            'remove_img' => '1',
            'img' => $this->photo(),
        ]))->assertSessionHasNoErrors();

        $saved = $course->fresh();
        $this->remember(public_path('uploads/Courses/' . $saved->img));

        $this->assertNotSame('', (string) $saved->img);
        $this->assertNotSame($old, $saved->img);
        $this->assertFileExists(public_path('uploads/Courses/' . $saved->img));
        $this->assertFileDoesNotExist(public_path('uploads/Courses/' . $old));
    }

    // ---- the academy's logo and favicon

    public function test_removing_the_logo_clears_it_and_deletes_the_file(): void
    {
        $this->signInAsAdmin();
        $old = $this->ownFile('uploads/settings');
        Setting::first()->update(['logo' => $old]);

        $this->post(route('admin.settings.academy.update'), $this->settingsPayload(['remove_logo' => '1']))
            ->assertSessionHasNoErrors();

        $this->assertSame('', (string) Setting::first()->logo);
        $this->assertFileDoesNotExist(public_path('uploads/settings/' . $old));
    }

    public function test_removing_the_favicon_clears_it_and_deletes_the_file(): void
    {
        $this->signInAsAdmin();
        $old = $this->ownFile('uploads/settings');
        Setting::first()->update(['favicon' => $old]);

        $this->post(route('admin.settings.academy.update'), $this->settingsPayload(['remove_favicon' => '1']))
            ->assertSessionHasNoErrors();

        $this->assertSame('', (string) Setting::first()->favicon);
        $this->assertFileDoesNotExist(public_path('uploads/settings/' . $old));
    }

    public function test_a_settings_save_that_leaves_both_boxes_alone_keeps_both_marks(): void
    {
        $this->signInAsAdmin();
        $logo = $this->ownFile('uploads/settings');
        $favicon = $this->ownFile('uploads/settings');
        Setting::first()->update(['logo' => $logo, 'favicon' => $favicon]);

        $this->post(route('admin.settings.academy.update'), $this->settingsPayload([
            'remove_logo' => '0',
            'remove_favicon' => '0',
        ]))->assertSessionHasNoErrors();

        $settings = Setting::first();
        $this->assertSame($logo, $settings->logo);
        $this->assertSame($favicon, $settings->favicon);
        $this->assertFileExists(public_path('uploads/settings/' . $logo));
        $this->assertFileExists(public_path('uploads/settings/' . $favicon));
    }

    public function test_a_new_logo_wins_over_the_ticked_box(): void
    {
        $this->signInAsAdmin();
        $old = $this->ownFile('uploads/settings');
        Setting::first()->update(['logo' => $old]);

        $this->post(route('admin.settings.academy.update'), $this->settingsPayload([
            'remove_logo' => '1',
            'logo' => $this->photo(),
        ]))->assertSessionHasNoErrors();

        $saved = Setting::first()->logo;
        $this->remember(public_path('uploads/settings/' . $saved));

        $this->assertNotSame('', (string) $saved);
        $this->assertNotSame($old, $saved);
        $this->assertFileExists(public_path('uploads/settings/' . $saved));
        $this->assertFileDoesNotExist(public_path('uploads/settings/' . $old));
    }

    // ---- the forms that carry no picture get no box

    public function test_the_students_form_carries_no_photo_and_no_remove_box(): void
    {
        $this->signInAsAdmin();
        $student = \App\Models\Student::factory()->create();

        $html = $this->get(route('admin.students.edit', $student->id))->assertOk()->getContent();

        $this->assertStringNotContainsString('remove_img', $html);
    }
}
