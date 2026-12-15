<?php

namespace Tests\Feature\Admin;

use App\Models\Course;
use App\Models\Student;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * One page that lists enrolment requests, so a decision can be made from the
 * list instead of opening each student's own page.
 */
class EnrollmentRequestQueueTest extends TestCase
{
    use RefreshDatabase;

    private function enroll(Student $student, Course $course, string $status = 'pending'): void
    {
        $student->courses()->attach($course->id, ['status' => $status]);
    }

    public function test_the_queue_lists_the_requests_waiting_for_an_answer(): void
    {
        $this->signInAsAdmin();

        $course = Course::factory()->create(['name' => 'Advanced Laravel']);
        $waiting = Student::factory()->create(['name' => 'Mona Adel', 'email' => 'mona@example.test']);
        $decided = Student::factory()->create(['name' => 'Answered Student']);

        $this->enroll($waiting, $course);
        $this->enroll($decided, Course::factory()->create(), 'approve');

        $response = $this->get(route('admin.requests.index'));

        $response->assertOk();
        $response->assertSee('Mona Adel');
        $response->assertSee('mona@example.test');
        $response->assertSee('Advanced Laravel');
        $response->assertDontSee('Answered Student');
    }

    public function test_each_row_posts_to_the_existing_approve_and_reject_routes(): void
    {
        $this->signInAsAdmin();

        $course = Course::factory()->create();
        $student = Student::factory()->create();

        $this->enroll($student, $course);

        $response = $this->get(route('admin.requests.index'));

        $response->assertSee(route('admin.students.approveCourses', [$student->id, $course->id]), false);
        $response->assertSee(route('admin.students.rejectCourses', [$student->id, $course->id]), false);
    }

    public function test_approving_from_the_queue_records_the_decision(): void
    {
        $this->signInAsAdmin();

        $course = Course::factory()->create();
        $student = Student::factory()->create();

        $this->enroll($student, $course);

        $this->from(route('admin.requests.index'))
            ->post(route('admin.students.approveCourses', [$student->id, $course->id]))
            ->assertRedirect(route('admin.requests.index'));

        $this->assertSame('approve', DB::table('course_student')
            ->where('student_id', $student->id)
            ->where('course_id', $course->id)
            ->value('status'));

        $this->get(route('admin.requests.index'))->assertDontSee($student->email);
    }

    public function test_the_queue_can_be_searched_by_student_or_course(): void
    {
        $this->signInAsAdmin();

        $laravel = Course::factory()->create(['name' => 'Laravel From Scratch']);
        $design = Course::factory()->create(['name' => 'Design Basics']);

        $mona = Student::factory()->create(['name' => 'Mona Adel', 'email' => 'mona@example.test']);
        $omar = Student::factory()->create(['name' => 'Omar Said', 'email' => 'omar@example.test']);

        $this->enroll($mona, $laravel);
        $this->enroll($omar, $design);

        $byName = $this->get(route('admin.requests.index', ['q' => 'Mona']));
        $byName->assertSee('Mona Adel');
        $byName->assertDontSee('Omar Said');

        $byEmail = $this->get(route('admin.requests.index', ['q' => 'omar@example.test']));
        $byEmail->assertSee('Omar Said');
        $byEmail->assertDontSee('Mona Adel');

        $byCourse = $this->get(route('admin.requests.index', ['q' => 'Design']));
        $byCourse->assertSee('Omar Said');
        $byCourse->assertDontSee('Mona Adel');
    }

    public function test_a_search_that_matches_nothing_says_so_in_words(): void
    {
        $this->signInAsAdmin();

        $course = Course::factory()->create(['name' => 'Laravel From Scratch']);
        $student = Student::factory()->create(['name' => 'Mona Adel']);
        $this->enroll($student, $course);

        // The empty state names what was searched for; without the key the page
        // printed "admin.requests.empty_search" at the admin instead.
        $this->get(route('admin.requests.index', ['q' => 'nothing-matches-this']))
            ->assertOk()
            ->assertSee('No requests match "nothing-matches-this".')
            ->assertDontSee('admin.requests.empty_search');
    }

    public function test_the_status_tabs_show_the_decided_requests(): void
    {
        $this->signInAsAdmin();

        $course = Course::factory()->create();
        $rejected = Student::factory()->create(['name' => 'Rejected Student', 'email' => 'rejected@example.test']);
        $waiting = Student::factory()->create(['name' => 'Waiting Student', 'email' => 'waiting@example.test']);

        $this->enroll($rejected, $course, 'reject');
        $this->enroll($waiting, $course);

        $response = $this->get(route('admin.requests.index', ['status' => 'reject']));

        $response->assertOk();
        $response->assertSee('Rejected Student');
        $response->assertDontSee('Waiting Student');
        $response->assertDontSee(route('admin.students.approveCourses', [$rejected->id, $course->id]), false);
    }

    public function test_the_answer_column_is_always_on_the_pending_tab_and_only_carries_a_report_on_the_decided_ones(): void
    {
        $this->signInAsAdmin();

        $course = Course::factory()->create(['name' => 'Advanced Laravel']);
        $waiting = Student::factory()->create(['name' => 'Mona Adel']);
        $decided = Student::factory()->create(['name' => 'Answered Student']);

        $this->enroll($waiting, $course);
        $this->enroll($decided, $course, 'approve');

        $this->get(route('admin.requests.index'))
            ->assertOk()
            ->assertSee(__('admin.requests.th_answer'))
            ->assertSee(__('admin.requests.approve'));

        // the tab label reads "Answered", so the assertion looks at the header
        // cell rather than at the word
        $this->get(route('admin.requests.index', ['status' => 'approve']))
            ->assertOk()
            ->assertDontSee('<th scope="col" class="text-end">'.__('admin.requests.th_answer').'</th>', false)
            // and the cell that used to repeat the Status column is gone too
            ->assertDontSee('<span class="cell-muted">'.__('admin.requests.answered').'</span>', false);

        DB::table('course_student')
            ->where('student_id', $decided->id)
            ->update([
                'reported_at' => now(),
                'reported_by_trainer_name' => 'Hala Mansour',
                'report_note' => 'Never attended and did not answer.',
            ]);

        $this->get(route('admin.requests.index', ['status' => 'approve']))
            ->assertOk()
            ->assertSee(__('admin.requests.th_answer'))
            ->assertSee('Hala Mansour')
            ->assertSee('Never attended and did not answer.');
    }

    public function test_the_queue_pages_through_a_long_list(): void
    {
        $this->signInAsAdmin();

        $course = Course::factory()->create();

        for ($i = 1; $i <= 17; $i++) {
            $this->enroll(Student::factory()->create(), $course);
        }

        $firstPage = $this->get(route('admin.requests.index'));
        $firstPage->assertOk();
        $firstPage->assertViewHas('requests', function ($requests) {
            return $requests->total() === 17
                && $requests->count() === 15
                && $requests->lastPage() === 2;
        });

        $secondPage = $this->get(route('admin.requests.index', ['page' => 2]));
        $secondPage->assertOk();
        $secondPage->assertViewHas('requests', function ($requests) {
            return $requests->currentPage() === 2 && $requests->count() === 2;
        });
    }

    public function test_an_unknown_status_falls_back_to_the_pending_list(): void
    {
        $this->signInAsAdmin();

        $this->get(route('admin.requests.index', ['status' => 'nonsense']))
            ->assertOk()
            ->assertViewHas('status', 'pending');
    }

    public function test_the_sidebar_shows_how_many_requests_are_waiting(): void
    {
        $this->signInAsAdmin();

        $course = Course::factory()->create();
        $this->enroll(Student::factory()->create(), $course);

        $this->get(route('admin.home'))
            ->assertOk()
            ->assertSee(route('admin.requests.index'), false)
            ->assertSee('nav-badge', false);
    }

    public function test_the_badge_the_banner_and_the_queue_tab_show_the_same_number(): void
    {
        $this->signInAsAdmin();

        $course = Course::factory()->create();

        // three waiting, one approved, one rejected: five requests in all
        foreach (range(1, 3) as $i) {
            $this->enroll(Student::factory()->create(), $course);
        }

        $this->enroll(Student::factory()->create(), Course::factory()->create(), 'approve');
        $this->enroll(Student::factory()->create(), Course::factory()->create(), 'reject');

        $dashboard = $this->get(route('admin.home'));

        $dashboard->assertViewHas('pending_requests_count', 3);
        $dashboard->assertViewHas('requests_count', 5);
        $dashboard->assertSee('<span class="nav-badge">3</span>', false);
        $dashboard->assertSee('3 of 5 requests are still waiting for an answer.', false);

        $queue = $this->get(route('admin.requests.index'));

        $queue->assertViewHas('counts', function ($counts) {
            return $counts['pending'] === 3 && $counts['approve'] === 1 && $counts['reject'] === 1 && $counts['all'] === 5;
        });

        // the tab says 3 and the list holds exactly 3, so the number is not a
        // separate sum that can drift from what is on the page
        $queue->assertViewHas('requests', function ($requests) {
            return $requests->total() === 3;
        });
        $queue->assertSee('<span class="queue-tab-count">3</span>', false);
        $queue->assertSee('<span class="nav-badge">3</span>', false);
    }

    public function test_the_badge_follows_the_requests_as_they_are_answered(): void
    {
        $this->signInAsAdmin();

        $course = Course::factory()->create();
        $student = Student::factory()->create();
        $this->enroll($student, $course);

        $this->get(route('admin.home'))->assertSee('<span class="nav-badge">1</span>', false);

        $this->from(route('admin.requests.index'))
            ->post(route('admin.students.approveCourses', [$student->id, $course->id]));

        $this->get(route('admin.home'))->assertDontSee('nav-badge', false);
    }

    public function test_every_sidebar_section_label_is_a_line_of_its_own(): void
    {
        $this->signInAsAdmin();

        $html = $this->get(route('admin.home'))->getContent();

        $document = new \DOMDocument();
        libxml_use_internal_errors(true);
        $document->loadHTML($html);
        libxml_clear_errors();

        $xpath = new \DOMXPath($document);

        $labels = $xpath->query('//nav[contains(@class, "admin-nav")]//span[contains(@class, "admin-nav-label")]');

        // Manage, Money, Settings and Account
        $this->assertSame(4, $labels->length);

        foreach ($labels as $label) {
            $this->assertSame('nav', $label->parentNode->nodeName, 'a section label is nested inside a link');
        }

        // and the Requests link is closed before the next label starts
        // (Dashboard, Key numbers, Email, Categories, Trainers, Courses,
        // Students, Certificates, Requests, Inbox, Subscribers, Waiting list,
        // Reviews, Course questions, Activity log, Revenue, Invoices, Coupons,
        // Academy settings, Rejection reasons and Profile)
        $links = $xpath->query('//nav[contains(@class, "admin-nav")]/a');
        $this->assertSame(21, $links->length);
    }

    /**
     * The order the queue keeps is the order it is worked in: the request that
     * has waited longest first. A column the address names replaces it, and the
     * address keeps the order so a filtered, sorted queue is a link.
     */
    public function test_a_column_in_the_address_puts_the_queue_in_that_order(): void
    {
        $this->signInAsAdmin();

        $course = Course::factory()->create(['name' => 'Advanced Laravel']);
        $other = Course::factory()->create(['name' => 'Basic Design']);

        $first = Student::factory()->create(['name' => 'Abeer Hassan']);
        $second = Student::factory()->create(['name' => 'Zeinab Kamal']);

        $this->enroll($first, $other);
        $this->enroll($second, $course);

        // No sort: the queue keeps its own order, oldest request first.
        $own = $this->get(route('admin.requests.index'))->assertOk()->getContent();
        $this->assertLessThan(mb_strpos($own, 'Zeinab Kamal'), mb_strpos($own, 'Abeer Hassan'), 'the queue is still worked from the oldest request');

        // A column in the address: that order, that way round.
        $ascending = $this->get(route('admin.requests.index', ['sort' => 'student']))->assertOk()->getContent();
        $this->assertLessThan(mb_strpos($ascending, 'Zeinab Kamal'), mb_strpos($ascending, 'Abeer Hassan'));

        $descending = $this->get(route('admin.requests.index', ['sort' => 'student', 'dir' => 'desc']))->assertOk()->getContent();
        $this->assertLessThan(mb_strpos($descending, 'Abeer Hassan'), mb_strpos($descending, 'Zeinab Kamal'));

        // The header says which column the table is ordered by, and the link on
        // it turns the order round.
        $this->assertStringContainsString('aria-sort="ascending"', $ascending);
        $this->assertStringContainsString('dir=desc', $ascending);
    }

    public function test_a_column_the_page_does_not_offer_is_ignored(): void
    {
        $this->signInAsAdmin();

        $course = Course::factory()->create();
        $student = Student::factory()->create(['name' => 'Mona Adel']);
        $this->enroll($student, $course);

        $page = $this->get(route('admin.requests.index', ['sort' => 'answer', 'dir' => 'desc']))->assertOk();

        // Nothing was ordered by it, so no header claims to be sorted.
        $page->assertDontSee('aria-sort="ascending"', false);
        $page->assertDontSee('aria-sort="descending"', false);
    }

    public function test_the_order_survives_a_filter_and_a_page(): void
    {
        $this->signInAsAdmin();

        foreach (['Abeer', 'Basma', 'Camila', 'Dalia', 'Eman', 'Faten', 'Ghada', 'Hana', 'Ilham', 'Jana', 'Kamla', 'Laila', 'Maha', 'Nada', 'Ola', 'Perihan'] as $index => $name) {
            $this->enroll(Student::factory()->create(['name' => $name]), Course::factory()->create());
        }

        $page = $this->get(route('admin.requests.index', ['sort' => 'student', 'dir' => 'asc']))->assertOk()->getContent();

        // The filter form carries the order, so a search keeps it.
        $this->assertStringContainsString('name="sort" value="student"', $page);
        $this->assertStringContainsString('name="dir" value="asc"', $page);

        // And so does the pager: a second page of a sorted list is still sorted.
        $this->assertStringContainsString('sort=student', $page);
    }
}
