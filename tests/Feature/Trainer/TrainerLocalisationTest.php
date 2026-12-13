<?php

namespace Tests\Feature\Trainer;

use App\Models\Course;
use App\Models\Student;
use App\Models\Trainer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * Nothing in the trainer workspace may still read in English when the page is
 * in Arabic: the course pills, the request dates, the empty-state headings and
 * the line that confirms a decision.
 */
class TrainerLocalisationTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'midnight-academy-472';

    /** The English words this suite has already found on the Arabic pages. */
    private const ENGLISH = [
        'enrolled',
        'pending',
        'APPROVED ENROLLMENTS',
        'Trainer overview',
        'Course roster',
        'Trainer totals',
        'Date unavailable',
        'No courses assigned yet',
        'No enrolled students yet',
        'caught up',
    ];

    public function test_the_dashboard_counts_and_dates_read_in_arabic(): void
    {
        $trainer = $this->trainer();
        $course = Course::factory()->for($trainer)->create(['name' => 'Arabic Course']);
        $this->enrol($course, 'Approved student', 'approve');
        $this->enrol($course, 'Waiting student', 'pending', '2026-12-11 09:00:00');
        $this->signIn($trainer);

        $this->withSession(['locale' => 'ar'])->get('/trainer')
            ->assertOk()
            ->assertSee('1 مسجّل')
            ->assertSee('1 قيد الانتظار')
            ->assertSee('11 ديسمبر 2026')
            ->assertDontSee('1 enrolled')
            ->assertDontSee('11 Dec 2026');
    }

    public function test_the_course_roster_reads_in_arabic(): void
    {
        $trainer = $this->trainer();
        $course = Course::factory()->for($trainer)->create();
        $this->enrol($course, 'Approved student', 'approve');
        $this->signIn($trainer);

        $this->withSession(['locale' => 'ar'])->get('/trainer/courses/'.$course->id)
            ->assertOk()
            ->assertSee('1 مسجّل')
            ->assertSee('لا توجد طلبات بانتظار المراجعة')
            ->assertDontSee('1 enrolled')
            ->assertDontSee('Nothing waiting for review');
    }

    public function test_the_empty_lists_read_in_arabic(): void
    {
        $trainer = $this->trainer();
        $this->signIn($trainer);

        $this->withSession(['locale' => 'ar'])->get('/trainer')
            ->assertOk()
            ->assertSee('لا توجد دورات مسندة بعد')
            ->assertSee('لا شيء بانتظارك الآن')
            ->assertDontSee('No courses assigned yet')
            ->assertDontSee('caught up');
    }

    public function test_an_empty_roster_reads_in_arabic(): void
    {
        $trainer = $this->trainer();
        $course = Course::factory()->for($trainer)->create();
        $this->enrol($course, 'Waiting student', 'pending');
        $this->signIn($trainer);

        $this->withSession(['locale' => 'ar'])->get('/trainer/courses/'.$course->id)
            ->assertOk()
            ->assertSee('لا يوجد طلاب مسجّلون بعد')
            ->assertDontSee('No enrolled students yet');
    }

    public function test_a_report_confirmation_reads_in_arabic(): void
    {
        Mail::fake();
        $trainer = $this->trainer();
        $course = Course::factory()->for($trainer)->create();
        $student = $this->enrol($course, 'Waiting student', 'pending');
        $this->signIn($trainer);

        $this->withSession(['locale' => 'ar'])
            ->post('/trainer/courses/'.$course->id.'/requests/'.$student->id.'/report', ['rejection_reason' => '1', 'report_note' => 'ملاحظة للإدارة'])
            ->assertSessionHas('status', 'أُرسل البلاغ إلى الإدارة.');
    }

    public function test_no_trainer_page_shows_english_words_in_arabic(): void
    {
        $trainer = $this->trainer();
        $course = Course::factory()->for($trainer)->create();
        $this->enrol($course, 'Approved student', 'approve');
        $this->enrol($course, 'Waiting student', 'pending');
        $this->signIn($trainer);

        $pages = [
            'dashboard' => '/trainer',
            'a course roster' => '/trainer/courses/'.$course->id,
        ];

        foreach ($pages as $name => $url) {
            $response = $this->withSession(['locale' => 'ar'])->get($url);
            $response->assertOk();
            $text = $this->visibleText($response->getContent());

            foreach (self::ENGLISH as $word) {
                $this->assertStringNotContainsString($word, $text, "The $name page still reads \"$word\" in English.");
            }

            // A translation key that reached the page instead of its text.
            $this->assertDoesNotMatchRegularExpression(
                '/\b(common|admin|reviews|student|trainer|front)\.[a-z][a-z_.]*[a-z]\b/',
                $text,
                "A translation key is printed raw on the $name page."
            );
        }
    }

    public function test_the_sign_in_help_pages_read_in_arabic(): void
    {
        $this->withSession(['locale' => 'ar'])->get('/trainer/forgot-password')
            ->assertOk()
            ->assertSee('الوصول إلى الحساب')
            ->assertDontSee('trainer.auth.eyebrow');

        $this->withSession(['locale' => 'ar', 'trainer.password_reset' => ['email' => 'coach@example.test', 'token' => 'a-token']])
            ->get('/trainer/reset-password')
            ->assertOk()
            ->assertSee('الوصول إلى الحساب')
            ->assertDontSee('trainer.auth.eyebrow');
    }

    private function visibleText(string $html): string
    {
        $html = preg_replace('~<(script|style)\b.*?</\1>~is', ' ', $html);

        return html_entity_decode(strip_tags($html));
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

    private function enrol(Course $course, string $name, string $status, ?string $askedAt = null): Student
    {
        $student = Student::factory()->create(['name' => $name]);
        $student->courses()->attach($course->id, ['status' => $status]);

        if ($askedAt !== null) {
            DB::table('course_student')
                ->where('course_id', $course->id)
                ->where('student_id', $student->id)
                ->update(['created_at' => $askedAt]);
        }

        return $student;
    }
}
