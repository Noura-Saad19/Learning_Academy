<?php

namespace Tests\Feature\Trainer;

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
 * The workspace header, on every page of the workspace.
 *
 * The header prints its navigation, its bell and its sign-out button only when
 * it has a trainer. Five pages used to leave it without one, so a trainer who
 * opened their coupons or their lessons lost the way back to anything else:
 * the page rendered the signed-out header, brand only. The rule is proved page
 * by page rather than against one page that happened to work.
 */
class TrainerHeaderTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'midnight-academy-472';

    public function test_every_page_of_the_workspace_carries_the_navigation_and_the_sign_out_button(): void
    {
        $trainer = $this->trainer();
        $course = Course::factory()->for($trainer)->create(['name' => 'Laravel Basics']);
        Lesson::factory()->for($course)->create(['title' => 'Your first route']);
        $this->signIn($trainer);

        $pages = [
            '/trainer',
            '/trainer/courses/'.$course->id,
            '/trainer/courses/'.$course->id.'/lessons',
            '/trainer/courses/'.$course->id.'/progress',
            '/trainer/courses/'.$course->id.'/certificates',
            '/trainer/courses/create',
            '/trainer/coupons',
            '/trainer/coupons/create',
            '/trainer/profile',
            '/trainer/notifications',
        ];

        foreach ($pages as $page) {
            $this->get($page)
                ->assertOk()
                ->assertSee('href="'.url('/trainer').'"', false)
                ->assertSee('href="'.url('/trainer/coupons').'"', false)
                ->assertSee('href="'.url('/trainer/profile').'"', false)
                ->assertSee('Sign out');
        }
    }

    public function test_the_workspace_carries_the_language_switcher_the_other_areas_have(): void
    {
        $trainer = $this->trainer();
        $this->signIn($trainer);

        // A trainer's language lives in the session and the cookie, so without a
        // control here there was no way to change it from the workspace at all.
        $this->get('/trainer')
            ->assertOk()
            ->assertSee('class="language-switcher"', false)
            ->assertSee('/language/ar?area=trainer', false);

        $this->get('/language/ar?area=trainer')->assertRedirect();
        $this->get('/trainer')->assertOk()->assertSee('مرحبًا');
    }

    public function test_the_lessons_block_says_what_its_button_does_instead_of_repeating_its_heading(): void
    {
        $trainer = $this->trainer();
        $course = Course::factory()->for($trainer)->create(['name' => 'Laravel Basics']);
        $this->signIn($trainer);

        $html = $this->get('/trainer/courses/'.$course->id)->assertOk()->getContent();

        // The heading, once; the button beside it reads "Open the lessons".
        $this->assertStringContainsString('>Lessons</h2>', $html);
        $this->assertStringContainsString('Open the lessons', $html);
        $this->assertStringNotContainsString('>Lessons</a>', $html);
    }

    public function test_the_arabic_back_link_points_the_same_way_on_every_page(): void
    {
        $trainer = $this->trainer();
        $course = Course::factory()->for($trainer)->create(['name' => 'Laravel Basics']);
        $this->signIn($trainer);

        $this->withLocale('ar');

        // "Back" points right in a right-to-left page. The courses link had it
        // right and the two pages below it had it backwards.
        $expected = [
            '/trainer/courses/'.$course->id => '→ العودة إلى الدورات',
            '/trainer/courses/'.$course->id.'/lessons' => '→ رجوع إلى الدورة',
            '/trainer/courses/'.$course->id.'/progress' => '→ رجوع إلى الدورة',
        ];

        foreach ($expected as $page => $sentence) {
            $html = $this->get($page)->assertOk()->getContent();
            $this->assertStringContainsString($sentence, $html, $page.' does not point its back link to the right');
            $this->assertStringNotContainsString('←', $html, $page.' still carries a left-pointing arrow');
        }
    }

    public function test_the_email_panel_and_its_confirmation_read_correctly_for_one_student(): void
    {
        $trainer = $this->trainer();
        $course = Course::factory()->for($trainer)->create(['name' => 'Laravel Basics']);
        $this->enrol($course, 'Amina One', 'amina@example.test');
        $this->signIn($trainer);

        $this->get('/trainer/courses/'.$course->id)
            ->assertOk()
            ->assertSee('One message to every student whose place is confirmed.')
            ->assertDontSee('all 1 students');

        $this->post('/trainer/courses/'.$course->id.'/email', [
            'subject' => 'Room change',
            'message' => 'We move to room 4.',
        ])->assertRedirect('/trainer/courses/'.$course->id)
            ->assertSessionHas('status', 'Message sent to the one student.');
    }

    public function test_the_arabic_confirmation_counts_one_two_and_many(): void
    {
        $trainer = $this->trainer();
        $course = Course::factory()->for($trainer)->create(['name' => 'Laravel Basics']);
        $this->signIn($trainer);

        $expected = [1 => 'أُرسلت الرسالة إلى الطالب الواحد.', 2 => 'أُرسلت الرسالة إلى طالبين.', 3 => 'أُرسلت الرسالة إلى 3 طلاب.', 11 => 'أُرسلت الرسالة إلى 11 طالبًا.'];

        foreach ($expected as $count => $sentence) {
            DB::table('course_student')->where('course_id', $course->id)->delete();
            Student::query()->delete();
            for ($i = 1; $i <= $count; $i++) {
                $this->enrol($course, 'Student '.$i, 'student'.$i.'@example.test');
            }

            $this->withLocale('ar');
            $this->post('/trainer/courses/'.$course->id.'/email', [
                'subject' => 'تغيير القاعة',
                'message' => 'ننتقل إلى القاعة الرابعة.',
            ])->assertRedirect('/trainer/courses/'.$course->id)
                ->assertSessionHas('status', $sentence);
        }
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

    private function enrol(Course $course, string $name, string $email): Student
    {
        $student = Student::factory()->create(['name' => $name, 'email' => $email]);
        DB::table('course_student')->insert([
            'course_id' => $course->id, 'student_id' => $student->id, 'status' => 'approve',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        return $student;
    }
}
