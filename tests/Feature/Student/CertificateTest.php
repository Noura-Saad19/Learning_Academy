<?php

namespace Tests\Feature\Student;

use App\Models\Certificate;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\Student;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * The certificate a finished course earns: when one exists, when it stops
 * standing, and who may open it.
 *
 * The rule these tests are here to hold is one sentence: a certificate exists
 * because a student finished every lesson they were given, and for no other
 * reason. There is no route that issues one, no trainer who can hand one out,
 * and no page view that can stand in for the student's own word.
 */
class CertificateTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedSiteWideContent();
    }

    public function test_finishing_every_lesson_issues_one_certificate_and_only_one(): void
    {
        $course = Course::factory()->create(['name' => 'Laravel from the start']);
        $student = $this->studentOn($course, 'Amina Salah');
        $first = Lesson::factory()->for($course)->create(['position' => 1]);
        $second = Lesson::factory()->for($course)->create(['position' => 2]);

        $this->finish($student, $first);

        $this->assertSame(0, Certificate::query()->count(), 'One lesson of two is not a finished course.');

        $this->finish($student, $second);

        $certificate = Certificate::query()->sole();
        $this->assertSame($student->id, $certificate->student_id);
        $this->assertSame($course->id, $certificate->course_id);
        $this->assertSame('Amina Salah', $certificate->student_name);
        $this->assertSame('Laravel from the start', $certificate->course_name);
        $this->assertSame(2, $certificate->lessons_count);
        $this->assertTrue($certificate->stands());

        // The code is what a verifier types, so it has to be long enough to be
        // unguessable and free of the characters people mistype for each other.
        $this->assertSame(12, strlen($certificate->serial));
        $this->assertMatchesRegularExpression('/^[2-9ABCDEFGHJKMNPQRSTUVWXYZ]{12}$/', $certificate->serial);
        $this->assertSame(3, count(explode('-', $certificate->code())));

        // Pressing the button again says the same thing again.
        $this->finish($student, $second);
        $this->assertSame(1, Certificate::query()->count());
    }

    public function test_a_draft_lesson_is_not_part_of_what_the_student_was_given(): void
    {
        $course = Course::factory()->create();
        $student = $this->studentOn($course, 'Amina Salah');
        $first = Lesson::factory()->for($course)->create(['position' => 1]);
        $second = Lesson::factory()->for($course)->create(['position' => 2]);
        Lesson::factory()->for($course)->draft()->create(['position' => 3]);

        $this->finish($student, $first);
        $this->finish($student, $second);

        $this->assertSame(1, Certificate::query()->count());
        $this->assertSame(2, Certificate::query()->sole()->lessons_count);
    }

    public function test_a_course_with_no_lessons_never_issues_a_certificate(): void
    {
        $course = Course::factory()->create();
        $student = $this->studentOn($course, 'Amina Salah');

        $this->actingAs($student, 'student')
            ->get('/student/courses/'.$course->id)
            ->assertOk()
            ->assertDontSee(__('certificates.ready'));

        $this->assertSame(0, Certificate::query()->count());
    }

    public function test_taking_the_last_lesson_back_withdraws_the_certificate_and_finishing_it_again_brings_it_back(): void
    {
        $course = Course::factory()->create();
        $student = $this->studentOn($course, 'Amina Salah');
        $only = Lesson::factory()->for($course)->create(['position' => 1]);

        $this->finish($student, $only);
        $certificate = Certificate::query()->sole();
        $code = $certificate->serial;

        $this->actingAs($student, 'student')
            ->post('/student/lessons/'.$only->id.'/incomplete')
            ->assertRedirect();

        $withdrawn = Certificate::query()->sole();
        $this->assertTrue($withdrawn->isWithdrawn());
        $this->assertNotNull($withdrawn->withdrawn_at);
        $this->assertFalse($withdrawn->stands());

        // The page says so before showing the paper, so nobody prints it first.
        $this->actingAs($student, 'student')
            ->get('/student/certificates/'.$withdrawn->id)
            ->assertOk()
            ->assertSee(__('certificates.show.withdrawn_note', [
                'date' => $withdrawn->withdrawn_at->translatedFormat('d F Y'),
            ]));

        // Finishing it again is the same achievement, so it is the same code:
        // a link the student already sent somewhere keeps working.
        $this->finish($student, $only);

        $restored = Certificate::query()->sole();
        $this->assertTrue($restored->stands());
        $this->assertNull($restored->withdrawn_at);
        $this->assertSame($code, $restored->serial);
    }

    public function test_a_certificate_is_not_another_students_to_open(): void
    {
        $course = Course::factory()->create();
        $owner = $this->studentOn($course, 'Amina Salah');
        $stranger = $this->studentOn($course, 'Omar Adel');
        $only = Lesson::factory()->for($course)->create(['position' => 1]);

        $this->finish($owner, $only);
        $certificate = Certificate::query()->sole();

        $this->actingAs($stranger, 'student')
            ->get('/student/certificates/'.$certificate->id)
            ->assertStatus(404);
        $this->actingAs($stranger, 'student')
            ->get('/student/certificates/'.$certificate->id.'/download')
            ->assertStatus(404);

        // And a visitor with no session is sent to sign in, not shown a 404.
        auth()->guard('student')->logout();
        $this->get('/student/certificates/'.$certificate->id)->assertRedirect('/student/login');
    }

    public function test_the_download_is_a_pdf_named_after_its_code(): void
    {
        $course = Course::factory()->create();
        $student = $this->studentOn($course, 'Amina Salah');
        $only = Lesson::factory()->for($course)->create(['position' => 1]);
        $this->finish($student, $only);

        $certificate = Certificate::query()->sole();

        $response = $this->actingAs($student, 'student')
            ->get('/student/certificates/'.$certificate->id.'/download');

        $response->assertOk();
        $this->assertSame('application/pdf', $response->headers->get('Content-Type'));
        $this->assertStringContainsString($certificate->code(), $response->headers->get('Content-Disposition'));
        $this->assertSame('%PDF', substr($response->getContent(), 0, 4));
        $this->assertGreaterThan(1000, strlen($response->getContent()));
    }

    public function test_the_certificate_keeps_the_name_and_course_it_was_issued_with(): void
    {
        $course = Course::factory()->create(['name' => 'Laravel from the start']);
        $student = $this->studentOn($course, 'Amina Salah');
        $only = Lesson::factory()->for($course)->create(['position' => 1]);
        $this->finish($student, $only);

        $certificate = Certificate::query()->sole();

        // A trainer renames the course and the student fixes a typo in their own
        // name. The paper was handed over with the words it had on the day.
        $course->update(['name' => 'Laravel, renamed']);
        $student->update(['name' => 'Amina Salah Eldin']);

        $this->actingAs($student, 'student')
            ->get('/student/certificates/'.$certificate->id)
            ->assertOk()
            ->assertSee('Laravel from the start')
            ->assertSee('Amina Salah')
            ->assertDontSee('Laravel, renamed');
    }

    public function test_a_lesson_added_later_leaves_the_certificate_standing_until_the_longer_course_is_finished(): void
    {
        $course = Course::factory()->create();
        $student = $this->studentOn($course, 'Amina Salah');
        $first = Lesson::factory()->for($course)->create(['position' => 1]);
        $second = Lesson::factory()->for($course)->create(['position' => 2]);

        $this->finish($student, $first);
        $this->finish($student, $second);
        $original = Certificate::query()->sole();

        // The trainer adds a lesson. The certificate was true when it was issued
        // and stays true for the course as it stood: it is not withdrawn, and it
        // is not quietly stretched to cover a lesson the student never opened.
        $third = Lesson::factory()->for($course)->create(['position' => 3]);

        $this->assertTrue($original->fresh()->stands());
        $this->assertSame(2, $original->fresh()->lessons_count);
        $this->assertTrue($original->fresh()->courseHasGrown());

        // The student is not finished with the course as it is now, and the page
        // says so rather than showing the certificate as a finished course.
        $this->actingAs($student, 'student')
            ->get('/student/courses/'.$course->id)
            ->assertOk()
            ->assertDontSee(__('certificates.ready'));
        $this->actingAs($student, 'student')
            ->get('/student/certificates/'.$original->id)
            ->assertOk()
            ->assertSee(__('certificates.show.course_grown_note', ['now' => 3, 'lessons' => 2]));

        // Finishing the new lesson earns the longer course, and the newer paper
        // takes over from the older one without either of them disappearing.
        $this->finish($student, $third);

        $this->assertSame(2, Certificate::query()->count());
        $this->assertTrue($original->fresh()->isSuperseded());
        $current = $original->fresh()->isSuperseded()
            ? Certificate::query()->whereNull('superseded_at')->whereNull('withdrawn_at')->sole()
            : $original;
        $this->assertSame(3, $current->lessons_count);
        $this->assertNotSame($original->serial, $current->serial);
    }

    public function test_the_students_list_shows_their_own_certificates_and_nobody_elses(): void
    {
        $course = Course::factory()->create();
        $mine = $this->studentOn($course, 'Amina Salah');
        $theirs = $this->studentOn($course, 'Omar Adel');
        $only = Lesson::factory()->for($course)->create(['position' => 1]);

        $this->finish($mine, $only);
        $this->finish($theirs, $only);

        $myCode = Certificate::query()->where('student_name', 'Amina Salah')->sole()->code();
        $theirCode = Certificate::query()->where('student_name', 'Omar Adel')->sole()->code();

        $this->actingAs($mine, 'student')
            ->get('/student/certificates')
            ->assertOk()
            ->assertSee($myCode)
            ->assertDontSee($theirCode);
    }

    public function test_the_certificate_reads_in_arabic(): void
    {
        $course = Course::factory()->create(['name' => 'دورة لارافيل']);
        $student = $this->studentOn($course, 'نورا سعد');
        $only = Lesson::factory()->for($course)->create(['position' => 1]);
        $this->finish($student, $only);

        $certificate = Certificate::query()->sole();

        $this->actingAs($student, 'student')
            ->withSession(['locale' => 'ar'])
            ->get('/student/certificates/'.$certificate->id)
            ->assertOk()
            ->assertSee('شهادة إتمام')
            ->assertSee('تُمنح إلى')
            ->assertSee('نورا سعد')
            ->assertDontSee('Certificate of completion')
            ->assertDontSee('Awarded to');

        $this->actingAs($student, 'student')
            ->withSession(['locale' => 'ar'])
            ->get('/student/certificates')
            ->assertOk()
            ->assertSee('شهاداتي')
            ->assertSee('سارية')
            ->assertDontSee('Valid');
    }

    /**
     * A student on a course whose enrolment is approved, under a name a page can
     * be read for.
     */
    private function studentOn(Course $course, string $name): Student
    {
        $student = Student::factory()->create([
            'name' => $name,
            'email' => 'certificate-'.md5($name.$course->id).'@example.test',
            'password' => Hash::make('secret-password'),
            'email_verified_at' => now(),
        ]);

        DB::table('course_student')->insert([
            'course_id' => $course->id,
            'student_id' => $student->id,
            'status' => 'approve',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $student;
    }

    /**
     * The student marking a lesson finished, through the route the page posts to.
     */
    private function finish(Student $student, Lesson $lesson): void
    {
        $this->actingAs($student, 'student')
            ->post('/student/lessons/'.$lesson->id.'/complete')
            ->assertRedirect('/student/lessons/'.$lesson->id);
    }
}
