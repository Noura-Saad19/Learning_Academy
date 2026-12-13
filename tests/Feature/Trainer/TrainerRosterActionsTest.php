<?php

namespace Tests\Feature\Trainer;

use App\Mail\CourseAnnouncement;
use App\Models\Course;
use App\Models\EnrollmentRemoval;
use App\Models\Student;
use App\Models\Trainer;
use App\Models\TrainerPermission;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * The four things a trainer can do from one course's roster: read what the
 * page is for, take a student off the course, write to everyone still on it,
 * and download the list.
 */
class TrainerRosterActionsTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'midnight-academy-472';

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_the_page_says_what_the_roster_is_and_where_waiting_requests_go(): void
    {
        $trainer = $this->trainer();
        $course = Course::factory()->for($trainer)->create(['name' => 'Laravel Basics']);
        $this->enrol($course, 'Amina Salah', 'amina@example.test', 'approve');
        $this->signIn($trainer);

        $this->get('/trainer/courses/'.$course->id)
            ->assertOk()
            ->assertSee('These are the students whose place on this course is confirmed.')
            ->assertSee('Requests still waiting are answered from the review queue.');
    }

    public function test_removing_a_student_frees_the_place_and_keeps_the_record(): void
    {
        $trainer = $this->trainer();
        // The admin grants the ability to remove students; this branch's own
        // tests are about what the roster does once a trainer holds it.
        $trainer->grantAbility(TrainerPermission::REMOVE_STUDENT);
        // One place, and it is taken: the removal is the only way back.
        $course = Course::factory()->for($trainer)->create(['name' => 'Laravel Basics', 'capacity' => 1]);
        $student = $this->enrol($course, 'Amina Salah', 'amina@example.test', 'approve');
        $this->signIn($trainer);

        $this->assertFalse($course->hasRoomForAnotherStudent());

        $this->post('/trainer/courses/'.$course->id.'/students/'.$student->id.'/remove')
            ->assertRedirect('/trainer/courses/'.$course->id)
            ->assertSessionHas('trainer_status', 'Amina Salah was removed from Laravel Basics. The place is free again.');

        $this->assertSame(0, DB::table('course_student')->where('course_id', $course->id)->count());
        $this->assertSame(0, $course->fresh()->approvedStudentCount());
        $this->assertTrue($course->fresh()->hasRoomForAnotherStudent());

        $removal = EnrollmentRemoval::firstOrFail();
        $this->assertSame('Amina Salah', $removal->student_name);
        $this->assertSame('amina@example.test', $removal->student_email);
        $this->assertSame('Laravel Basics', $removal->course_name);
        $this->assertSame('approve', $removal->status_at_removal);
        // The record keeps who ended it, and no admin did.
        $this->assertSame($trainer->name, $removal->removed_by_name);
        $this->assertNull($removal->admin_id);
    }

    public function test_the_remove_button_asks_first_and_says_the_place_is_freed(): void
    {
        $trainer = $this->trainer();
        $trainer->grantAbility(TrainerPermission::REMOVE_STUDENT);
        $course = Course::factory()->for($trainer)->create();
        $student = $this->enrol($course, 'Amina Salah', 'amina@example.test', 'approve');
        $this->signIn($trainer);

        $this->get('/trainer/courses/'.$course->id)
            ->assertOk()
            ->assertSee('onsubmit="return confirm(', false)
            ->assertSee('Their place is freed for another student.', false)
            ->assertSee(route('trainer.courses.remove', [$course->id, $student->id]), false);
    }

    public function test_a_trainer_cannot_remove_a_student_from_another_trainers_course(): void
    {
        $trainer = $this->trainer();
        // Even holding the ability, another trainer's course stays out of reach.
        $trainer->grantAbility(TrainerPermission::REMOVE_STUDENT);
        $someoneElse = $this->trainer();
        $course = Course::factory()->for($someoneElse)->create();
        $student = $this->enrol($course, 'Amina Salah', 'amina@example.test', 'approve');
        $this->signIn($trainer);

        $this->post('/trainer/courses/'.$course->id.'/students/'.$student->id.'/remove')->assertNotFound();

        $this->assertSame(1, DB::table('course_student')->where('course_id', $course->id)->count());
        $this->assertSame(0, EnrollmentRemoval::count());
    }

    public function test_a_request_still_waiting_is_answered_in_the_queue_not_removed_from_the_roster(): void
    {
        $trainer = $this->trainer();
        $trainer->grantAbility(TrainerPermission::REMOVE_STUDENT);
        $course = Course::factory()->for($trainer)->create();
        $student = $this->enrol($course, 'Waiting Person', 'waiting@example.test', 'pending');
        $this->signIn($trainer);

        $this->post('/trainer/courses/'.$course->id.'/students/'.$student->id.'/remove')
            ->assertRedirect('/trainer/courses/'.$course->id)
            ->assertSessionHas('trainer_status', 'That student is no longer on this course.');

        $this->assertSame(1, DB::table('course_student')->where('course_id', $course->id)->count());
        $this->assertSame(0, EnrollmentRemoval::count());
    }

    public function test_the_email_form_says_how_many_students_it_reaches(): void
    {
        $trainer = $this->trainer();
        $course = Course::factory()->for($trainer)->create();
        $this->enrol($course, 'Amina Salah', 'amina@example.test', 'approve');
        $this->enrol($course, 'Bassem Adel', 'bassem@example.test', 'approve');
        $this->enrol($course, 'Nour Hassan', 'nour@example.test', 'approve');
        $this->enrol($course, 'Waiting Person', 'waiting@example.test', 'pending');
        $this->enrol($course, 'Rejected Person', 'rejected@example.test', 'reject');
        $this->signIn($trainer);

        $this->get('/trainer/courses/'.$course->id)
            ->assertOk()
            ->assertSee('One message to all 3 students whose place is confirmed.')
            ->assertSee('Students whose request is still waiting or was rejected are not emailed.')
            ->assertSee(route('trainer.courses.email', $course->id), false);
    }

    public function test_a_message_goes_to_every_confirmed_student_and_nobody_else(): void
    {
        Mail::fake();
        $trainer = $this->trainer();
        $course = Course::factory()->for($trainer)->create(['name' => 'Laravel Basics']);
        $this->enrol($course, 'Amina Salah', 'amina@example.test', 'approve');
        $this->enrol($course, 'Bassem Adel', 'bassem@example.test', 'approve');
        $this->enrol($course, 'Waiting Person', 'waiting@example.test', 'pending');
        $this->enrol($course, 'Rejected Person', 'rejected@example.test', 'reject');
        $this->signIn($trainer);

        $this->post('/trainer/courses/'.$course->id.'/email', [
            'subject' => 'Room change for Saturday',
            'message' => "We move to room 4.\nBring your laptops.",
        ])->assertRedirect('/trainer/courses/'.$course->id)
            ->assertSessionHas('trainer_status', 'Message sent to 2 students.');

        Mail::assertSent(CourseAnnouncement::class, 2);
        Mail::assertSent(CourseAnnouncement::class, function (CourseAnnouncement $mail) {
            return $mail->hasTo('amina@example.test')
                && $mail->announcementSubject === 'Room change for Saturday'
                && $mail->announcementBody === "We move to room 4.\nBring your laptops."
                && $mail->course->name === 'Laravel Basics';
        });
        Mail::assertSent(CourseAnnouncement::class, function (CourseAnnouncement $mail) {
            return $mail->hasTo('bassem@example.test');
        });
        Mail::assertNotSent(CourseAnnouncement::class, function (CourseAnnouncement $mail) {
            return $mail->hasTo('waiting@example.test') || $mail->hasTo('rejected@example.test');
        });
    }

    public function test_a_message_is_written_in_each_students_own_language(): void
    {
        Mail::fake();
        $trainer = $this->trainer();
        $course = Course::factory()->for($trainer)->create();
        $this->enrol($course, 'Arabic reader', 'arabic@example.test', 'approve', now(), 'ar');
        $this->enrol($course, 'English reader', 'english@example.test', 'approve', now(), 'en');
        $this->signIn($trainer);

        $this->post('/trainer/courses/'.$course->id.'/email', [
            'subject' => 'Schedule',
            'message' => 'We start at nine.',
        ])->assertRedirect();

        Mail::assertSent(CourseAnnouncement::class, function (CourseAnnouncement $mail) {
            return $mail->hasTo('arabic@example.test') && $mail->locale === 'ar';
        });
        Mail::assertSent(CourseAnnouncement::class, function (CourseAnnouncement $mail) {
            return $mail->hasTo('english@example.test') && $mail->locale === 'en';
        });
    }

    public function test_a_message_needs_a_subject_and_some_words(): void
    {
        Mail::fake();
        $trainer = $this->trainer();
        $course = Course::factory()->for($trainer)->create();
        $this->enrol($course, 'Amina Salah', 'amina@example.test', 'approve');
        $this->signIn($trainer);

        $this->from('/trainer/courses/'.$course->id)
            ->post('/trainer/courses/'.$course->id.'/email', ['subject' => '', 'message' => ''])
            ->assertRedirect('/trainer/courses/'.$course->id)
            ->assertSessionHasErrorsIn('trainer', ['subject', 'message']);

        Mail::assertNothingSent();
    }

    public function test_a_trainer_cannot_email_another_trainers_course(): void
    {
        Mail::fake();
        $trainer = $this->trainer();
        $someoneElse = $this->trainer();
        $course = Course::factory()->for($someoneElse)->create();
        $this->enrol($course, 'Amina Salah', 'amina@example.test', 'approve');
        $this->signIn($trainer);

        $this->post('/trainer/courses/'.$course->id.'/email', [
            'subject' => 'Hello',
            'message' => 'This should not arrive.',
        ])->assertNotFound();

        Mail::assertNothingSent();
    }

    public function test_the_list_downloads_as_a_csv_named_for_the_course_and_the_date(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-13 10:15:00'));

        $trainer = $this->trainer();
        $course = Course::factory()->for($trainer)->create(['name' => 'Laravel Basics']);
        $this->enrol($course, 'Amina Salah', 'amina@example.test', 'approve', Carbon::parse('2026-12-11 09:30:00'));
        $this->enrol($course, 'سارة أحمد', 'sara@example.test', 'approve', Carbon::parse('2026-12-12 14:00:00'));
        $this->enrol($course, 'Waiting Person', 'waiting@example.test', 'pending');
        $this->enrol($course, 'Rejected Person', 'rejected@example.test', 'reject');
        $this->signIn($trainer);

        $response = $this->get('/trainer/courses/'.$course->id.'/roster.csv')->assertOk();

        $this->assertStringContainsString('roster-laravel-basics-2026-12-13.csv', $response->headers->get('content-disposition'));
        $this->assertStringContainsString('text/csv', $response->headers->get('content-type'));

        $csv = $response->streamedContent();

        // The byte order mark is what makes a spreadsheet read the Arabic
        // names as UTF-8 instead of mojibake.
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);

        $rows = $this->csvRows($csv);

        $this->assertSame(['Name', 'Email', 'Approved on'], $rows[0]);
        $this->assertSame(['Amina Salah', 'amina@example.test', '2026-12-11'], $rows[1]);
        $this->assertSame(['سارة أحمد', 'sara@example.test', '2026-12-12'], $rows[2]);
        // Four students were enrolled: only the two confirmed places are in
        // the file.
        $this->assertCount(3, $rows);
    }

    public function test_the_csv_is_written_in_the_language_the_page_is_in(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-13 10:15:00'));

        $trainer = $this->trainer();
        $course = Course::factory()->for($trainer)->create(['name' => 'دورة لارافيل']);
        $this->enrol($course, 'سارة أحمد', 'sara@example.test', 'approve', Carbon::parse('2026-12-12 14:00:00'));
        $this->signIn($trainer);

        $response = $this->withSession(['locale' => 'ar'])->get('/trainer/courses/'.$course->id.'/roster.csv')->assertOk();

        $rows = $this->csvRows($response->streamedContent());
        $this->assertSame(['الاسم', 'البريد الإلكتروني', 'تاريخ القبول'], $rows[0]);
        $this->assertSame(['سارة أحمد', 'sara@example.test', '2026-12-12'], $rows[1]);

        // The file name is still a Latin one a file system takes without
        // complaint, and it still ends with the day it was downloaded.
        $this->assertMatchesRegularExpression(
            '/filename=roster-[a-z0-9-]+-2026-12-13\.csv$/',
            $response->headers->get('content-disposition')
        );
    }

    public function test_a_trainer_cannot_download_another_trainers_roster(): void
    {
        $trainer = $this->trainer();
        $someoneElse = $this->trainer();
        $course = Course::factory()->for($someoneElse)->create();
        $this->enrol($course, 'Amina Salah', 'amina@example.test', 'approve');
        $this->signIn($trainer);

        $this->get('/trainer/courses/'.$course->id.'/roster.csv')->assertNotFound();
    }

    public function test_the_roster_actions_read_in_arabic(): void
    {
        $trainer = $this->trainer();
        $trainer->grantAbility(TrainerPermission::REMOVE_STUDENT);
        $course = Course::factory()->for($trainer)->create();
        $this->enrol($course, 'Amina Salah', 'amina@example.test', 'approve');
        $this->signIn($trainer);

        $this->withSession(['locale' => 'ar'])->get('/trainer/courses/'.$course->id)
            ->assertOk()
            ->assertSee('هؤلاء الطلاب الذين تأكّد مقعدهم في هذه الدورة.')
            ->assertSee('إزالة')
            ->assertSee('تنزيل الكشف (CSV)')
            ->assertSee('مراسلة جميع طلاب الدورة')
            ->assertSee('رسالة واحدة تصل إلى جميع الطلاب المؤكّد مقعدهم، وعددهم 1.');
    }

    /**
     * The downloaded file as rows of cells, read the way a spreadsheet reads
     * it, so the assertions are about the values and not about quoting.
     *
     * @return array<int, array<int, string>>
     */
    private function csvRows(string $csv): array
    {
        $rows = [];

        foreach (explode("\n", trim($csv)) as $index => $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }

            // The first line opens with the byte order mark.
            if ($index === 0) {
                $line = ltrim($line, "\xEF\xBB\xBF");
            }

            $rows[] = str_getcsv($line, ',', '"', '');
        }

        return $rows;
    }

    private function enrol(Course $course, string $name, string $email, string $status, ?Carbon $at = null, string $locale = 'en'): Student
    {
        $at = $at ?? now();

        $student = Student::factory()->create(['name' => $name, 'email' => $email, 'locale' => $locale]);

        DB::table('course_student')->insert([
            'course_id' => $course->id,
            'student_id' => $student->id,
            'status' => $status,
            'created_at' => $at->copy()->subDays(3),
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
