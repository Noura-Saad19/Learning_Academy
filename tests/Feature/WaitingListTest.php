<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Course;
use App\Models\Payment;
use App\Models\Student;
use App\Models\WaitingListEntry;
use App\Notifications\PlaceOffered;
use App\Notifications\WaitingListEnded;
use App\Services\DecideEnrollment;
use App\Services\RemoveEnrollment;
use App\Support\WaitingListRules;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/**
 * The queue in front of a full course.
 *
 * The promise is small and exact: a full course is the only way in, the person
 * who has waited longest hears first, the place is held for them for a fixed
 * time, and if they do not take it the next person does. Every test here is one
 * part of that promise, including the parts that are about what a student
 * cannot do: join a course that has room, stand in two queues at once, see
 * somebody else's place, or take a place that was offered to someone else.
 */
class WaitingListTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedSiteWideContent();
    }

    public function test_a_course_that_still_has_a_place_is_asked_for_rather_than_queued_for(): void
    {
        $course = $this->course(['capacity' => 2]);
        $student = $this->student();

        $this->signIn($student);

        $this->from($this->courseUrl($course))
            ->post(route('student.waiting-list.join', $course->id))
            ->assertSessionHasErrors('waiting_list');

        $this->assertSame(0, WaitingListEntry::count());
        $this->assertStringContainsString(
            'still has places',
            session('errors')->first('waiting_list')
        );
    }

    public function test_a_full_course_is_the_only_way_into_its_queue(): void
    {
        $course = $this->course(['capacity' => 1]);
        $this->enrol($course, $this->student(), 'approve');
        $student = $this->student();

        $this->signIn($student);

        $this->from($this->courseUrl($course))
            ->post(route('student.waiting-list.join', $course->id))
            ->assertSessionHasNoErrors();

        $entry = WaitingListEntry::first();

        $this->assertSame(WaitingListEntry::WAITING, $entry->status);
        $this->assertSame($student->id, $entry->student_id);
        $this->assertSame(WaitingListEntry::SOURCE_COURSE_PAGE, $entry->source);
    }

    public function test_the_queue_is_in_the_order_people_joined(): void
    {
        $course = $this->course(['capacity' => 1]);
        $this->enrol($course, $this->student(), 'approve');

        $first = $this->student(['name' => 'First Waiter']);
        $second = $this->student(['name' => 'Second Waiter']);
        $third = $this->student(['name' => 'Third Waiter']);

        $this->join($course, $first);
        $this->travel(5)->minutes();
        $this->join($course, $second);
        $this->travel(5)->minutes();
        $this->join($course, $third);

        $this->assertSame(
            ['First Waiter', 'Second Waiter', 'Third Waiter'],
            WaitingListEntry::orderBy('joined_at')->orderBy('id')->get()->map->student->pluck('name')->all()
        );

        // Each of them is told their own place, and it is the real one.
        $this->assertSame(1, WaitingListEntry::positionOf(WaitingListEntry::where('student_id', $first->id)->first()));
        $this->assertSame(2, WaitingListEntry::positionOf(WaitingListEntry::where('student_id', $second->id)->first()));
        $this->assertSame(3, WaitingListEntry::positionOf(WaitingListEntry::where('student_id', $third->id)->first()));

        $this->signIn($second);
        $this->withSession(['locale' => 'en'])
            ->get($this->courseUrl($course))
            ->assertOk()
            ->assertSee('You are number 2 in the queue.');
    }

    public function test_a_student_already_on_the_course_cannot_join_its_queue(): void
    {
        $course = $this->course(['capacity' => 1]);
        $student = $this->student();
        $this->enrol($course, $student, 'approve');

        $this->signIn($student);

        $this->from($this->courseUrl($course))
            ->post(route('student.waiting-list.join', $course->id))
            ->assertSessionHasErrors('waiting_list');

        $this->assertSame(0, WaitingListEntry::count());
    }

    public function test_a_student_who_already_asked_for_the_course_cannot_join_its_queue(): void
    {
        $course = $this->course(['capacity' => 1]);
        $this->enrol($course, $this->student(), 'approve');
        $student = $this->student();
        $this->enrol($course, $student, 'pending');

        $this->signIn($student);

        $this->from($this->courseUrl($course))
            ->post(route('student.waiting-list.join', $course->id))
            ->assertSessionHasErrors('waiting_list');

        $this->assertSame(0, WaitingListEntry::count());
    }

    public function test_joining_twice_leaves_one_place_in_the_queue(): void
    {
        $course = $this->course(['capacity' => 1]);
        $this->enrol($course, $this->student(), 'approve');
        $student = $this->student();

        $this->join($course, $student);
        $this->join($course, $student);

        $this->assertSame(1, WaitingListEntry::count());
    }

    public function test_a_waiting_student_is_not_given_a_second_line_to_stand_in(): void
    {
        $course = $this->course(['capacity' => 1]);
        $this->enrol($course, $this->student(), 'approve');
        $student = $this->student();

        $this->join($course, $student);

        $this->signIn($student);

        $this->from($this->courseUrl($course))
            ->post(route('student.enrollments.request', $course->id))
            ->assertSessionHasErrors('enrollment');

        $this->assertSame(0, DB::table('course_student')->where('student_id', $student->id)->count());
    }

    public function test_a_place_opening_is_offered_to_the_front_and_held_for_them(): void
    {
        Notification::fake();

        $course = $this->course(['capacity' => 1]);
        $onCourse = $this->student();
        $this->enrol($course, $onCourse, 'approve');

        $front = $this->student(['name' => 'Front Of The Queue']);
        $behind = $this->student(['name' => 'Behind Her']);

        $this->join($course, $front);
        $this->join($course, $behind);

        // The academy takes the student off the course: one place is free.
        app(RemoveEnrollment::class)->handle($course, $onCourse, Admin::factory()->create());

        $frontEntry = WaitingListEntry::where('student_id', $front->id)->first();
        $behindEntry = WaitingListEntry::where('student_id', $behind->id)->first();

        $this->assertSame(WaitingListEntry::OFFERED, $frontEntry->status);
        $this->assertSame(WaitingListEntry::WAITING, $behindEntry->status);
        $this->assertNotNull($frontEntry->offered_at);
        $this->assertTrue(
            $frontEntry->offer_expires_at->between(
                now()->addHours(WaitingListRules::offerHours())->subMinute(),
                now()->addHours(WaitingListRules::offerHours())->addMinute()
            ),
            'the offer lasts the number of hours the rules say'
        );

        Notification::assertSentTo($front, PlaceOffered::class);
        Notification::assertNotSentTo($behind, PlaceOffered::class);

        // While the offer lasts the place is not free for anybody else: the
        // course is still full as far as the rest of the site is concerned.
        $this->assertTrue($course->fresh()->isFull());

        $newcomer = $this->student();
        $result = app(DecideEnrollment::class)->request($course->id, $newcomer->id);

        $this->assertSame(DecideEnrollment::REQUESTED, $result['outcome']);
        $this->assertNull($result['payment']->hold_expires_at, 'a request made while the place is held holds nothing');
    }

    public function test_taking_the_offer_creates_the_request_and_its_payment(): void
    {
        $course = $this->course(['capacity' => 1, 'price' => 1200]);
        $onCourse = $this->student();
        $this->enrol($course, $onCourse, 'approve');

        $front = $this->student();
        $this->join($course, $front);

        app(RemoveEnrollment::class)->handle($course, $onCourse, Admin::factory()->create());

        $this->signIn($front);

        $response = $this->from($this->courseUrl($course))
            ->post(route('student.waiting-list.claim', $course->id));

        $entry = WaitingListEntry::where('student_id', $front->id)->first();
        $enrolment = DB::table('course_student')->where('student_id', $front->id)->first();

        $this->assertSame(WaitingListEntry::CLAIMED, $entry->status);
        $this->assertNotNull($enrolment);
        $this->assertSame('pending', $enrolment->status);

        $payment = Payment::where('student_id', $front->id)->first();
        $this->assertNotNull($payment);
        $this->assertSame(120000, (int) $payment->amount);
        $this->assertNotNull($payment->hold_expires_at, 'the request that took the offer holds the place');

        // The student goes straight to the payment page: the place is only kept
        // while the payment window lasts.
        $response->assertRedirect();
        $this->assertStringContainsString('/pay/'.$payment->id, $response->headers->get('Location'));
    }

    public function test_an_offer_that_runs_out_goes_to_the_next_person(): void
    {
        Notification::fake();

        $course = $this->course(['capacity' => 1]);
        $onCourse = $this->student();
        $this->enrol($course, $onCourse, 'approve');

        $front = $this->student();
        $behind = $this->student();

        $this->join($course, $front);
        $this->join($course, $behind);

        app(RemoveEnrollment::class)->handle($course, $onCourse, Admin::factory()->create());

        $this->travel(WaitingListRules::offerHours() + 1)->hours();

        $this->artisan('academy:offer-waiting-places')->assertExitCode(0);

        $this->assertSame(WaitingListEntry::LAPSED, WaitingListEntry::where('student_id', $front->id)->first()->status);
        $this->assertSame(WaitingListEntry::OFFERED, WaitingListEntry::where('student_id', $behind->id)->first()->status);

        Notification::assertSentTo($front, WaitingListEnded::class);
        Notification::assertSentTo($behind, PlaceOffered::class);

        // The offer that ran out cannot be taken afterwards.
        $this->signIn($front);
        $this->from($this->courseUrl($course))
            ->post(route('student.waiting-list.claim', $course->id))
            ->assertSessionHasErrors('waiting_list');

        $this->assertSame(0, DB::table('course_student')->where('student_id', $front->id)->count());
    }

    public function test_leaving_an_offer_gives_the_place_to_the_next_person(): void
    {
        Notification::fake();

        $course = $this->course(['capacity' => 1]);
        $onCourse = $this->student();
        $this->enrol($course, $onCourse, 'approve');

        $front = $this->student();
        $behind = $this->student();

        $this->join($course, $front);
        $this->join($course, $behind);

        app(RemoveEnrollment::class)->handle($course, $onCourse, Admin::factory()->create());

        $this->signIn($front);

        $this->from($this->courseUrl($course))
            ->post(route('student.waiting-list.leave', $course->id))
            ->assertSessionHasNoErrors();

        $this->assertSame(WaitingListEntry::LEFT, WaitingListEntry::where('student_id', $front->id)->first()->status);
        $this->assertSame(WaitingListEntry::OFFERED, WaitingListEntry::where('student_id', $behind->id)->first()->status);

        Notification::assertSentTo($behind, PlaceOffered::class);
    }

    public function test_one_student_cannot_take_another_students_offer(): void
    {
        Notification::fake();

        $course = $this->course(['capacity' => 1]);
        $onCourse = $this->student();
        $this->enrol($course, $onCourse, 'approve');

        $front = $this->student();
        $behind = $this->student();

        $this->join($course, $front);
        $this->join($course, $behind);

        app(RemoveEnrollment::class)->handle($course, $onCourse, Admin::factory()->create());

        $this->signIn($behind);

        $this->from($this->courseUrl($course))
            ->post(route('student.waiting-list.claim', $course->id))
            ->assertSessionHasErrors('waiting_list');

        $this->assertSame(WaitingListEntry::OFFERED, WaitingListEntry::where('student_id', $front->id)->first()->status);
        $this->assertSame(0, DB::table('course_student')->where('student_id', $behind->id)->count());
    }

    public function test_a_student_only_ever_sees_their_own_place_in_a_queue(): void
    {
        $course = $this->course(['capacity' => 1]);
        $this->enrol($course, $this->student(), 'approve');

        $mine = $this->student(['name' => 'My Own Name']);
        $theirs = $this->student(['name' => 'Somebody Else']);

        $this->join($course, $theirs);
        $this->join($course, $mine);

        $this->signIn($mine);

        $this->withSession(['locale' => 'en'])
            ->get(route('student.enrollments'))
            ->assertOk()
            ->assertSee('2 of 2 in the queue')
            ->assertDontSee('Somebody Else');
    }

    public function test_raising_the_capacity_offers_the_place_to_the_queue(): void
    {
        Notification::fake();

        $course = $this->course(['capacity' => 1]);
        $this->enrol($course, $this->student(), 'approve');

        $front = $this->student();
        $this->join($course, $front);

        $this->signInAsAdmin();

        $this->post(route('admin.courses.update'), $this->coursePayload($course, ['capacity' => 2]))
            ->assertSessionHasNoErrors();

        $this->assertSame(WaitingListEntry::OFFERED, WaitingListEntry::where('student_id', $front->id)->first()->status);
        Notification::assertSentTo($front, PlaceOffered::class);
    }

    public function test_a_payment_that_expires_offers_the_place_to_the_queue(): void
    {
        Notification::fake();

        $course = $this->course(['capacity' => 1]);

        // A request that is holding the only place while it waits to be paid.
        $asking = $this->student();
        $this->signIn($asking);
        $this->from($this->courseUrl($course))->post(route('student.enrollments.request', $course->id));
        $this->assertNotNull(Payment::first()->hold_expires_at);

        $waiting = $this->student();
        $this->join($course, $waiting);

        $this->travel(\App\Support\PaymentRules::seatHoldHours() + 1)->hours();

        $this->artisan('payments:release-expired')->assertExitCode(0);

        $this->assertSame(WaitingListEntry::OFFERED, WaitingListEntry::where('student_id', $waiting->id)->first()->status);
        Notification::assertSentTo($waiting, PlaceOffered::class);
    }

    public function test_the_offer_is_a_bell_row_and_a_message_in_the_readers_own_language(): void
    {
        Notification::fake();

        $course = $this->course(['capacity' => 1]);
        $onCourse = $this->student();
        $this->enrol($course, $onCourse, 'approve');

        $front = $this->student(['locale' => 'ar']);
        $this->join($course, $front);

        app(RemoveEnrollment::class)->handle($course, $onCourse, Admin::factory()->create());

        Notification::assertSentTo($front, PlaceOffered::class, function (PlaceOffered $notification) use ($front) {
            $channels = $notification->via($front);
            $row = $notification->toArray($front);

            return in_array('database', $channels, true)
                && in_array('mail', $channels, true)
                && $row['kind'] === 'waiting_list_offered'
                && $row['url'] === route('student.enrollments')
                && str_contains($row['title'], 'خلا مقعد');
        });
    }

    public function test_a_course_taken_off_the_site_takes_no_one_into_its_queue(): void
    {
        $course = $this->course(['capacity' => 1]);
        $this->enrol($course, $this->student(), 'approve');
        $course->archive();

        $student = $this->student();
        $this->signIn($student);

        $this->post(route('student.waiting-list.join', $course->id))->assertSessionHasErrors('waiting_list');

        $this->assertSame(0, WaitingListEntry::count());
    }

    public function test_the_course_page_offers_the_queue_in_both_languages(): void
    {
        $course = $this->course(['capacity' => 1, 'name' => 'Full Course']);
        $this->enrol($course, $this->student(), 'approve');
        $student = $this->student();
        $this->signIn($student);

        $this->withSession(['locale' => 'en'])
            ->get($this->courseUrl($course))
            ->assertOk()
            ->assertSee('Join the waiting list');

        $this->withSession(['locale' => 'ar'])
            ->get($this->courseUrl($course))
            ->assertOk()
            ->assertSee('انضم إلى قائمة الانتظار');
    }

    public function test_the_place_an_offer_holds_is_the_place_the_request_takes(): void
    {
        $course = $this->course(['capacity' => 1, 'price' => 1200]);
        $onCourse = $this->student();
        $this->enrol($course, $onCourse, 'approve');

        $front = $this->student();
        $this->join($course, $front);

        app(RemoveEnrollment::class)->handle($course, $onCourse, Admin::factory()->create());

        // The moment the offer closes, is there already a request holding the
        // place? If the offer is closed first and the request written after,
        // there is a moment where the place counts for neither, and a competing
        // approval can take it.
        $requestExistedWhenTheOfferClosed = null;

        WaitingListEntry::updating(function (WaitingListEntry $entry) use (&$requestExistedWhenTheOfferClosed) {
            if ($entry->status === WaitingListEntry::CLAIMED) {
                $requestExistedWhenTheOfferClosed = DB::table('course_student')
                    ->where('course_id', $entry->course_id)
                    ->where('student_id', $entry->student_id)
                    ->exists();
            }
        });

        $this->signIn($front);

        $this->from($this->courseUrl($course))
            ->post(route('student.waiting-list.claim', $course->id))
            ->assertSessionHasNoErrors();

        $this->assertTrue(
            $requestExistedWhenTheOfferClosed,
            'The request has to hold the place before the offer stops holding it.'
        );

        $entry = WaitingListEntry::where('student_id', $front->id)->first();
        $payment = Payment::where('student_id', $front->id)->first();

        $this->assertSame(WaitingListEntry::CLAIMED, $entry->status);
        $this->assertNotNull($payment);
        $this->assertNotNull($payment->hold_expires_at, 'the claim holds the place it took');
    }

    public function test_an_approval_that_takes_the_place_first_leaves_the_claim_with_nothing_and_says_so(): void
    {
        $course = $this->course(['capacity' => 1, 'price' => 1200]);
        $onCourse = $this->student();
        $this->enrol($course, $onCourse, 'approve');

        $front = $this->student();
        $this->join($course, $front);

        app(RemoveEnrollment::class)->handle($course, $onCourse, Admin::factory()->create());

        // Somebody is approved into the free place before the offered student
        // takes it: the same instant, and the approval got there first.
        $late = $this->student();
        $this->enrol($course, $late, 'approve');

        $this->signIn($front);

        $response = $this->from($this->courseUrl($course))
            ->post(route('student.waiting-list.claim', $course->id));

        $response->assertSessionHasErrors('waiting_list');

        $entry = WaitingListEntry::where('student_id', $front->id)->first();

        $this->assertSame(WaitingListEntry::LAPSED, $entry->status);
        $this->assertNull(
            DB::table('course_student')->where('student_id', $front->id)->first(),
            'a claim that lost the place must not leave a request holding nothing'
        );
        $this->assertNull(Payment::where('student_id', $front->id)->first());
    }

    public function test_a_claim_that_wins_the_place_leaves_the_next_approval_with_no_room(): void
    {
        $course = $this->course(['capacity' => 1, 'price' => 1200]);
        $onCourse = $this->student();
        $this->enrol($course, $onCourse, 'approve');

        $front = $this->student();
        $this->join($course, $front);

        app(RemoveEnrollment::class)->handle($course, $onCourse, Admin::factory()->create());

        $this->signIn($front);

        $this->from($this->courseUrl($course))
            ->post(route('student.waiting-list.claim', $course->id))
            ->assertSessionHasNoErrors();

        // The claim took the last place, so an approval arriving right after it
        // finds the course full rather than giving the place away twice.
        $late = $this->student();
        $this->enrol($course, $late, 'pending');

        $outcome = app(DecideEnrollment::class)->handle($course->id, $late->id, 'approve');

        $this->assertSame(DecideEnrollment::FULL, $outcome);
        $this->assertSame('pending', DB::table('course_student')
            ->where('student_id', $late->id)->value('status'));
        $this->assertFalse($course->fresh()->hasRoomForAnotherStudent());
    }

    private function course(array $attributes = []): Course
    {
        return Course::factory()->create($attributes);
    }

    private function student(array $attributes = []): Student
    {
        return Student::factory()->create(array_merge([
            'email_verified_at' => now(),
        ], $attributes));
    }

    private function signIn(Student $student): Student
    {
        $this->actingAs($student, 'student');

        return $student;
    }

    /**
     * Put a student on the course's roster in the given state, without going
     * through a page: these tests are about the queue, not about enrolling.
     */
    private function enrol(Course $course, Student $student, string $status): void
    {
        DB::table('course_student')->insert([
            'course_id' => $course->id,
            'student_id' => $student->id,
            'status' => $status,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function join(Course $course, Student $student): void
    {
        $this->actingAs($student, 'student')
            ->post(route('student.waiting-list.join', $course->id))
            ->assertSessionHasNoErrors();
    }

    private function courseUrl(Course $course): string
    {
        return route('front.show', [$course->category_id, $course->id]);
    }

    private function coursePayload(Course $course, array $overrides = []): array
    {
        return array_merge([
            'id' => $course->id,
            'name' => $course->name,
            'price' => $course->price,
            'small_desc' => $course->small_desc,
            'desc' => $course->desc,
            'category_id' => $course->category_id,
            'trainer_id' => $course->trainer_id,
            'language' => $course->language ?: 'en',
            'capacity' => $course->capacity,
        ], $overrides);
    }
}
