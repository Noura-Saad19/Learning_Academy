<?php

namespace Tests\Feature\Student;

use App\Models\Student;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * The student's own photo, set, changed and removed on the profile page.
 *
 * A new photo replaces the old file, the remove box clears the column and
 * deletes the file with it, and a save that touches neither leaves the picture
 * alone. The record is always the one in the session, so a student cannot
 * change another student's photo by posting an id of their own.
 */
class StudentPhotoTest extends TestCase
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

    private function student(array $attributes = []): Student
    {
        return Student::create(array_merge([
            'name' => 'Mona Ibrahim',
            'email' => 'mona@example.com',
            'speciality' => 'Backend',
            'password' => Hash::make('secret-password'),
            'email_verified_at' => now(),
        ], $attributes));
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
    private function ownFile(string $contents = 'an old picture'): string
    {
        $name = 'test-student-' . Str::lower(Str::random(12)) . '.png';

        File::ensureDirectoryExists(public_path('uploads/students'));
        File::put(public_path('uploads/students/' . $name), $contents);

        $this->madeFiles[] = public_path('uploads/students/' . $name);

        return $name;
    }

    private function remember(string $name): void
    {
        $this->madeFiles[] = public_path('uploads/students/' . $name);
    }

    public function test_a_guest_is_sent_to_the_student_login_page(): void
    {
        $this->post(route('student.profile.photo'), ['remove_img' => '1'])
            ->assertRedirect(route('student.login'));
    }

    public function test_a_student_sets_a_photo_and_sees_it_on_the_page(): void
    {
        $student = $this->student();

        $this->actingAs($student, 'student')
            ->post(route('student.profile.photo'), ['img' => $this->photo()])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('student.profile.edit'));

        $saved = $student->fresh();
        $this->remember($saved->img);

        $this->assertNotSame('', (string) $saved->img);
        $this->assertFileExists(public_path('uploads/students/' . $saved->img));

        $this->actingAs($student, 'student')
            ->get(route('student.profile.edit'))
            ->assertOk()
            ->assertSee('uploads/students/' . $saved->img, false);
    }

    public function test_a_new_photo_replaces_the_one_before_it(): void
    {
        $old = $this->ownFile();
        $student = $this->student(['img' => $old]);

        $this->actingAs($student, 'student')
            ->post(route('student.profile.photo'), ['img' => $this->photo()])
            ->assertSessionHasNoErrors();

        $saved = $student->fresh();
        $this->remember($saved->img);

        $this->assertNotSame($old, $saved->img);
        $this->assertFileExists(public_path('uploads/students/' . $saved->img));
        $this->assertFileDoesNotExist(public_path('uploads/students/' . $old));
    }

    public function test_the_remove_box_clears_the_photo_and_deletes_the_file(): void
    {
        $old = $this->ownFile();
        $student = $this->student(['img' => $old]);

        $this->actingAs($student, 'student')
            ->post(route('student.profile.photo'), ['remove_img' => '1'])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('student.profile.edit'));

        $this->assertSame('', (string) $student->fresh()->img);
        $this->assertFileDoesNotExist(public_path('uploads/students/' . $old));
    }

    public function test_a_save_that_leaves_the_box_alone_keeps_the_photo(): void
    {
        $old = $this->ownFile();
        $student = $this->student(['img' => $old]);

        $this->actingAs($student, 'student')
            ->post(route('student.profile.photo'), ['remove_img' => '0'])
            ->assertSessionHasNoErrors();

        $this->assertSame($old, $student->fresh()->img);
        $this->assertFileExists(public_path('uploads/students/' . $old));
    }

    public function test_a_new_photo_wins_over_the_ticked_box(): void
    {
        $old = $this->ownFile();
        $student = $this->student(['img' => $old]);

        $this->actingAs($student, 'student')
            ->post(route('student.profile.photo'), [
                'remove_img' => '1',
                'img' => $this->photo(),
            ])->assertSessionHasNoErrors();

        $saved = $student->fresh();
        $this->remember($saved->img);

        $this->assertNotSame('', (string) $saved->img);
        $this->assertNotSame($old, $saved->img);
        $this->assertFileExists(public_path('uploads/students/' . $saved->img));
        $this->assertFileDoesNotExist(public_path('uploads/students/' . $old));
    }

    public function test_a_file_that_is_not_a_photo_is_refused(): void
    {
        $old = $this->ownFile();
        $student = $this->student(['img' => $old]);

        $this->actingAs($student, 'student')
            ->post(route('student.profile.photo'), [
                'img' => UploadedFile::fake()->create('cv.pdf', 12, 'application/pdf'),
            ])
            ->assertSessionHasErrors('img');

        $this->assertSame($old, $student->fresh()->img);
        $this->assertFileExists(public_path('uploads/students/' . $old));
    }

    public function test_one_student_cannot_change_another_students_photo(): void
    {
        $otherOld = $this->ownFile('the other student');
        $mine = $this->student(['email' => 'mine@example.com']);
        $other = $this->student(['email' => 'other@example.com', 'img' => $otherOld]);

        // the id in the form is ignored: the record is the one in the session
        $this->actingAs($mine, 'student')
            ->post(route('student.profile.photo'), [
                'id' => $other->id,
                'student_id' => $other->id,
                'remove_img' => '1',
            ])->assertSessionHasNoErrors();

        $this->assertSame($otherOld, $other->fresh()->img);
        $this->assertFileExists(public_path('uploads/students/' . $otherOld));
    }

    /**
     * The field shows the photo that is saved, in the frame the shared script
     * fills the moment a file is chosen - the same frame the admin's forms use.
     */
    public function test_the_photo_field_shows_the_saved_photo_in_a_frame(): void
    {
        $saved = $this->ownFile();
        $student = $this->student(['img' => $saved]);

        $html = $this->actingAs($student, 'student')
            ->get(route('student.profile.edit'))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('data-image-preview', $html);
        $this->assertStringContainsString('uploads/students/' . $saved, $html);
        $this->assertSame(1, substr_count($html, 'class="image-preview"'), 'one frame, one photo field');
        $this->assertSame(1, substr_count($html, 'data-image-preview-input]'), 'the script that fills it is on the page once');
        $this->assertStringContainsString('data-image-preview-empty', $html);
    }

    public function test_a_student_without_a_photo_sees_the_words_in_the_frame(): void
    {
        $student = $this->student();

        $html = $this->actingAs($student, 'student')
            ->get(route('student.profile.edit'))
            ->assertOk()
            ->getContent();

        preg_match('/<img[^>]*data-image-preview-img[^>]*>/', $html, $image);
        $this->assertNotEmpty($image, 'the frame keeps its image element for the preview to fill');
        $this->assertStringContainsString('hidden', $image[0], 'an empty frame shows the words, not a broken picture');
        $this->assertStringContainsString('No photo chosen yet.', $html);
    }

    public function test_the_remove_box_on_the_profile_starts_unticked(): void
    {
        $student = $this->student(['img' => $this->ownFile()]);

        $html = $this->actingAs($student, 'student')
            ->get(route('student.profile.edit'))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('name="remove_img" value="0"', $html);

        preg_match('/<input[^>]*name="remove_img"[^>]*>/', $html, $matches);
        $this->assertNotEmpty($matches, 'the remove box should be on the profile page');
        $this->assertStringNotContainsString('checked', $matches[0]);
    }
}
