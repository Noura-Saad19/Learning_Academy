<?php

namespace Tests\Feature\Admin;

use App\Models\Category;
use App\Models\Course;
use App\Models\Trainer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

/**
 * Uploads were written relative to the process working directory, so outside
 * XAMPP they landed beside the project instead of inside public/ and the web
 * server could not serve them. They go under public/uploads now, and replacing
 * a photo removes the one it replaces instead of leaving it behind.
 */
class UploadPathTest extends TestCase
{
    use RefreshDatabase;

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

    public function test_a_trainer_photo_is_stored_under_public(): void
    {
        $this->signInAsAdmin();

        $this->post(route('admin.trainers.store'), [
            'name' => 'Hassan Ali',
            'speciality' => 'Laravel',
            'img' => $this->photo(),
        ])->assertSessionHasNoErrors();

        $trainer = Trainer::where('name', 'Hassan Ali')->firstOrFail();

        $this->assertFileExists(public_path('uploads/trainers/' . $trainer->img));
        $this->assertFileDoesNotExist(base_path('uploads/trainers/' . $trainer->img));
    }

    public function test_replacing_a_trainer_photo_deletes_the_one_it_replaces(): void
    {
        $this->signInAsAdmin();

        $old = 'test-old-' . uniqid() . '.png';
        File::ensureDirectoryExists(public_path('uploads/trainers'));
        File::put(public_path('uploads/trainers/' . $old), 'the old photo');

        $trainer = Trainer::factory()->create(['name' => 'Hassan Ali', 'img' => $old]);

        $this->post(route('admin.trainers.update'), [
            'id' => $trainer->id,
            'name' => 'Hassan Ali',
            'speciality' => 'Laravel',
            'img' => $this->photo(),
        ])->assertSessionHasNoErrors();

        $saved = $trainer->fresh();

        $this->assertNotSame($old, $saved->img, 'the record should point at the new photo');
        $this->assertFileDoesNotExist(public_path('uploads/trainers/' . $old));
        $this->assertFileExists(public_path('uploads/trainers/' . $saved->img));
    }

    public function test_a_course_photo_is_stored_under_public(): void
    {
        $this->signInAsAdmin();

        $category = Category::factory()->create();
        $trainer = Trainer::factory()->create();

        $this->post(route('admin.courses.store'), [
            'name' => 'Laravel Basics',
            'price' => '1000',
            'small_desc' => 'A short course',
            'desc' => 'A longer description of the course.',
            'category_id' => $category->id,
            'trainer_id' => $trainer->id,
            'language' => 'en',
            'img' => $this->photo(),
        ])->assertSessionHasNoErrors();

        $course = Course::where('name', 'Laravel Basics')->firstOrFail();

        $this->assertFileExists(public_path('uploads/Courses/' . $course->img));
        $this->assertFileDoesNotExist(base_path('uploads/Courses/' . $course->img));
    }
}
