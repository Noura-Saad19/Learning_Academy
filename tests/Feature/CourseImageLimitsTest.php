<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Course;
use App\Models\Trainer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

/**
 * The course picture has a size, a dimension cap, and a stored size.
 *
 * A course card shows the picture a few hundred pixels wide, so a photograph
 * straight off a camera is a file nobody needs and a visitor still downloads.
 * The form accepts two megabytes and 3000 pixels on a side, and anything over
 * 1600 is shrunk to it on the way in.
 */
class CourseImageLimitsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedSiteWideContent();
    }

    private function adminPost(array $overrides = [])
    {
        $category = Category::factory()->create(['name' => 'Programming']);
        $trainer = Trainer::factory()->create();

        $this->signInAsAdmin();

        return $this->post(route('admin.courses.store'), array_merge([
            'name' => 'Laravel From Scratch',
            'price' => 500,
            'small_desc' => 'A first course in Laravel.',
            'desc' => 'Routing, controllers, views and a small project.',
            'category_id' => $category->id,
            'trainer_id' => $trainer->id,
            'language' => 'en',
        ], $overrides));
    }

    public function test_a_picture_over_two_megabytes_is_refused(): void
    {
        // The size the QA pass uploaded: 6.3 MB.
        $this->adminPost(['img' => UploadedFile::fake()->image('huge.png', 1200, 900)->size(6300)])
            ->assertSessionHasErrors('img');

        $this->assertSame(0, Course::count());
    }

    public function test_a_picture_larger_than_the_dimension_cap_is_refused(): void
    {
        $this->adminPost(['img' => UploadedFile::fake()->image('wide.png', 3001, 120)])
            ->assertSessionHasErrors('img');

        $this->assertSame(0, Course::count());
    }

    public function test_a_stored_picture_is_shrunk_to_the_stored_edge(): void
    {
        $this->adminPost(['img' => UploadedFile::fake()->image('big.png', 2400, 1200)])
            ->assertSessionHasNoErrors();

        $course = Course::firstOrFail();
        $path = public_path('uploads/Courses/'.$course->img);

        $this->assertFileExists($path);

        $size = getimagesize($path);
        $this->assertSame(1600, $size[0], 'the long side is the stored edge');
        $this->assertSame(800, $size[1], 'the proportions are kept');
    }

    public function test_a_picture_already_inside_the_edge_is_stored_as_it_is(): void
    {
        $this->adminPost(['img' => UploadedFile::fake()->image('small.png', 600, 400)])
            ->assertSessionHasNoErrors();

        $course = Course::firstOrFail();
        $size = getimagesize(public_path('uploads/Courses/'.$course->img));

        $this->assertSame(600, $size[0]);
        $this->assertSame(400, $size[1]);
    }

    public function test_the_trainers_form_is_held_to_the_same_limits(): void
    {
        $category = Category::factory()->create(['name' => 'Programming']);
        $trainer = Trainer::factory()->create();
        $trainer->email = 'hala.mansour@example.test';
        $trainer->password = \Illuminate\Support\Facades\Hash::make('workspace-pass-472');
        $trainer->save();

        \Illuminate\Support\Facades\Auth::forgetGuards();

        $this->post('/trainer/login', ['email' => $trainer->email, 'password' => 'workspace-pass-472'])
            ->assertRedirect('/trainer');

        $this->post(route('trainer.courses.store'), [
                'name' => 'Laravel For Beginners',
                'small_desc' => 'A first course in Laravel.',
                'desc' => 'Routing, controllers, views and a small project.',
                'category_id' => $category->id,
                'language' => 'en',
                'img' => UploadedFile::fake()->image('huge.png', 1200, 900)->size(6300),
            ])
            ->assertSessionHasErrors('img');

        $this->assertSame(0, Course::count());
    }
}
