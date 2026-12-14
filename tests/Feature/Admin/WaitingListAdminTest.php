<?php

namespace Tests\Feature\Admin;

use App\Models\Admin;
use App\Models\Course;
use App\Models\Student;
use App\Models\WaitingListEntry;
use App\Notifications\PlaceOffered;
use App\Notifications\WaitingListEnded;
use App\Services\WaitingList\WaitingList;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/**
 * The dashboard's view of the queues in front of the full courses.
 *
 * The page has to answer, without opening anything else: who is waiting for
 * this course and in what order, how each of them joined, and what happened to
 * the people who were offered a place. The two actions on it are offering the
 * next place by hand and taking somebody off a queue.
 */
class WaitingListAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedSiteWideContent();
    }

    public function test_the_queue_is_listed_in_the_order_the_places_will_be_offered(): void
    {
        $course = $this->fullCourse();
        $this->wait($course, 'First Waiter');
        $this->travel(5)->minutes();
        $this->wait($course, 'Second Waiter');
        $this->travel(5)->minutes();
        $this->wait($course, 'Third Waiter');

        $this->signInAsAdmin();

        $response = $this->withSession(['locale' => 'en'])->get(route('admin.waiting-list.index'))->assertOk();

        $content = $response->getContent();
        $first = strpos($content, 'First Waiter');
        $second = strpos($content, 'Second Waiter');
        $third = strpos($content, 'Third Waiter');

        $this->assertNotFalse($first);
        $this->assertTrue($first < $second && $second < $third, 'the queue is printed in the order it will be worked');

        // The panel says how many are in the queue, and the position is printed
        // beside each name.
        $response->assertSee('3 in the queue');
        $this->assertSame(
            [1, 2, 3],
            WaitingListEntry::orderBy('joined_at')->orderBy('id')->get()
                ->map(fn ($entry) => WaitingListEntry::positionOf($entry))->all()
        );
    }

    public function test_the_page_says_how_each_student_joined(): void
    {
        $course = $this->fullCourse();
        $fromCoursePage = $this->student();
        $fromTheirList = $this->student();

        $this->joinFrom($course, $fromCoursePage, WaitingListEntry::SOURCE_COURSE_PAGE);
        $this->joinFrom($course, $fromTheirList, WaitingListEntry::SOURCE_ENROLLMENTS);

        $this->signInAsAdmin();

        $this->withSession(['locale' => 'en'])
            ->get(route('admin.waiting-list.index'))
            ->assertOk()
            ->assertSee('Course page')
            ->assertSee('Enrollments page');
    }

    public function test_an_admin_can_offer_the_next_place_by_hand(): void
    {
        Notification::fake();

        $course = $this->fullCourse();
        $waiting = $this->student(['name' => 'Waiting Student']);
        $this->joinFrom($course, $waiting, WaitingListEntry::SOURCE_COURSE_PAGE);

        // A place is free but nothing has offered it: the path that took the
        // student off the course did not go through the app, which is exactly
        // the case this button exists for.
        DB::table('course_student')->where('course_id', $course->id)->delete();

        $this->signInAsAdmin();

        $this->from(route('admin.waiting-list.index'))
            ->post(route('admin.waiting-list.offer', $course->id))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status');

        $this->assertSame(WaitingListEntry::OFFERED, WaitingListEntry::where('student_id', $waiting->id)->first()->status);
        Notification::assertSentTo($waiting, PlaceOffered::class);
    }

    public function test_offering_by_hand_offers_every_free_place_and_says_how_many(): void
    {
        Notification::fake();

        $course = $this->fullCourse();
        $first = $this->student();
        $second = $this->student();

        $this->joinFrom($course, $first, WaitingListEntry::SOURCE_COURSE_PAGE);
        $this->joinFrom($course, $second, WaitingListEntry::SOURCE_COURSE_PAGE);

        DB::table('course_student')->where('course_id', $course->id)->delete();
        $course->update(['capacity' => 2]);

        $this->signInAsAdmin();

        $this->from(route('admin.waiting-list.index'))
            ->post(route('admin.waiting-list.offer', $course->id))
            ->assertSessionHas('status', '2 places were offered to the front of the queue.');

        $this->assertSame(2, WaitingListEntry::where('status', WaitingListEntry::OFFERED)->count());
    }

    public function test_the_button_says_when_there_is_nothing_to_offer(): void
    {
        $course = $this->fullCourse();
        $this->joinFrom($course, $this->student(), WaitingListEntry::SOURCE_COURSE_PAGE);

        $this->signInAsAdmin();

        // Full, with somebody waiting: there is no place to hand over yet.
        $this->from(route('admin.waiting-list.index'))
            ->post(route('admin.waiting-list.offer', $course->id))
            ->assertSessionHas('error');
    }

    public function test_an_admin_can_take_someone_off_the_queue_and_they_are_told(): void
    {
        Notification::fake();

        $course = $this->fullCourse();
        $student = $this->student();
        $this->joinFrom($course, $student, WaitingListEntry::SOURCE_COURSE_PAGE);

        $entry = WaitingListEntry::where('student_id', $student->id)->first();

        $this->signInAsAdmin();

        $this->from(route('admin.waiting-list.index'))
            ->post(route('admin.waiting-list.remove', $entry->id))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status');

        $this->assertSame(WaitingListEntry::LEFT, $entry->fresh()->status);
        Notification::assertSentTo($student, WaitingListEnded::class);
    }

    public function test_an_offer_that_ran_out_is_found_under_its_own_tab(): void
    {
        $course = $this->fullCourse();
        $student = $this->student(['name' => 'Lapsed Student']);
        $this->joinFrom($course, $student, WaitingListEntry::SOURCE_COURSE_PAGE);

        $entry = WaitingListEntry::where('student_id', $student->id)->first();
        $entry->forceFill([
            'status' => WaitingListEntry::OFFERED,
            'offered_at' => now(),
            'offer_expires_at' => now()->addHour(),
        ])->save();

        $this->travel(2)->hours();
        app(WaitingList::class)->lapseExpired();

        $this->signInAsAdmin();

        $this->withSession(['locale' => 'en'])
            ->get(route('admin.waiting-list.index'))
            ->assertOk()
            ->assertDontSee('Lapsed Student');

        $this->withSession(['locale' => 'en'])
            ->get(route('admin.waiting-list.index', ['state' => 'lapsed']))
            ->assertOk()
            ->assertSee('Lapsed Student')
            ->assertSee('Offer ended');
    }

    public function test_the_queue_page_and_its_actions_belong_to_the_dashboard(): void
    {
        $course = $this->fullCourse();
        $student = $this->student();
        $this->joinFrom($course, $student, WaitingListEntry::SOURCE_COURSE_PAGE);
        $entry = WaitingListEntry::where('student_id', $student->id)->first();

        // Nobody signed in: the dashboard sends them to its own login.
        $this->get(route('admin.waiting-list.index'))->assertRedirect(route('admin.login'));

        // A student's own session is not an admin one.
        $this->actingAs($student, 'student');
        $this->get(route('admin.waiting-list.index'))->assertRedirect(route('admin.login'));
        $this->post(route('admin.waiting-list.remove', $entry->id))->assertRedirect(route('admin.login'));

        $this->assertSame(WaitingListEntry::WAITING, $entry->fresh()->status);
    }

    public function test_the_page_reads_in_arabic(): void
    {
        $course = $this->fullCourse(['name' => 'دورة كاملة']);
        $this->joinFrom($course, $this->student(), WaitingListEntry::SOURCE_COURSE_PAGE);

        $this->signInAsAdmin();

        $response = $this->withSession(['locale' => 'ar'])
            ->get(route('admin.waiting-list.index'))
            ->assertOk();

        $response->assertSee('قوائم الانتظار');
        $response->assertSee('في القائمة');
        $response->assertSee('صفحة الدورة');
        $response->assertDontSee('In the queue');
        $this->assertStringNotContainsString('waiting_list.', $response->getContent(), 'no translation key reached the page');
    }

    /**
     * A course with one place and a student already on it: full, so a queue can
     * be joined.
     */
    public function test_the_course_filter_offers_the_courses_a_queue_can_form_in(): void
    {
        $this->signInAsAdmin();

        // A course with places left has no queue yet, and is still a course the
        // admin can narrow the page by.
        $open = Course::factory()->create(['name' => 'Open Course With Room', 'capacity' => 10]);
        $archived = Course::factory()->create(['name' => 'Archived Course', 'capacity' => 10, 'archived_at' => now()]);
        $unlimited = Course::factory()->create(['name' => 'Unlimited Course', 'capacity' => null]);

        $response = $this->get(route('admin.waiting-list.index'));

        $response->assertOk();
        $response->assertSee($open->name);
        // a queue cannot form in front of either of these
        $response->assertDontSee($archived->name);
        $response->assertDontSee($unlimited->name);
    }

    public function test_a_course_that_already_has_a_queue_stays_offered_after_it_is_archived(): void
    {
        $course = $this->fullCourse(['name' => 'Course Now Archived']);
        $this->wait($course, 'Still Waiting');
        $course->update(['archived_at' => now()]);

        $this->signInAsAdmin();

        $this->get(route('admin.waiting-list.index'))
            ->assertOk()
            ->assertSee($course->name);
    }

    private function fullCourse(array $attributes = []): Course
    {
        $course = Course::factory()->create(array_merge(['capacity' => 1], $attributes));

        DB::table('course_student')->insert([
            'course_id' => $course->id,
            'student_id' => Student::factory()->create()->id,
            'status' => 'approve',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $course;
    }

    private function student(array $attributes = []): Student
    {
        return Student::factory()->create(array_merge([
            'email_verified_at' => now(),
        ], $attributes));
    }

    private function wait(Course $course, string $name): void
    {
        $this->joinFrom($course, $this->student(['name' => $name]), WaitingListEntry::SOURCE_COURSE_PAGE);
    }

    private function joinFrom(Course $course, Student $student, string $source): void
    {
        $payload = $source === WaitingListEntry::SOURCE_ENROLLMENTS ? ['from' => WaitingListEntry::SOURCE_ENROLLMENTS] : [];

        $this->actingAs($student, 'student')
            ->post(route('student.waiting-list.join', $course->id), $payload)
            ->assertSessionHasNoErrors();

        // Leave the admin guard alone for the test that signs in afterwards.
        $this->app['auth']->forgetGuards();
    }
}
