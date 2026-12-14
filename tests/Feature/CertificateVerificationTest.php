<?php

namespace Tests\Feature;

use App\Models\Certificate;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\Student;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Checking a certificate without an account.
 *
 * This is the page an employer opens from the line printed at the bottom of the
 * paper, so it has to work for a stranger, answer for a code that was never
 * issued, and say honestly when a certificate was withdrawn or replaced. What it
 * must never do is confirm that some other certificate exists.
 */
class CertificateVerificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedSiteWideContent();
    }

    public function test_a_genuine_certificate_is_confirmed_for_a_visitor_with_no_account(): void
    {
        $certificate = $this->issued('Amina Salah', 'Laravel from the start');

        $this->get('/verify/'.$certificate->code())
            ->assertOk()
            ->assertSee(__('certificates.verify.genuine_title'))
            ->assertSee('Amina Salah')
            ->assertSee('Laravel from the start')
            ->assertSee('Learning Academy')
            ->assertSee($certificate->code());
    }

    public function test_a_code_that_was_never_issued_is_not_confirmed(): void
    {
        $this->issued('Amina Salah', 'Laravel from the start');

        $this->get('/verify/ZZZZZZZZZZZZ')
            ->assertStatus(404)
            ->assertSee(__('certificates.verify.not_found_title'))
            ->assertSee('ZZZZ-ZZZZ-ZZZZ')
            ->assertDontSee(__('certificates.verify.genuine_title'));
    }

    public function test_the_code_has_to_match_exactly(): void
    {
        $certificate = $this->issued('Amina Salah', 'Laravel from the start');
        $serial = $certificate->serial;

        // One character changed is a different certificate, and there is none.
        $wrong = ($serial[0] === '2' ? '3' : '2').substr($serial, 1);

        $this->get('/verify/'.$wrong)->assertStatus(404);
        $this->get('/verify/'.$serial)->assertOk();

        // A code that is the right shape but short of a character is answered
        // without asking the database at all.
        $this->get('/verify/'.substr($serial, 0, 11))->assertStatus(404);
    }

    public function test_codes_are_random_rather_than_numbers_in_order(): void
    {
        $serials = [];

        foreach (['Amina Salah', 'Omar Adel', 'Sara Fathy'] as $name) {
            $serials[] = $this->issued($name, 'Laravel from the start')->serial;
        }

        $this->assertCount(3, array_unique($serials));

        foreach ($serials as $serial) {
            $this->assertMatchesRegularExpression('/^[2-9ABCDEFGHJKMNPQRSTUVWXYZ]{12}$/', $serial);
            $this->assertFalse(ctype_digit($serial), 'A number in order can be walked one at a time.');
        }

        // Nothing about one code says what the next one is: the three share no
        // long run of characters, which three counters would.
        $this->assertLessThan(9, strlen($this->longestCommonRun($serials[0], $serials[1])));
        $this->assertLessThan(9, strlen($this->longestCommonRun($serials[1], $serials[2])));
    }

    public function test_a_withdrawn_certificate_is_reported_as_withdrawn_rather_than_genuine(): void
    {
        $course = Course::factory()->create(['name' => 'Laravel from the start']);
        $student = $this->studentOn($course, 'Amina Salah');
        $only = Lesson::factory()->for($course)->create(['position' => 1]);

        $this->finish($student, $only);
        $certificate = Certificate::query()->sole();

        $this->actingAs($student, 'student')->post('/student/lessons/'.$only->id.'/incomplete');

        $this->get('/verify/'.$certificate->code())
            ->assertOk()
            ->assertSee(__('certificates.verify.withdrawn_title'))
            ->assertSee('Amina Salah')
            ->assertDontSee(__('certificates.verify.genuine_title'));
    }

    public function test_a_certificate_for_a_course_that_grew_is_confirmed_and_says_so(): void
    {
        $course = Course::factory()->create(['name' => 'Laravel from the start']);
        $student = $this->studentOn($course, 'Amina Salah');
        $first = Lesson::factory()->for($course)->create(['position' => 1]);
        $second = Lesson::factory()->for($course)->create(['position' => 2]);

        $this->finish($student, $first);
        $this->finish($student, $second);
        $certificate = Certificate::query()->sole();

        Lesson::factory()->for($course)->create(['position' => 3]);

        $this->get('/verify/'.$certificate->code())
            ->assertOk()
            ->assertSee(__('certificates.verify.genuine_title'))
            ->assertSee(__('certificates.verify.grown_note', ['now' => 3, 'lessons' => 2]));
    }

    public function test_a_replaced_certificate_points_at_the_newer_one(): void
    {
        $course = Course::factory()->create(['name' => 'Laravel from the start']);
        $student = $this->studentOn($course, 'Amina Salah');
        $first = Lesson::factory()->for($course)->create(['position' => 1]);
        $second = Lesson::factory()->for($course)->create(['position' => 2]);

        $this->finish($student, $first);
        $this->finish($student, $second);
        $original = Certificate::query()->sole();

        $third = Lesson::factory()->for($course)->create(['position' => 3]);
        $this->finish($student, $third);

        // The older code still answers, and answers honestly: this is the paper
        // it always was, and a newer one covers the longer course.
        $this->get('/verify/'.$original->code())
            ->assertOk()
            ->assertSee(__('certificates.verify.superseded_title'))
            ->assertSee('Amina Salah')
            ->assertDontSee(__('certificates.verify.genuine_title'));

        $newer = Certificate::query()->whereNull('superseded_at')->sole();
        $this->get('/verify/'.$newer->code())
            ->assertOk()
            ->assertSee(__('certificates.verify.genuine_title'));
    }

    public function test_the_form_sends_a_typed_code_to_its_own_page(): void
    {
        $certificate = $this->issued('Amina Salah', 'Laravel from the start');

        // Lower case and no dashes is how a code arrives when somebody types it
        // from a printed sheet: both are accepted, and the page it lands on is
        // the one that can be linked to and printed.
        $this->get('/verify?code='.strtolower($certificate->serial))
            ->assertRedirect('/verify/'.$certificate->code());

        $this->get('/verify')->assertOk()->assertSee(__('certificates.verify.heading'));
    }

    public function test_the_verification_page_reads_in_arabic(): void
    {
        $certificate = $this->issued('نورا سعد', 'دورة لارافيل');

        $this->withSession(['locale' => 'ar'])
            ->get('/verify/'.$certificate->code())
            ->assertOk()
            ->assertSee('هذه الشهادة صحيحة')
            ->assertSee('نورا سعد')
            ->assertDontSee('This certificate is genuine');

        $this->withSession(['locale' => 'ar'])
            ->get('/verify')
            ->assertOk()
            ->assertSee('التحقق من شهادة');
    }

    public function test_a_stranger_cannot_walk_the_roll_a_request_at_a_time(): void
    {
        $this->issued('Amina Salah', 'Laravel from the start');

        for ($attempt = 0; $attempt < 30; $attempt++) {
            $this->get('/verify/ZZZZZZZZZZZZ')->assertStatus(404);
        }

        // The site answers a connection that has used up its count the way it
        // answers every other public form: back to the homepage with the reason,
        // rather than a bare error page.
        $this->get('/verify/ZZZZZZZZZZZZ')->assertRedirect()->assertSessionHasErrors('form');
    }

    /**
     * A certificate earned the only way one is earned: a student finishing every
     * lesson of a course.
     */
    private function issued(string $studentName, string $courseName): Certificate
    {
        $course = Course::factory()->create(['name' => $courseName]);
        $student = $this->studentOn($course, $studentName);
        $only = Lesson::factory()->for($course)->create(['position' => 1]);

        $this->finish($student, $only);

        return Certificate::query()->where('student_id', $student->id)->sole();
    }

    private function studentOn(Course $course, string $name): Student
    {
        $student = Student::factory()->create([
            'name' => $name,
            'email' => 'verify-'.md5($name.$course->id).'@example.test',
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

    private function finish(Student $student, Lesson $lesson): void
    {
        $this->actingAs($student, 'student')
            ->post('/student/lessons/'.$lesson->id.'/complete')
            ->assertRedirect('/student/lessons/'.$lesson->id);
    }

    /**
     * The longest run of characters two codes share, which is how a counter
     * would give itself away.
     */
    private function longestCommonRun(string $first, string $second): string
    {
        $longest = '';

        for ($start = 0; $start < strlen($first); $start++) {
            for ($length = 1; $start + $length <= strlen($first); $length++) {
                $piece = substr($first, $start, $length);

                if (strlen($piece) > strlen($longest) && strpos($second, $piece) !== false) {
                    $longest = $piece;
                }
            }
        }

        return $longest;
    }
}
