<?php

namespace Tests\Feature\Admin;

use App\Models\Student;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * The student's photo as the academy sets it, for a student who phones in.
 *
 * Same rules as the student's own page: a new photo replaces the old file, the
 * remove box clears the column and deletes the file, and a save that touches
 * neither keeps the picture.
 */
class StudentPhotoAdminTest extends TestCase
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

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(Student $student, array $overrides = []): array
    {
        return array_merge([
            'id' => $student->id,
            'name' => $student->name,
            'email' => $student->email,
            'speciality' => $student->speciality,
        ], $overrides);
    }

    public function test_an_admin_sets_a_students_photo(): void
    {
        $this->signInAsAdmin();
        $student = $this->student();

        $this->post(route('admin.students.update'), $this->payload($student, ['img' => $this->photo()]))
            ->assertSessionHasNoErrors();

        $saved = $student->fresh();
        $this->remember($saved->img);

        $this->assertNotSame('', (string) $saved->img);
        $this->assertFileExists(public_path('uploads/students/' . $saved->img));
    }

    public function test_replacing_a_students_photo_deletes_the_one_it_replaces(): void
    {
        $this->signInAsAdmin();
        $old = $this->ownFile();
        $student = $this->student(['img' => $old]);

        $this->post(route('admin.students.update'), $this->payload($student, ['img' => $this->photo()]))
            ->assertSessionHasNoErrors();

        $saved = $student->fresh();
        $this->remember($saved->img);

        $this->assertNotSame($old, $saved->img);
        $this->assertFileDoesNotExist(public_path('uploads/students/' . $old));
    }

    public function test_the_remove_box_clears_the_photo_and_deletes_the_file(): void
    {
        $this->signInAsAdmin();
        $old = $this->ownFile();
        $student = $this->student(['img' => $old]);

        $this->post(route('admin.students.update'), $this->payload($student, ['remove_img' => '1']))
            ->assertSessionHasNoErrors();

        $this->assertSame('', (string) $student->fresh()->img);
        $this->assertFileDoesNotExist(public_path('uploads/students/' . $old));
    }

    public function test_a_save_that_leaves_the_box_alone_keeps_the_photo(): void
    {
        $this->signInAsAdmin();
        $old = $this->ownFile();
        $student = $this->student(['img' => $old]);

        $this->post(route('admin.students.update'), $this->payload($student, ['remove_img' => '0']))
            ->assertSessionHasNoErrors();

        $this->assertSame($old, $student->fresh()->img);
        $this->assertFileExists(public_path('uploads/students/' . $old));
    }

    public function test_a_new_photo_wins_over_the_ticked_box(): void
    {
        $this->signInAsAdmin();
        $old = $this->ownFile();
        $student = $this->student(['img' => $old]);

        $this->post(route('admin.students.update'), $this->payload($student, [
            'remove_img' => '1',
            'img' => $this->photo(),
        ]))->assertSessionHasNoErrors();

        $saved = $student->fresh();
        $this->remember($saved->img);

        $this->assertNotSame('', (string) $saved->img);
        $this->assertNotSame($old, $saved->img);
        $this->assertFileExists(public_path('uploads/students/' . $saved->img));
        $this->assertFileDoesNotExist(public_path('uploads/students/' . $old));
    }

    public function test_a_file_that_is_not_a_photo_is_refused(): void
    {
        $this->signInAsAdmin();
        $old = $this->ownFile();
        $student = $this->student(['img' => $old]);

        $this->post(route('admin.students.update'), $this->payload($student, [
            'img' => UploadedFile::fake()->create('cv.pdf', 12, 'application/pdf'),
        ]))->assertSessionHasErrors('img');

        $this->assertSame($old, $student->fresh()->img);
    }

    public function test_the_edit_form_shows_the_photo_and_an_unticked_box(): void
    {
        $this->signInAsAdmin();
        $photo = $this->ownFile();
        $student = $this->student(['img' => $photo]);

        $html = $this->get(route('admin.students.edit', $student->id))->assertOk()->getContent();

        $this->assertStringContainsString('uploads/students/' . $photo, $html);
        $this->assertStringContainsString('name="remove_img" value="0"', $html);

        preg_match('/<input[^>]*name="remove_img"[^>]*>/', $html, $matches);
        $this->assertNotEmpty($matches, 'the remove box should be on the student edit form');
        $this->assertStringNotContainsString('checked', $matches[0]);
    }

    public function test_the_students_list_shows_the_photo_the_way_the_trainers_list_does(): void
    {
        $this->signInAsAdmin();
        $photo = $this->ownFile();
        $this->student(['img' => $photo, 'name' => 'Mona Ibrahim']);

        $response = $this->get(route('admin.students.index'));

        $response->assertOk();
        $response->assertSee('uploads/students/' . $photo, false);
        $response->assertSee('<img class="avatar avatar--photo"', false);
    }
}
