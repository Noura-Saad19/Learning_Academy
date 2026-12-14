<?php

namespace Tests\Feature\Student;

use App\Models\Admin;
use App\Models\Course;
use App\Models\Student;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class StudentEnrollmentsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedSiteWideContent();
    }

    public function test_a_guest_is_sent_to_the_student_login_page(): void
    {
        $this->get(route('student.enrollments'))
            ->assertRedirect(route('student.login'));
    }

    public function test_a_student_sees_their_requests_and_their_statuses(): void
    {
        $student = $this->student();

        $pending = Course::factory()->create(['name' => 'Laravel From Scratch']);
        $approved = Course::factory()->create(['name' => 'Advanced PHP']);
        $rejected = Course::factory()->create(['name' => 'UI Basics']);

        $student->courses()->attach($pending->id, ['status' => 'pending']);
        $student->courses()->attach($approved->id, ['status' => 'approve']);
        $student->courses()->attach($rejected->id, ['status' => 'reject']);

        $response = $this->actingAs($student, 'student')->get(route('student.enrollments'));

        $response->assertOk();
        $response->assertSee('Laravel From Scratch');
        $response->assertSee('Advanced PHP');
        $response->assertSee('UI Basics');
        $response->assertSee('Pending');
        $response->assertSee('Approved');
        $response->assertSee('Rejected');
        $response->assertSee('academy-status--pending');
        $response->assertSee('academy-status--approve');
        $response->assertSee('academy-status--reject');
        $response->assertSee('academy-table-action--danger');
        $response->assertSee(route('student.reviews.edit', $approved->id));
        $response->assertDontSee(route('student.reviews.edit', $pending->id));
    }

    public function test_a_student_does_not_see_another_students_requests(): void
    {
        $student = $this->student();
        $other = Student::create([
            'name' => 'Other Student',
            'email' => 'other@example.com',
            'password' => Hash::make('secret-password'),
            'email_verified_at' => now(),
        ]);

        $ownCourse = Course::factory()->create(['name' => 'My Own Course']);
        $otherCourse = Course::factory()->create(['name' => 'Someone Elses Course']);

        $student->courses()->attach($ownCourse->id, ['status' => 'pending']);
        $other->courses()->attach($otherCourse->id, ['status' => 'pending']);

        $response = $this->actingAs($student, 'student')->get(route('student.enrollments'));

        $response->assertOk();
        $response->assertSee('My Own Course');
        $response->assertDontSee('Someone Elses Course');
    }

    public function test_a_student_without_requests_sees_the_empty_state(): void
    {
        $response = $this->actingAs($this->student(), 'student')->get(route('student.enrollments'));

        $response->assertOk();
        $response->assertSee('No requests yet');
        $response->assertSee('Browse the courses');
    }

    public function test_the_page_shows_the_date_each_request_was_made(): void
    {
        $student = $this->student();
        $course = Course::factory()->create(['name' => 'Laravel From Scratch']);

        $student->courses()->attach($course->id, [
            'status' => 'pending',
            'created_at' => now()->subDays(3),
            'updated_at' => now()->subDays(3),
        ]);

        $response = $this->actingAs($student, 'student')->get(route('student.enrollments'));

        $response->assertOk();
        $response->assertSee('Requested');
        $response->assertSee(now()->subDays(3)->format('d M Y'));
    }

    public function test_a_student_can_cancel_a_request_that_is_still_pending(): void
    {
        $student = $this->student();
        $course = Course::factory()->create(['name' => 'Laravel From Scratch']);
        $student->courses()->attach($course->id, ['status' => 'pending']);

        $response = $this->actingAs($student, 'student')
            ->from(route('student.enrollments'))
            ->post(route('student.enrollments.cancel', $course->id));

        $response->assertRedirect(route('student.enrollments'));
        $response->assertSessionHas('status', 'Your request for Laravel From Scratch was cancelled.');
        $this->assertDatabaseMissing('course_student', [
            'student_id' => $student->id,
            'course_id' => $course->id,
        ]);
    }

    public function test_a_request_that_was_already_answered_cannot_be_cancelled(): void
    {
        $student = $this->student();
        $approved = Course::factory()->create();
        $rejected = Course::factory()->create();
        $student->courses()->attach($approved->id, ['status' => 'approve']);
        $student->courses()->attach($rejected->id, ['status' => 'reject']);

        foreach ([$approved, $rejected] as $course) {
            $response = $this->actingAs($student, 'student')
                ->from(route('student.enrollments'))
                ->post(route('student.enrollments.cancel', $course->id));

            $response->assertRedirect(route('student.enrollments'));
            $response->assertSessionHasErrors('enrollment');
            $this->assertDatabaseHas('course_student', [
                'student_id' => $student->id,
                'course_id' => $course->id,
            ]);
        }
    }

    public function test_a_student_cannot_cancel_a_request_belonging_to_someone_else(): void
    {
        $student = $this->student();
        $other = Student::create([
            'name' => 'Other Student',
            'email' => 'other@example.com',
            'password' => Hash::make('secret-password'),
            'email_verified_at' => now(),
        ]);

        $course = Course::factory()->create();
        $other->courses()->attach($course->id, ['status' => 'pending']);

        $this->actingAs($student, 'student')
            ->post(route('student.enrollments.cancel', $course->id))
            ->assertNotFound();

        $this->assertDatabaseHas('course_student', [
            'student_id' => $other->id,
            'course_id' => $course->id,
        ]);
    }

    public function test_the_cancel_button_is_only_offered_for_pending_requests(): void
    {
        $student = $this->student();
        $pending = Course::factory()->create(['name' => 'Waiting Course']);
        $approved = Course::factory()->create(['name' => 'Approved Course']);

        $student->courses()->attach($pending->id, ['status' => 'pending']);
        $student->courses()->attach($approved->id, ['status' => 'approve']);

        $response = $this->actingAs($student, 'student')->get(route('student.enrollments'));

        $response->assertOk();
        $this->assertSame(1, substr_count($response->getContent(), 'Cancel request'));
    }

    public function test_a_guest_cannot_cancel_a_request(): void
    {
        $course = Course::factory()->create();

        $this->post(route('student.enrollments.cancel', $course->id))
            ->assertRedirect(route('student.login'));
    }

    public function test_an_admin_session_does_not_open_the_student_area(): void
    {
        $admin = Admin::factory()->create();

        $this->actingAs($admin, 'admin')
            ->get(route('student.enrollments'))
            ->assertRedirect(route('student.login'));
    }

    public function test_a_student_can_narrow_their_own_requests_by_status_and_course_name(): void
    {
        $student = $this->student();
        $pending = Course::factory()->create(['name' => 'Laravel From Scratch']);
        $approved = Course::factory()->create(['name' => 'Advanced PHP']);
        $student->courses()->attach($pending->id, ['status' => 'pending']);
        $student->courses()->attach($approved->id, ['status' => 'approve']);

        $this->actingAs($student, 'student')
            ->get(route('student.enrollments', ['status' => 'approve']))
            ->assertOk()
            ->assertSee('Advanced PHP')
            ->assertDontSee('Laravel From Scratch');

        $this->actingAs($student, 'student')
            ->get(route('student.enrollments', ['q' => 'Laravel']))
            ->assertOk()
            ->assertSee('Laravel From Scratch')
            ->assertDontSee('Advanced PHP');
    }

    public function test_a_filter_never_reaches_another_students_requests(): void
    {
        $student = $this->student();
        $other = Student::create([
            'name' => 'Other Student',
            'email' => 'filtered-other@example.com',
            'password' => Hash::make('secret-password'),
            'email_verified_at' => now(),
        ]);

        $mine = Course::factory()->create(['name' => 'My Approved Course']);
        $theirs = Course::factory()->create(['name' => 'Their Approved Course']);
        $student->courses()->attach($mine->id, ['status' => 'approve']);
        $other->courses()->attach($theirs->id, ['status' => 'approve']);

        $this->actingAs($student, 'student')
            ->get(route('student.enrollments', ['status' => 'approve']))
            ->assertOk()
            ->assertSee('My Approved Course')
            ->assertDontSee('Their Approved Course');
    }

    public function test_an_empty_filtered_list_says_so_instead_of_claiming_there_are_no_requests(): void
    {
        $student = $this->student();
        $course = Course::factory()->create(['name' => 'Only Course']);
        $student->courses()->attach($course->id, ['status' => 'pending']);

        $this->actingAs($student, 'student')
            ->get(route('student.enrollments', ['status' => 'approve']))
            ->assertOk()
            ->assertSee('Nothing matches these filters.')
            ->assertDontSee('No requests yet');
    }

    public function test_the_filter_bar_answers_without_reloading_the_page(): void
    {
        $student = $this->student();
        $student->courses()->attach(
            Course::factory()->create(['name' => 'Laravel From Scratch'])->id,
            ['status' => 'pending']
        );

        $response = $this->actingAs($student, 'student')->get(route('student.enrollments'));

        $response->assertOk();
        $response->assertSee('js/list-search.js', false);
        $response->assertSee('id="enrollments-listing"', false);

        // the hooks public/js/list-search.js looks for: the block a search
        // replaces, the form it reads, the line it speaks through and the link
        // it rewrites
        foreach (['data-ajax-list', 'data-list-form', 'data-list-notice',
            'data-list-part="results"', 'data-list-clear'] as $hook) {
            $response->assertSee($hook, false);
        }
    }

    public function test_the_filter_bar_is_one_row_of_controls(): void
    {
        $student = $this->student();
        $student->courses()->attach(Course::factory()->create()->id, ['status' => 'pending']);

        $response = $this->actingAs($student, 'student')->get(route('student.enrollments'));

        $response->assertOk();

        // the bar is a flex row (css/filter-bar.css): the select has to carry
        // filter-select to get a select's width, and the two buttons travel
        // together so Search is never left on a line of its own
        $response->assertSee('class="filter-bar filter-bar--site enrollment-filters mb-3"', false);
        $response->assertSee('class="form-control filter-select filter-control"', false);
        $response->assertSee('class="filter-actions"', false);
    }

    public function test_the_results_block_holds_what_a_search_replaces(): void
    {
        $student = $this->student();
        $student->courses()->attach(
            Course::factory()->create(['name' => 'Laravel From Scratch'])->id,
            ['status' => 'pending']
        );
        $student->courses()->attach(
            Course::factory()->create(['name' => 'Advanced PHP'])->id,
            ['status' => 'pending']
        );

        $content = $this->actingAs($student, 'student')
            ->get(route('student.enrollments', ['q' => 'Laravel']))
            ->assertOk()
            ->getContent();

        // the swapped block is the only thing a search sends back, so the course
        // it matched has to be inside it
        $start = strpos($content, 'data-list-part="results"');

        $this->assertNotFalse($start, 'the results block is missing');
        $this->assertStringContainsString('Laravel From Scratch', substr($content, $start));
        $this->assertStringNotContainsString('Advanced PHP', substr($content, $start));
    }

    public function test_the_clear_link_is_only_offered_while_a_filter_is_on(): void
    {
        $student = $this->student();
        $student->courses()->attach(
            Course::factory()->create(['name' => 'Only Course'])->id,
            ['status' => 'pending']
        );

        $plain = $this->actingAs($student, 'student')
            ->get(route('student.enrollments'))->assertOk();
        $this->assertMatchesRegularExpression('/data-list-clear data-list-link\s+hidden/', $plain->getContent());

        $filtered = $this->actingAs($student, 'student')
            ->get(route('student.enrollments', ['q' => 'Only']))->assertOk();
        $this->assertDoesNotMatchRegularExpression('/data-list-clear data-list-link\s+hidden/', $filtered->getContent());
    }

    public function test_the_list_notice_speaks_the_language_of_the_page(): void
    {
        $student = $this->student();
        $student->courses()->attach(Course::factory()->create()->id, ['status' => 'pending']);

        $this->actingAs($student, 'student')->withSession(['locale' => 'ar'])
            ->get(route('student.enrollments'))
            ->assertOk()
            ->assertSee('data-list-loading="جارٍ تحميل النتائج…"', false)
            ->assertSee('data-list-updated="تم تحديث النتائج."', false)
            ->assertSee('data-list-failed="تعذّر تحديث النتائج. حاول مرة أخرى."', false);
    }

    public function test_the_page_does_not_repeat_the_signed_in_students_name_and_address(): void
    {
        $student = $this->student();
        $student->courses()->attach(Course::factory()->create()->id, ['status' => 'pending']);

        $response = $this->actingAs($student, 'student')->get(route('student.enrollments'));

        $response->assertOk();

        // who is signed in belongs on the account page, and the trail and the
        // menu both lead there; the list itself is about the requests
        $response->assertDontSee('Mona Ibrahim');
        $response->assertDontSee('mona@example.com');
    }

    public function test_the_cancel_question_is_a_page_modal_that_names_the_course(): void
    {
        $student = $this->student();
        $course = Course::factory()->create(['name' => 'Programming Course 2']);
        $student->courses()->attach($course->id, ['status' => 'pending']);

        $response = $this->actingAs($student, 'student')->get(route('student.enrollments'));

        $response->assertOk();

        // the row hands the modal the course it is about, and the modal offers
        // the two answers: cancel it, or keep it
        $response->assertSee('data-confirm-cancel data-course="Programming Course 2"', false);
        $response->assertSee('<bdi data-cancel-course></bdi>', false);
        $response->assertSee('Cancel the request for', false);
        $response->assertSee('data-cancel-confirm', false);
        $response->assertSee('Keep it', false);
    }

    public function test_the_cancel_question_is_asked_in_arabic_on_an_arabic_page(): void
    {
        $student = $this->student();
        $course = Course::factory()->create(['name' => 'Programming Course 2']);
        $student->courses()->attach($course->id, ['status' => 'pending']);

        $response = $this->actingAs($student, 'student')->withSession(['locale' => 'ar'])
            ->get(route('student.enrollments'));

        $response->assertOk();
        $response->assertSee('إلغاء طلب', false);
        $response->assertSee('الاحتفاظ بالطلب', false);
        $response->assertSee('إلغاء الطلب', false);
        $response->assertSee('aria-label="إغلاق"', false);
    }

    public function test_the_actions_column_has_a_heading_of_its_own(): void
    {
        $student = $this->student();
        $course = Course::factory()->create(['name' => 'Approved Course']);
        $student->courses()->attach($course->id, ['status' => 'approve']);

        $english = $this->actingAs($student, 'student')->get(route('student.enrollments'));
        $english->assertOk();
        // The last column used to be a heading with nothing in it, so the
        // buttons sat under an empty cell.
        $english->assertSee('<th scope="col" class="actions-cell">Actions</th>', false);

        $arabic = $this->actingAs($student, 'student')->withSession(['locale' => 'ar'])
            ->get(route('student.enrollments'));
        $arabic->assertOk();
        $arabic->assertSee('<th scope="col" class="actions-cell">الإجراءات</th>', false);
    }

    public function test_a_row_puts_all_of_its_actions_in_one_cell(): void
    {
        $student = $this->student();
        $course = Course::factory()->create(['name' => 'Approved Course']);
        $student->courses()->attach($course->id, ['status' => 'approve']);

        $response = $this->actingAs($student, 'student')->get(route('student.enrollments'));
        $response->assertOk();

        $html = $response->getContent();

        // Lessons and the review link belong to the row's action group, not to
        // the columns that report the state of the request.
        $this->assertSame(1, substr_count($html, 'class="enrollment-actions"'));

        $group = substr($html, (int) strpos($html, 'class="enrollment-actions"'));
        $group = substr($group, 0, (int) strpos($group, '</td>'));
        $this->assertStringContainsString('Lessons', $group);
        $this->assertStringContainsString('Write a review', $group);
    }

    private function student(): Student
    {
        return Student::create([
            'name' => 'Mona Ibrahim',
            'email' => 'mona@example.com',
            'speciality' => 'Backend',
            'password' => Hash::make('secret-password'),
            'email_verified_at' => now(),
        ]);
    }
}
