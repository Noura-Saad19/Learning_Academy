<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Course;
use App\Models\Student;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * A page that lists rows asks for what it prints in one go.
 *
 * The category page and the student's request page both print the category and
 * the trainer of every course on them. Reading those one course at a time made
 * the number of queries grow with the number of rows, so a page holding a
 * hundred courses asked the database two hundred extra times. The number of
 * queries now stays the same however many rows the page holds.
 */
class QueryCountTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedSiteWideContent();
    }

    public function test_the_category_page_does_not_run_a_query_for_every_course(): void
    {
        $category = Category::factory()->create();

        Course::factory()->count(2)->create(['category_id' => $category->id]);

        $withTwo = $this->queriesFor(function () use ($category) {
            $this->get(route('front.courses.category', $category->id))->assertOk();
        });

        Course::factory()->count(6)->create(['category_id' => $category->id]);

        $withEight = $this->queriesFor(function () use ($category) {
            $this->get(route('front.courses.category', $category->id))->assertOk();
        });

        $this->assertSame(
            $withTwo,
            $withEight,
            'six more courses on the page must not add a query'
        );
    }

    public function test_the_students_request_page_does_not_run_a_query_for_every_request(): void
    {
        $student = $this->student();

        foreach (['pending', 'approve'] as $status) {
            $student->courses()->attach(Course::factory()->create()->id, ['status' => $status]);
        }

        $withTwo = $this->queriesFor(function () use ($student) {
            $this->actingAs($student, 'student')->get(route('student.enrollments'))->assertOk();
        });

        for ($i = 0; $i < 6; $i++) {
            $student->courses()->attach(Course::factory()->create()->id, ['status' => 'pending']);
        }

        $withEight = $this->queriesFor(function () use ($student) {
            $this->actingAs($student, 'student')->get(route('student.enrollments'))->assertOk();
        });

        $this->assertSame(
            $withTwo,
            $withEight,
            'six more requests on the page must not add a query'
        );
    }

    /**
     * How many statements one request makes.
     */
    private function queriesFor(callable $request): int
    {
        DB::flushQueryLog();
        DB::enableQueryLog();

        $request();

        $count = count(DB::getQueryLog());

        DB::disableQueryLog();

        return $count;
    }

    private function student(): Student
    {
        return Student::create([
            'name' => 'Mona Ibrahim',
            'email' => 'mona@example.com',
            'speciality' => 'Backend',
            'password' => Hash::make('midnight-academy-472'),
            'email_verified_at' => now(),
        ]);
    }
}
