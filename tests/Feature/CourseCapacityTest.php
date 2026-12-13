<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Course;
use App\Models\Student;
use App\Models\Trainer;
use App\Notifications\EnrollmentDecided;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * The last place on a course.
 *
 * A course can say how many students it takes, and a course that says nothing
 * takes as many as ask. A place is taken when a student enters the roster, so a
 * request that is still waiting, or one that was rejected, holds nothing. Two
 * approvals for the last place must not both succeed, and the one that loses
 * has to be told why in words, in the language it is reading.
 */
class CourseCapacityTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'midnight-academy-472';

    private const FULL = 'Laravel Basics is full, so no place was taken. A request that is still waiting keeps its place in the queue until a seat frees up.';

    private const FULL_ARABIC = 'دورة Laravel Basics مكتملة العدد، لذلك لم يُشغل أي مقعد. يبقى أي طلب قيد الانتظار في القائمة حتى يخلو مقعد.';

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedSiteWideContent();
    }

    public function test_a_course_with_no_capacity_takes_every_student_who_is_approved(): void
    {
        Mail::fake();
        Notification::fake();
        $trainer = $this->trainer();
        $course = Course::factory()->for($trainer)->create(['name' => 'Laravel Basics']);
        $first = $this->request($course, 'First Student');
        $second = $this->request($course, 'Second Student');
        $this->signIn($trainer);

        foreach ([$first, $second] as $student) {
            $this->post($this->decisionUrl($course, $student), ['decision' => 'approve'])
                ->assertSessionHas('status', 'Request approved. The student will be notified.');
        }

        $this->assertSame(2, $this->approved($course));
        Notification::assertSentTo($first, EnrollmentDecided::class);
        Notification::assertSentTo($second, EnrollmentDecided::class);
    }

    public function test_the_last_place_goes_to_one_approval_and_the_other_request_keeps_waiting(): void
    {
        Mail::fake();
        Notification::fake();
        $trainer = $this->trainer();
        $course = Course::factory()->for($trainer)->create(['name' => 'Laravel Basics', 'capacity' => 1]);
        $first = $this->request($course, 'First Student');
        $second = $this->request($course, 'Second Student');
        $this->signIn($trainer);

        $this->post($this->decisionUrl($course, $first), ['decision' => 'approve'])
            ->assertSessionHas('status', 'Request approved. The student will be notified.');

        $this->post($this->decisionUrl($course, $second), ['decision' => 'approve'])
            ->assertSessionHas('status', self::FULL);

        // One place, one student. The approval that lost took nothing, mailed
        // nothing, and left the request where it was.
        $this->assertSame(1, $this->approved($course));
        $this->assertSame('approve', $this->statusOf($course, $first));
        $this->assertSame('pending', $this->statusOf($course, $second));
        Notification::assertSentToTimes($first, EnrollmentDecided::class, 1);
        Notification::assertNotSentTo($second, EnrollmentDecided::class);
    }

    public function test_the_refusal_is_in_arabic_for_a_reader_using_the_arabic_interface(): void
    {
        Mail::fake();
        $trainer = $this->trainer();
        $course = Course::factory()->for($trainer)->create(['name' => 'Laravel Basics', 'capacity' => 1]);
        $first = $this->request($course, 'First Student');
        $second = $this->request($course, 'Second Student');
        $this->signIn($trainer);

        $this->post($this->decisionUrl($course, $first), ['decision' => 'approve']);

        $this->withSession(['locale' => 'ar'])
            ->post($this->decisionUrl($course, $second), ['decision' => 'approve'])
            ->assertSessionHas('status', self::FULL_ARABIC);
    }

    public function test_the_admin_queue_refuses_the_approval_that_would_overbook_the_course(): void
    {
        Mail::fake();
        $this->signInAsAdmin();
        $course = Course::factory()->create(['name' => 'Laravel Basics', 'capacity' => 1]);
        $enrolled = $this->request($course, 'Enrolled Student', 'approve');
        $waiting = $this->request($course, 'Waiting Student');

        $this->post(route('admin.students.approveCourses', [$waiting->id, $course->id]))
            ->assertRedirect()
            ->assertSessionHas('status', self::FULL);

        $this->assertSame(1, $this->approved($course));
        $this->assertSame('approve', $this->statusOf($course, $enrolled));
        $this->assertSame('pending', $this->statusOf($course, $waiting));
    }

    public function test_a_waiting_or_rejected_request_holds_no_place(): void
    {
        Mail::fake();
        $trainer = $this->trainer();
        $course = Course::factory()->for($trainer)->create(['name' => 'Laravel Basics', 'capacity' => 2]);
        $this->request($course, 'Enrolled Student', 'approve');
        $this->request($course, 'Rejected Student', 'reject');
        $waiting = $this->request($course, 'Waiting Student');
        $last = $this->request($course, 'Last Student');
        $this->signIn($trainer);

        // One of the two places is taken, so the second is still free even
        // though three students are on the list.
        $this->post($this->decisionUrl($course, $waiting), ['decision' => 'approve'])
            ->assertSessionHas('status', 'Request approved. The student will be notified.');
        $this->assertSame(2, $this->approved($course));

        $this->post($this->decisionUrl($course, $last), ['decision' => 'approve'])
            ->assertSessionHas('status', self::FULL);
        $this->assertSame(2, $this->approved($course));
    }

    public function test_a_place_freed_by_removing_a_student_can_be_taken_again(): void
    {
        Mail::fake();
        $this->signInAsAdmin();
        $course = Course::factory()->create(['name' => 'Laravel Basics', 'capacity' => 1]);
        $enrolled = $this->request($course, 'Enrolled Student', 'approve');
        $waiting = $this->request($course, 'Waiting Student');

        $this->post(route('admin.students.approveCourses', [$waiting->id, $course->id]))
            ->assertSessionHas('status', self::FULL);

        $this->post(route('admin.students.removeCourse', [$enrolled->id, $course->id]))
            ->assertRedirect();

        $this->post(route('admin.students.approveCourses', [$waiting->id, $course->id]))
            ->assertSessionHas('status', 'Request approved. The student will be notified.');
        $this->assertSame(1, $this->approved($course));
        $this->assertSame('approve', $this->statusOf($course, $waiting));
    }

    public function test_an_admin_adding_a_course_by_hand_cannot_go_past_the_capacity(): void
    {
        Mail::fake();
        $this->signInAsAdmin();
        $course = Course::factory()->create(['name' => 'Laravel Basics', 'capacity' => 1]);
        $this->request($course, 'Enrolled Student', 'approve');
        $student = Student::factory()->create(['name' => 'Assigned Student']);

        $this->post(route('admin.students.storeCourse', $student->id), ['course_id' => $course->id])
            ->assertSessionHas('status', self::FULL);

        $this->assertSame(1, $this->approved($course));
        $this->assertNull($this->statusOf($course, $student));
    }

    /**
     * The seats are counted inside the transaction that holds the course row.
     *
     * What this proves, and what it cannot: the test database is sqlite, which
     * has no row locks and drops the "for update" clause, so nothing running
     * here can show two connections interleaving. What it does show is the
     * shape that makes the lock do its work on MySQL or PostgreSQL. The first
     * statement of the approval's transaction is the course row read for
     * update, so the snapshot the count below it reads is taken only once the
     * lock has been granted; the seats are counted after that read, inside the
     * same transaction; and the roster row is written after the count, still
     * inside it. No count of the seats happens outside a transaction, so the
     * decision can never rest on a number read before the lock was taken.
     */
    public function test_the_seats_are_counted_inside_the_transaction_that_holds_the_course_row(): void
    {
        Mail::fake();
        $trainer = $this->trainer();
        $course = Course::factory()->for($trainer)->create(['name' => 'Laravel Basics', 'capacity' => 1]);
        $waiting = $this->request($course, 'Waiting Student');
        $this->signIn($trainer);

        $statements = [];
        DB::listen(function ($query) use (&$statements) {
            $statements[] = ['sql' => $query->sql, 'in_transaction' => DB::transactionLevel() > 0];
        });

        $this->post($this->decisionUrl($course, $waiting), ['decision' => 'approve'])
            ->assertSessionHas('status', 'Request approved. The student will be notified.');

        $inside = array_values(array_filter($statements, fn ($statement) => $statement['in_transaction']));
        $this->assertNotEmpty($inside, 'The approval wrote nothing inside a transaction.');

        $this->assertStringContainsString('from "courses"', $inside[0]['sql']);
        $this->assertStringContainsString('"id" = ?', $inside[0]['sql']);

        $count = $this->indexOf($inside, fn ($statement) => Str::contains($statement['sql'], 'count(*)')
            && Str::contains($statement['sql'], 'course_student'));
        $write = $this->indexOf($inside, fn ($statement) => Str::startsWith($statement['sql'], 'update "course_student"'));

        $this->assertNotNull($count, 'The seats were never counted inside the transaction.');
        $this->assertNotNull($write, 'The roster row was never written inside the transaction.');
        $this->assertGreaterThan(0, $count);
        $this->assertGreaterThan($count, $write);

        $outside = array_filter($statements, fn ($statement) => ! $statement['in_transaction']
            && Str::contains($statement['sql'], 'count(*)')
            && Str::contains($statement['sql'], 'course_student'));
        $this->assertCount(0, $outside);
    }

    public function test_the_course_form_sets_a_capacity_and_refuses_one_below_a_single_place(): void
    {
        $this->signInAsAdmin();
        $category = Category::factory()->create();
        $trainer = Trainer::factory()->create();

        $this->post(route('admin.courses.store'), $this->courseForm($category, $trainer, ['capacity' => '12']))
            ->assertRedirect(route('admin.courses.index'));
        $course = Course::where('name', 'PHP Basics')->firstOrFail();
        $this->assertSame(12, $course->capacity);

        // The field is on both forms, and the edit form shows what was saved.
        $this->get(route('admin.courses.create'))
            ->assertOk()
            ->assertSee('name="capacity"', false)
            ->assertSee('Capacity');
        $this->get(route('admin.courses.edit', $course->id))
            ->assertOk()
            ->assertSee('name="capacity"', false)
            ->assertSee('value="12"', false);

        $this->post(route('admin.courses.store'), $this->courseForm($category, $trainer, ['name' => 'No Places', 'capacity' => '0']))
            ->assertSessionHasErrors(['capacity' => 'A course that has a capacity takes at least one student. Leave it empty for no limit.']);

        $this->post(route('admin.courses.store'), $this->courseForm($category, $trainer, ['name' => 'Half a Place', 'capacity' => '5.5']))
            ->assertSessionHasErrors(['capacity' => 'The capacity has to be a whole number of students, with no decimals.']);

        // An empty box is a course with no limit, which is what every course
        // had before the column existed.
        $this->post(route('admin.courses.store'), $this->courseForm($category, $trainer, ['name' => 'No Limit', 'capacity' => '']))
            ->assertRedirect(route('admin.courses.index'));
        $this->assertNull(Course::where('name', 'No Limit')->firstOrFail()->capacity);

        $this->assertSame(2, Course::count());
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
        $this->post('/trainer/login', ['email' => $trainer->email, 'password' => self::PASSWORD])
            ->assertRedirect('/trainer');
    }

    private function request(Course $course, string $name, string $status = 'pending'): Student
    {
        $student = Student::factory()->create(['name' => $name]);

        DB::table('course_student')->insert([
            'course_id' => $course->id,
            'student_id' => $student->id,
            'status' => $status,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $student;
    }

    private function decisionUrl(Course $course, Student $student): string
    {
        return '/trainer/courses/'.$course->id.'/requests/'.$student->id;
    }

    private function approved(Course $course): int
    {
        return DB::table('course_student')->where('course_id', $course->id)->where('status', 'approve')->count();
    }

    private function statusOf(Course $course, Student $student): ?string
    {
        return DB::table('course_student')
            ->where('course_id', $course->id)
            ->where('student_id', $student->id)
            ->value('status');
    }

    /**
     * @param  array<int, array<string, mixed>>  $statements
     */
    private function indexOf(array $statements, callable $matches): ?int
    {
        foreach ($statements as $index => $statement) {
            if ($matches($statement)) {
                return $index;
            }
        }

        return null;
    }

    /**
     * @return array<string, mixed>
     */
    private function courseForm(Category $category, Trainer $trainer, array $overrides = []): array
    {
        return $overrides + [
            'name' => 'PHP Basics',
            'price' => '1500',
            'small_desc' => 'Start with PHP',
            'desc' => 'A longer description of the course.',
            'category_id' => $category->id,
            'trainer_id' => $trainer->id,
            'language' => 'en',
            'img' => UploadedFile::fake()->image('course.png'),
        ];
    }
}
