<?php

namespace Tests\Feature\Trainer;

use App\Models\Course;
use App\Models\Student;
use App\Models\Trainer;
use App\Support\PagerWindow;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * The request queue when there is a real workload behind it.
 *
 * A trainer with sixty waiting requests has to be able to answer the newest
 * one without walking seven pages to find it, jump to any page instead of
 * pressing Next, and stay where they were after each decision.
 */
class TrainerQueueNavigationTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'midnight-academy-472';

    public function test_the_newest_request_is_on_the_first_page_and_the_oldest_on_the_last(): void
    {
        $trainer = $this->trainer();
        $course = Course::factory()->for($trainer)->create(['name' => 'Laravel Basics']);

        // Twelve waiting requests, one a day apart: number 12 arrived today.
        for ($i = 1; $i <= 12; $i++) {
            $this->enrollAt($course, 'Request '.str_pad((string) $i, 2, '0', STR_PAD_LEFT), now()->subDays(12 - $i));
        }

        $this->signIn($trainer);

        $this->get('/trainer')
            ->assertOk()
            ->assertSee('Request 12')
            ->assertDontSee('Request 01')
            ->assertViewHas('requests', fn ($page) => $page->pluck('student_name')->first() === 'Request 12');

        $this->get('/trainer?request_page=2')
            ->assertOk()
            ->assertSee('Request 02')
            ->assertSee('Request 01')
            ->assertDontSee('Request 12');
    }

    public function test_the_pager_prints_page_numbers_between_previous_and_next(): void
    {
        $trainer = $this->trainer();
        $course = Course::factory()->for($trainer)->create();
        $this->waitingRequests($course, 25);
        $this->signIn($trainer);

        $first = $this->get('/trainer')->assertOk()->getContent();

        // Page one: nothing to go back to, so those steps are drawn but inert.
        $this->assertStringContainsString('aria-current="page"', $first);
        $this->assertStringContainsString('aria-disabled="true"', $first);
        $this->assertStringContainsString('request_page=2#requests', $first);
        $this->assertStringContainsString('request_page=3#requests', $first);
        $this->assertStringContainsString('rel="last"', $first);

        // Page two is in the middle: every step is a real link.
        $second = $this->get('/trainer?request_page=2')->assertOk()->getContent();
        $this->assertStringContainsString('rel="first"', $second);
        $this->assertStringContainsString('rel="prev"', $second);
        $this->assertStringContainsString('rel="next"', $second);
        $this->assertStringContainsString('rel="last"', $second);
    }

    public function test_a_long_list_shows_a_window_of_numbers_with_a_gap(): void
    {
        $trainer = $this->trainer();
        $course = Course::factory()->for($trainer)->create();
        $this->waitingRequests($course, 200);
        $this->signIn($trainer);

        $html = $this->get('/trainer')->assertOk()->getContent();

        // 200 requests are twenty pages: the first page, the two after it, a
        // gap, and the last page. The remaining fifteen are two clicks away.
        $this->assertSame(4, substr_count($html, 'class="page-number'));
        $this->assertSame(1, substr_count($html, 'class="page-gap"'));
        $this->assertStringContainsString('request_page=20#requests', $html);
    }

    public function test_the_window_fills_a_gap_that_is_one_page_wide(): void
    {
        $this->assertSame([1, 2, 3, 4, 5, 6], $this->window(current: 3, last: 6));
        $this->assertSame([1, PagerWindow::GAP, 5, 6, 7, 8, 9, PagerWindow::GAP, 20], $this->window(current: 7, last: 20));
        $this->assertSame([1, PagerWindow::GAP, 8, 9, 10], $this->window(current: 10, last: 10));
    }

    public function test_a_page_past_the_end_lands_on_the_last_page_instead_of_a_dead_end(): void
    {
        $trainer = $this->trainer();
        $course = Course::factory()->for($trainer)->create();
        $this->waitingRequests($course, 25);
        for ($i = 1; $i <= 10; $i++) {
            Course::factory()->for($trainer)->create(['name' => 'Course '.$i]);
        }
        $this->signIn($trainer);

        $this->get('/trainer?request_page=99')->assertRedirect('/trainer?request_page=3#requests');
        $this->get('/trainer?course_page=99')->assertRedirect('/trainer?course_page=2#courses');
        // Both lists out of range at once: one correction, then a real page.
        $this->get('/trainer?request_page=99&course_page=99')->assertRedirect('/trainer?request_page=3&course_page=2#requests');
        $this->get('/trainer?request_page=3&course_page=2')->assertOk();
    }

    public function test_a_correction_keeps_the_course_filter_and_the_search(): void
    {
        $trainer = $this->trainer();
        $course = Course::factory()->for($trainer)->create(['name' => 'Laravel Basics']);
        $this->waitingRequests($course, 25);
        $this->signIn($trainer);

        $this->get('/trainer?q=Laravel&course='.$course->id.'&request_page=99')
            ->assertRedirect('/trainer?q=Laravel&course='.$course->id.'&request_page=3#requests');
    }

    public function test_a_decision_returns_to_the_page_it_was_made_from(): void
    {
        $trainer = $this->trainer();
        $course = Course::factory()->for($trainer)->create(['name' => 'Laravel Basics']);
        $requests = $this->waitingRequests($course, 25);
        $this->signIn($trainer);

        // The third page of the queue, where the older requests are.
        $onPageThree = $requests[count($requests) - 1];

        $this->post('/trainer/courses/'.$course->id.'/requests/'.$onPageThree->id, [
            'decision' => 'reject',
            'rejection_reason' => 'payment_window',
            'request_page' => 3,
        ])->assertRedirect('/trainer?request_page=3#requests');

        $this->post('/trainer/courses/'.$course->id.'/requests/'.$requests[0]->id, [
            'decision' => 'approve',
            'request_page' => 3,
            'course' => $course->id,
            'q' => 'Laravel',
        ])->assertRedirect('/trainer?request_page=3&course='.$course->id.'&q=Laravel#requests');
    }

    public function test_a_page_emptied_by_a_decision_falls_back_to_the_one_before_it(): void
    {
        $trainer = $this->trainer();
        $course = Course::factory()->for($trainer)->create();
        // Eleven waiting requests: page two holds exactly one of them.
        $requests = $this->waitingRequests($course, 11);
        $this->signIn($trainer);

        $this->post('/trainer/courses/'.$course->id.'/requests/'.$requests[count($requests) - 1]->id, [
            'decision' => 'reject',
            'rejection_reason' => 'payment_window',
            'request_page' => 2,
        ])->assertRedirect('/trainer?request_page=2#requests');

        // Ten are left and they fit on one page, so the page the trainer asked
        // for no longer exists and the queue sends them to the last real one.
        $this->get('/trainer?request_page=2')->assertRedirect('/trainer#requests');
    }

    public function test_the_arabic_counter_reads_in_the_right_order_and_in_arabic(): void
    {
        $trainer = $this->trainer();
        $course = Course::factory()->for($trainer)->create();
        $this->waitingRequests($course, 25);
        $this->signIn($trainer);

        $this->withSession(['locale' => 'ar'])->get('/trainer')
            ->assertOk()
            ->assertSee('1–10')
            ->assertDontSee('10–1')
            ->assertSee('من')
            ->assertDontSee(' of ')
            ->assertSee('السابق')
            ->assertSee('الأخيرة');
    }

    private function window(int $current, int $last): array
    {
        $paginator = new LengthAwarePaginator([], $last * 10, 10, $current);

        return PagerWindow::pages($paginator);
    }

    /**
     * @return Student[]
     */
    private function waitingRequests(Course $course, int $count): array
    {
        $students = [];
        for ($i = 1; $i <= $count; $i++) {
            $students[] = $this->enrollAt($course, 'Waiting '.str_pad((string) $i, 3, '0', STR_PAD_LEFT), now()->subMinutes($i));
        }

        return $students;
    }

    private function enrollAt(Course $course, string $name, Carbon $at): Student
    {
        $student = Student::factory()->create(['name' => $name]);
        DB::table('course_student')->insert([
            'course_id' => $course->id,
            'student_id' => $student->id,
            'status' => 'pending',
            'created_at' => $at,
            'updated_at' => $at,
        ]);

        return $student;
    }

    private function trainer(): Trainer
    {
        $trainer = Trainer::factory()->create();
        $trainer->email = 'trainer'.$trainer->id.'@example.test';
        $trainer->password = Hash::make(self::PASSWORD);
        $trainer->save();

        return $trainer;
    }

    private function signIn(Trainer $trainer): void
    {
        Auth::forgetGuards();
        $this->post('/trainer/login', ['email' => $trainer->email, 'password' => self::PASSWORD])->assertRedirect('/trainer');
    }
}
