<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Lesson;
use App\Models\Student;
use App\Models\Trainer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * The lesson pages in Arabic: the trainer's list and form, and the student's
 * course page and lesson. Nothing on them may still read in English when the
 * site is in Arabic.
 */
class LessonLocalisationTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'midnight-academy-472';

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedSiteWideContent();
        Storage::fake('lessons');
    }

    public function test_the_trainers_lesson_list_and_form_read_in_arabic(): void
    {
        $trainer = Trainer::factory()->create();
        $trainer->email = 'trainer'.$trainer->id.'@example.test';
        $trainer->password = Hash::make(self::PASSWORD);
        $trainer->save();

        $course = Course::factory()->for($trainer)->create();
        Lesson::factory()->for($course)->create(['title' => 'درس تجريبي', 'position' => 1, 'visibility' => Lesson::VISIBILITY_DRAFT]);
        // A second one, so the first is not both the top and the bottom of the
        // list and its two move buttons are on the page.
        Lesson::factory()->for($course)->create(['title' => 'درس ثانٍ', 'position' => 2]);

        Auth::forgetGuards();
        $this->post('/trainer/login', ['email' => $trainer->email, 'password' => self::PASSWORD]);

        $this->withSession(['locale' => 'ar'])->get('/trainer/courses/'.$course->id.'/lessons')
            ->assertOk()
            ->assertSee('الدروس')
            ->assertSee('إضافة درس')
            ->assertSee('مسودة')
            ->assertSee('تحريك لأسفل')
            ->assertDontSee('Add a lesson')
            ->assertDontSee('Move down')
            ->assertDontSee('No lessons yet');

        $this->withSession(['locale' => 'ar'])->get('/trainer/courses/'.$course->id.'/lessons/create')
            ->assertOk()
            ->assertSee('العنوان')
            ->assertSee('ملف الفيديو')
            ->assertSee('من يراه')
            ->assertSee('حفظ الدرس')
            ->assertDontSee('Save lesson')
            ->assertDontSee('Who can see it');
    }

    public function test_the_progress_pages_read_in_arabic(): void
    {
        $trainer = Trainer::factory()->create();
        $trainer->email = 'trainer'.$trainer->id.'@example.test';
        $trainer->password = Hash::make(self::PASSWORD);
        $trainer->save();

        $course = Course::factory()->for($trainer)->create();
        $lesson = Lesson::factory()->for($course)->create(['title' => 'درس تجريبي', 'position' => 1]);

        $student = Student::factory()->create([
            'name' => 'أمينة صلاح',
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

        Auth::forgetGuards();
        $this->post('/trainer/login', ['email' => $trainer->email, 'password' => self::PASSWORD]);

        $this->withSession(['locale' => 'ar'])->get('/trainer/courses/'.$course->id.'/progress')
            ->assertOk()
            ->assertSee('تقدُّم الدورة')
            ->assertSee('الطلاب')
            ->assertSee('اعرض')
            ->assertSee('لم يبدأ')
            ->assertSee('الدروس')
            ->assertDontSee('Course progress')
            ->assertDontSee('Students')
            ->assertDontSee('Not started');

        $this->withSession(['locale' => 'ar'])->get('/trainer/courses/'.$course->id.'/lessons/'.$lesson->id.'/progress')
            ->assertOk()
            ->assertSee('تقدُّم الدرس')
            ->assertSee('لم يُفتح')
            ->assertSee('لم يكتمل')
            ->assertDontSee('Lesson progress')
            ->assertDontSee('Not opened');

        // And the student's own side: the progress block, and the button that
        // is the one fact a certificate will rest on.
        $this->actingAs($student, 'student')->withSession(['locale' => 'ar'])
            ->get('/student/courses/'.$course->id)
            ->assertOk()
            ->assertSee('تقدُّمك')
            ->assertSee('أكملت')
            ->assertDontSee('Your progress');

        $this->actingAs($student, 'student')->withSession(['locale' => 'ar'])
            ->get('/student/lessons/'.$lesson->id)
            ->assertOk()
            ->assertSee('تعليم الدرس كمكتمل')
            ->assertSee('ستُبنى شهادتك على هذا')
            ->assertDontSee('Mark as finished');
    }

    public function test_the_students_course_page_and_lesson_read_in_arabic(): void
    {
        $course = Course::factory()->create();
        $student = Student::factory()->create([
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

        $lesson = Lesson::factory()->for($course)->create([
            'title' => 'الدرس الأول',
            'position' => 1,
            'kind' => Lesson::KIND_TEXT,
            'body' => 'ملاحظات الدرس',
        ]);

        $this->actingAs($student, 'student')->withSession(['locale' => 'ar'])
            ->get('/student/courses/'.$course->id)
            ->assertOk()
            ->assertSee('الدروس')
            ->assertSee('لم يُفتح بعد')
            ->assertSee('فتح الدرس')
            ->assertDontSee('Open lesson')
            ->assertDontSee('Not opened yet');

        $this->actingAs($student, 'student')->withSession(['locale' => 'ar'])
            ->get('/student/lessons/'.$lesson->id)
            ->assertOk()
            ->assertSee('ملاحظات الدرس')
            ->assertSee('رجوع إلى الدورة')
            ->assertDontSee('Lesson notes');
    }
}
