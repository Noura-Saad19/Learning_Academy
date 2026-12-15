<?php

namespace Tests\Feature\Front;

use App\Models\Category;
use App\Models\Course;
use App\Models\Setting;
use App\Models\Trainer;
use App\Support\DefaultImages;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

/**
 * A course card always has a picture to draw.
 *
 * A course row carries a file name, but the name can be empty and the file it
 * names can be gone. Both used to leave the card with no image area at all, so
 * it came out a different height from the cards beside it. The card now draws
 * the course's own picture, the academy's default, or the one the project
 * ships, in that order.
 */
class CourseImageFallbackTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedSiteWideContent();
    }

    public function test_a_course_with_no_picture_draws_the_shipped_one(): void
    {
        $course = $this->course(['img' => '']);

        $this->get(route('front.homepage'))
            ->assertOk()
            ->assertSee(asset(DefaultImages::COURSE_PLACEHOLDER), false);

        $this->get(route('front.courses.category', $course->category_id))
            ->assertOk()
            ->assertSee(asset(DefaultImages::COURSE_PLACEHOLDER), false);
    }

    public function test_a_course_whose_file_is_missing_draws_the_shipped_one(): void
    {
        $course = $this->course(['img' => 'deleted-long-ago.png']);

        $this->assertSame(asset(DefaultImages::COURSE_PLACEHOLDER), $course->imageUrl());
        $this->assertStringNotContainsString('deleted-long-ago.png', $course->imageUrl());
    }

    public function test_an_uploaded_default_is_used_before_the_shipped_one(): void
    {
        $name = $this->storeDefault('default_course_image');

        $course = $this->course(['img' => '']);

        $this->assertSame(asset('uploads/settings/'.$name), $course->imageUrl());

        $this->get(route('front.courses.category', $course->category_id))
            ->assertOk()
            ->assertSee(asset('uploads/settings/'.$name), false);
    }

    public function test_the_course_picture_itself_still_wins(): void
    {
        $this->storeDefault('default_course_image');

        $own = 'own-course-picture.png';
        File::put(public_path('uploads/Courses/'.$own), 'x');

        try {
            $course = $this->course(['img' => $own]);
            $this->assertSame(asset('uploads/Courses/'.$own), $course->imageUrl());
        } finally {
            File::delete(public_path('uploads/Courses/'.$own));
        }
    }

    public function test_a_trainer_with_no_photo_draws_the_shipped_one_in_the_card(): void
    {
        $course = $this->course(['img' => '']);
        $course->Trainer->update(['img' => '']);

        $this->assertSame(asset(DefaultImages::TRAINER_PLACEHOLDER), $course->Trainer->fresh()->photoUrl());

        $this->get(route('front.courses.category', $course->category_id))
            ->assertOk()
            ->assertSee(asset(DefaultImages::TRAINER_PLACEHOLDER), false);
    }

    public function test_an_uploaded_trainer_default_is_used_before_the_shipped_one(): void
    {
        $name = $this->storeDefault('default_trainer_image');

        $course = $this->course(['img' => '']);
        $course->Trainer->update(['img' => 'gone.png']);

        $this->assertSame(asset('uploads/settings/'.$name), $course->Trainer->fresh()->photoUrl());
    }

    private function course(array $attributes = []): Course
    {
        $category = Category::factory()->create(['name' => 'Programming']);
        $trainer = Trainer::factory()->create(['name' => 'James Carter']);

        return Course::factory()->create(array_merge([
            'category_id' => $category->id,
            'trainer_id' => $trainer->id,
            'name' => 'Laravel From Scratch',
            'price' => 1500,
        ], $attributes));
    }

    /**
     * Put a file where an uploaded default lives and point the settings row at
     * it, which is what the dashboard does.
     */
    private function storeDefault(string $field): string
    {
        $name = 'test-'.$field.'.png';
        File::ensureDirectoryExists(public_path('uploads/settings'));
        File::put(public_path('uploads/settings/'.$name), 'x');

        Setting::first()->update([$field => $name]);

        return $name;
    }
}
