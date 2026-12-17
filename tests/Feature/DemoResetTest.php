<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Course;
use App\Models\Student;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

/**
 * The demo reset has to be safe to run unattended every three hours on a
 * server installed with --no-dev.
 *
 * It was not: the seeder that fills the student table went through a factory,
 * factories need Faker, Faker is a dev dependency, and on the server the reset
 * emptied the demo and then died on `Class "Faker\Factory" not found`. The
 * front page was a 500 until somebody reseeded it by hand. These tests hold
 * both halves of the fix: the demo content is written out rather than
 * generated, and the emptying and the reseeding either both happen or neither.
 */
class DemoResetTest extends TestCase
{
    use RefreshDatabase;

    private string $publicPath;

    protected function setUp(): void
    {
        parent::setUp();

        config(['demo.enabled' => true]);

        // The reset deletes the files a visitor uploaded. Point the public
        // folder at an empty directory so a test run can never delete a
        // picture this repository ships.
        $this->publicPath = sys_get_temp_dir().'/demo-reset-'.uniqid();
        File::ensureDirectoryExists($this->publicPath.'/uploads');
        $this->app->usePublicPath($this->publicPath);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->publicPath);

        parent::tearDown();
    }

    public function test_the_reset_brings_the_demo_back_without_anything_random(): void
    {
        $this->artisan('demo:reset')->assertExitCode(0);

        $this->assertGreaterThan(0, Category::count());
        $this->assertGreaterThan(0, Course::count());
        $this->assertDatabaseHas('site_contents', ['name' => 'banner']);
        $this->assertDatabaseHas('students', ['email' => 'student@learningacademy.test']);

        // Written out, not generated: the same forty students every run, and
        // no factory anywhere in the path, so the server needs no Faker.
        $this->assertDatabaseHas('students', [
            'email' => 'demo.student.01@learningacademy.test',
            'name' => 'Demo Student 01',
        ]);
        $this->assertSame(40, Student::where('email', 'like', 'demo.student.%')->count());

        // Every seeded course points at a picture this repository ships. The
        // name used to be built from the category id, so after a reset (which
        // does not put the auto-increment back) every course asked for a file
        // that does not exist and the catalogue showed the placeholder.
        foreach (Course::query()->pluck('img') as $img) {
            if ($img === null || $img === '') {
                continue;
            }

            // base_path, not public_path: this test points the public folder at
            // an empty directory so the reset cannot delete a shipped picture,
            // and what is being asserted is that the picture this repository
            // ships is the one the seeder named.
            $this->assertFileExists(base_path('public/uploads/Courses/'.$img));
        }
    }

    public function test_a_seeder_that_fails_leaves_the_previous_demo_in_place(): void
    {
        $category = Category::create(['name' => 'A category that must survive']);

        // The seeding step fails after the emptying has already run. With
        // TRUNCATE the transaction would have ended there and the demo would be
        // empty; with DELETE inside one transaction the emptying rolls back.
        $this->app->bind(DatabaseSeeder::class, fn () => new class extends DatabaseSeeder
        {
            public function run()
            {
                throw new \RuntimeException('the seeder failed on purpose');
            }
        });

        try {
            $this->artisan('demo:reset')->run();
            $this->fail('the reset was expected to fail');
        } catch (\RuntimeException $exception) {
            $this->assertSame('the seeder failed on purpose', $exception->getMessage());
        }

        $this->assertDatabaseHas('categories', ['id' => $category->id, 'name' => 'A category that must survive']);
    }
}
