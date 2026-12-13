<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Course;
use App\Models\Student;
use App\Models\Trainer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Every search and filter bar is built from the same two pieces: the row
 * (.filter-bar, or .list-filter in the trainer workspace) and .filter-control
 * on each field, select and button in it. The height, radius and label size of
 * a control come from css/filter-bar.css and nowhere else, so a button can
 * never come out shorter than the field beside it.
 *
 * These tests hold the pages to that: a control added to a bar without the
 * shared class fails here instead of shipping with its own height.
 */
class FilterBarControlsTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Every control in every bar on the page carries the shared class.
     */
    private function assertBarsShareOneControlClass(string $html, string $where): void
    {
        preg_match_all('/<form\b[^>]*class="[^"]*\b(?:filter-bar|list-filter)\b[^"]*"[^>]*>(.*?)<\/form>/s', $html, $forms);

        $this->assertNotEmpty($forms[1], $where.' should render a filter bar');

        foreach ($forms[1] as $form) {
            preg_match_all('/<(input|select|button)\b[^>]*>/i', $form, $controls);

            foreach ($controls[0] as $control) {
                if (stripos($control, 'type="hidden"') !== false) {
                    continue;
                }

                $this->assertStringContainsString(
                    'filter-control',
                    $control,
                    $where.' has a control outside the shared class: '.$control
                );
            }
        }
    }

    /**
     * The trainer workspace only lets a trainer in through its own sign-in, so
     * the tests go through it rather than acting as the model.
     */
    private function signedInTrainer(): Trainer
    {
        $trainer = Trainer::factory()->create();
        $trainer->email = 'filter-bar'.$trainer->id.'@example.test';
        $trainer->password = Hash::make('secret-password');
        $trainer->save();

        Auth::forgetGuards();
        $this->post('/trainer/login', ['email' => $trainer->email, 'password' => 'secret-password'])
            ->assertRedirect('/trainer');

        return $trainer;
    }

    public function test_the_dashboard_lists_share_one_control_class(): void
    {
        $this->signInAsAdmin();

        foreach ([
            'admin.courses.index',
            'admin.trainers.index',
            'admin.students.index',
            'admin.cats.index',
            'admin.requests.index',
            'admin.reviews.index',
        ] as $route) {
            $this->assertBarsShareOneControlClass(
                $this->get(route($route))->assertOk()->getContent(),
                $route
            );
        }
    }

    public function test_a_students_courses_bar_shares_one_control_class(): void
    {
        $this->signInAsAdmin();
        $student = Student::factory()->create();

        $this->assertBarsShareOneControlClass(
            $this->get(route('admin.students.showCourses', $student->id))->assertOk()->getContent(),
            'admin.students.showCourses'
        );
    }

    public function test_the_student_enrolments_bar_shares_one_control_class(): void
    {
        $this->seedSiteWideContent();
        $student = Student::factory()->create(['email_verified_at' => now()]);
        $course = Course::factory()->create();

        // The bar only appears once there is a request to narrow.
        DB::table('course_student')->insert([
            'course_id' => $course->id,
            'student_id' => $student->id,
            'status' => 'pending',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->assertBarsShareOneControlClass(
            $this->actingAs($student, 'student')->get(route('student.enrollments'))->assertOk()->getContent(),
            'student.enrollments'
        );
    }

    public function test_the_trainer_workspace_bars_share_one_control_class(): void
    {
        $trainer = $this->signedInTrainer();
        $course = Course::factory()->create(['trainer_id' => $trainer->id]);

        $this->assertBarsShareOneControlClass(
            $this->get(route('trainer.dashboard'))->assertOk()->getContent(),
            'trainer.dashboard'
        );

        $this->assertBarsShareOneControlClass(
            $this->get(route('trainer.courses.show', $course))->assertOk()->getContent(),
            'trainer.courses.show'
        );
    }

    public function test_the_public_catalogue_bar_shares_one_control_class(): void
    {
        $this->seedSiteWideContent();
        $category = Category::factory()->create();

        $this->assertBarsShareOneControlClass(
            $this->get(route('front.courses.category', $category->id))->assertOk()->getContent(),
            'front.courses.category'
        );
    }

    public function test_every_area_loads_the_shared_stylesheet(): void
    {
        $this->seedSiteWideContent();
        $this->signInAsAdmin();

        $this->get(route('admin.courses.index'))
            ->assertOk()
            ->assertSee('css/filter-bar.css', false);

        $this->get(route('front.courses.category', Category::factory()->create()->id))
            ->assertOk()
            ->assertSee('css/filter-bar.css', false);

        $this->signedInTrainer();

        $this->get(route('trainer.dashboard'))
            ->assertOk()
            ->assertSee('css/filter-bar.css', false);
    }

    /**
     * The height of a control is set once, in the shared stylesheet. A page
     * stylesheet that starts sizing a control inside a bar again fails here.
     */
    public function test_no_area_stylesheet_sizes_a_control_inside_a_bar(): void
    {
        $shared = file_get_contents(public_path('css/filter-bar.css'));

        $this->assertStringContainsString('.filter-control {', $shared);
        $this->assertStringContainsString('--filter-control-height: 42px', $shared);
        $this->assertStringContainsString('--filter-control-height: 38px', $shared);

        $selectors = ['.filter-bar', '.list-filter', '.search-icon-btn', '.list-filter-field', '.filter-control'];

        foreach ([
            'admin/css/admin.css',
            'trainer-assets/workspace.css',
            'front/css/style.css',
        ] as $file) {
            $css = file_get_contents(public_path($file));

            foreach ($selectors as $selector) {
                // Every rule whose selector mentions one of these, up to its
                // closing brace.
                preg_match_all('/'.preg_quote($selector, '/').'[^{}]*\{([^}]*)\}/', $css, $rules);

                foreach ($rules[1] as $body) {
                    foreach (['height:', 'block-size:'] as $property) {
                        $this->assertStringNotContainsString(
                            $property,
                            $body,
                            $file.' still sizes '.$selector.' itself: '.trim($body)
                        );
                    }
                }
            }
        }
    }
}
