<?php

namespace Tests\Feature\Trainer;

use App\Models\Certificate;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\Student;
use App\Models\Trainer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * The trainer's record of what one course has handed out.
 *
 * A trainer reads this list and cannot write to it: there is no button that
 * issues a certificate, because finishing the lessons is what issues one. The
 * page is behind the same door as the roster beside it, so another trainer's
 * course answers 404 rather than showing a list of somebody else's students.
 */
class CertificateListTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'midnight-academy-472';

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedSiteWideContent();
    }

    public function test_a_trainer_sees_the_certificates_their_course_has_issued(): void
    {
        $trainer = $this->trainer();
        $course = Course::factory()->for($trainer)->create(['name' => 'Laravel Basics']);
        $first = Lesson::factory()->for($course)->create(['position' => 1]);

        $amina = $this->enrol($course, 'Amina Salah', 'amina@example.test');
        $omar = $this->enrol($course, 'Omar Adel', 'omar@example.test');

        $this->finish($amina, $first);
        $this->finish($omar, $first);

        $this->signIn($trainer);

        $this->get('/trainer/courses/'.$course->id.'/certificates')
            ->assertOk()
            ->assertSee('Amina Salah')
            ->assertSee('Omar Adel')
            ->assertSee(Certificate::query()->where('student_name', 'Amina Salah')->sole()->code())
            ->assertSee(__('certificates.trainer.count', ['count' => 2]));
    }

    public function test_a_course_with_nothing_issued_yet_says_so(): void
    {
        $trainer = $this->trainer();
        $course = Course::factory()->for($trainer)->create();
        Lesson::factory()->for($course)->create(['position' => 1]);
        $this->enrol($course, 'Amina Salah', 'amina@example.test');

        $this->signIn($trainer);

        $this->get('/trainer/courses/'.$course->id.'/certificates')
            ->assertOk()
            ->assertSee(__('certificates.trainer.empty'));
    }

    public function test_another_trainers_course_answers_404(): void
    {
        $owner = $this->trainer('owner@example.test');
        $other = $this->trainer('other@example.test');
        $course = Course::factory()->for($owner)->create();
        $lesson = Lesson::factory()->for($course)->create(['position' => 1]);
        $student = $this->enrol($course, 'Amina Salah', 'amina@example.test');
        $this->finish($student, $lesson);

        $this->signIn($other);

        $this->get('/trainer/courses/'.$course->id.'/certificates')->assertStatus(404);
    }

    public function test_a_visitor_is_sent_to_the_trainer_sign_in(): void
    {
        $course = Course::factory()->create();

        $this->get('/trainer/courses/'.$course->id.'/certificates')->assertRedirect('/trainer/login');
    }

    public function test_the_course_page_points_at_the_certificates(): void
    {
        $trainer = $this->trainer();
        $course = Course::factory()->for($trainer)->create();
        $this->signIn($trainer);

        $this->get('/trainer/courses/'.$course->id)
            ->assertOk()
            ->assertSee(route('trainer.courses.certificates', $course), false);
    }

    public function test_the_list_reads_in_arabic(): void
    {
        $trainer = $this->trainer();
        $course = Course::factory()->for($trainer)->create(['name' => 'دورة لارافيل']);
        $lesson = Lesson::factory()->for($course)->create(['position' => 1]);
        $student = $this->enrol($course, 'نورا سعد', 'noura@example.test');
        $this->finish($student, $lesson);

        $this->signIn($trainer);

        $this->withSession(['locale' => 'ar'])
            ->get('/trainer/courses/'.$course->id.'/certificates')
            ->assertOk()
            ->assertSee('الشهادات الصادرة')
            ->assertSee('نورا سعد')
            ->assertSee('سارية')
            ->assertDontSee('Certificates issued');
    }

    private function trainer(string $email = 'trainer@example.test'): Trainer
    {
        return Trainer::factory()->create([
            'email' => $email,
            'password' => Hash::make(self::PASSWORD),
        ]);
    }

    /**
     * Sign in the way a trainer does: the workspace keeps a fingerprint of the
     * password in the session, so a guard set by hand is not a session.
     */
    private function signIn(Trainer $trainer): void
    {
        Auth::forgetGuards();

        $this->post('/trainer/login', ['email' => $trainer->email, 'password' => self::PASSWORD])
            ->assertRedirect('/trainer');
    }

    private function enrol(Course $course, string $name, string $email): Student
    {
        $student = Student::factory()->create([
            'name' => $name,
            'email' => $email,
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
}
