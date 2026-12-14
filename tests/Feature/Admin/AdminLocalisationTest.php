<?php

namespace Tests\Feature\Admin;

use App\Models\Category;
use App\Models\Course;
use App\Models\EnrollmentRemoval;
use App\Models\Review;
use App\Models\Student;
use App\Models\Trainer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Nothing on the dashboard may still read in English when the page is in
 * Arabic. The list below is the whole surface: every admin screen, with data
 * on it, checked for English words and for a translation key printed raw.
 */
class AdminLocalisationTest extends TestCase
{
    use RefreshDatabase;

    /** The English words this suite has already found on the Arabic pages. */
    private const ENGLISH = [
        'matching student',
        'Not recorded',
        'Removed by',
        'Removed on',
        'This student has not asked for a course.',
        'These enrolments were deleted',
        'Open the menu',
        'Review status',
        'Loading results',
        'Results updated',
        'Remove this student from the course',
        'Pending',
        'Approved',
        'Rejected',
        // the refund control and its form
        'Record a refund',
        'Record the refund',
        'Amount returned',
        'How it went back',
        'Reference (optional)',
        'Note (optional)',
        'bank transfer',
    ];

    private function studentWithHistory(): array
    {
        $course = Course::factory()->create(['name' => 'Arabic Course']);
        $student = Student::factory()->create(['name' => 'Arabic Student']);
        $student->courses()->attach($course->id, ['status' => 'pending']);

        // A paid request as well, so the refund control is on the page this test
        // reads: it is a control an admin uses, and its words are the page's.
        $enrollmentId = (int) \DB::table('course_student')
            ->where('student_id', $student->id)->where('course_id', $course->id)->value('id');

        \App\Models\Payment::create([
            'course_student_id' => $enrollmentId,
            'student_id' => $student->id,
            'course_id' => $course->id,
            'amount' => 150000,
            'currency' => 'EGP',
            'status' => \App\Models\Payment::PAID,
            'paid_at' => now(),
            'gateway' => 'paymob',
        ]);

        EnrollmentRemoval::create([
            'student_id' => $student->id,
            'student_name' => $student->name,
            'student_email' => $student->email,
            'course_id' => $course->id,
            'course_name' => $course->name,
            'status_at_removal' => 'pending',
            'admin_id' => null,
            'removed_by_name' => null,
            'removed_at' => now(),
        ]);

        return [$student, $course];
    }

    /** Every admin page, in Arabic, with something on it. */
    private function pages(): array
    {
        [$student, $course] = $this->studentWithHistory();
        $category = Category::factory()->create();
        $trainer = Trainer::factory()->create();
        Review::factory()->create(['student_id' => $student->id, 'course_id' => $course->id]);

        return [
            'dashboard' => route('admin.home'),
            'key numbers' => route('admin.kpis.index'),
            'students' => route('admin.students.index'),
            'courses' => route('admin.courses.index'),
            'categories' => route('admin.cats.index'),
            'trainers' => route('admin.trainers.index'),
            'requests' => route('admin.requests.index'),
            'waiting list' => route('admin.waiting-list.index'),
            'reviews' => route('admin.reviews.index'),
            'activity' => route('admin.activity.index'),
            'profile' => route('admin.profile.edit'),
            'a student courses' => route('admin.students.showCourses', $student->id),
            'a student add course' => route('admin.students.addCourse', $student->id),
            'student create' => route('admin.students.create'),
            'student edit' => route('admin.students.edit', $student->id),
            'category create' => route('admin.cats.create'),
            'category edit' => route('admin.cats.edit', $category->id),
            'course create' => route('admin.courses.create'),
            'course edit' => route('admin.courses.edit', $course->id),
            'trainer create' => route('admin.trainers.create'),
            'trainer edit' => route('admin.trainers.edit', $trainer->id),
        ];
    }

    public function test_no_admin_page_shows_english_words_in_arabic(): void
    {
        $this->signInAsAdmin();

        foreach ($this->pages() as $name => $url) {
            $response = $this->withSession(['locale' => 'ar'])->get($url);
            $response->assertOk();

            foreach (self::ENGLISH as $word) {
                $response->assertDontSee($word);
            }

            // A translation key that reached the page instead of its text.
            $this->assertDoesNotMatchRegularExpression(
                '/\b(common|admin|reviews|student|trainer|front)\.[a-z][a-z_.]*[a-z]\b/',
                $this->visibleText($response->getContent()),
                "A translation key is printed raw on the $name page."
            );
        }
    }

    public function test_the_students_count_line_reads_in_arabic(): void
    {
        $this->signInAsAdmin();
        Student::factory()->count(3)->create(['name' => 'Arabic Student']);

        $this->withSession(['locale' => 'ar'])
            ->get(route('admin.students.index', ['q' => 'Arabic']))
            ->assertOk()
            ->assertSee('3 طلاب مطابقون')
            ->assertDontSee('matching student');
    }

    public function test_the_empty_lists_read_in_arabic(): void
    {
        $this->signInAsAdmin();

        $pages = [
            'courses' => [route('admin.courses.index'), 'لا توجد دورات بعد', 'Visitors only see the courses listed here.'],
            'categories' => [route('admin.cats.index'), 'لا توجد تصنيفات بعد', 'Courses are grouped by category'],
            'trainers' => [route('admin.trainers.index'), 'لا يوجد مدرّبون بعد', 'Every course names the trainer'],
        ];

        foreach ($pages as $name => [$url, $heading, $english]) {
            $this->withSession(['locale' => 'ar'])
                ->get($url)
                ->assertOk()
                ->assertSee($heading)
                ->assertDontSee($english);
        }
    }

    public function test_a_students_courses_page_reads_in_arabic(): void
    {
        $this->signInAsAdmin();
        [$student] = $this->studentWithHistory();

        $response = $this->withSession(['locale' => 'ar'])->get(route('admin.students.showCourses', $student->id));
        $response->assertOk();

        // the status words, the removal history and the Remove button
        $response->assertSee('قيد الانتظار');
        $response->assertSee('أزالها');
        $response->assertSee('أُزيلت في');
        $response->assertSee('—');
        $response->assertSee('إزالة');
        $response->assertDontSee('common.');
        $response->assertDontSee('Not recorded');
    }

    public function test_the_live_list_notice_reads_in_arabic(): void
    {
        $this->signInAsAdmin();

        $response = $this->withSession(['locale' => 'ar'])->get(route('admin.students.index'));
        $response->assertOk();

        // The words the script writes into its status line travel with the page.
        $response->assertSee('data-list-loading="جارٍ تحميل النتائج…"', false);
        $response->assertSee('data-list-updated="تم تحديث النتائج."', false);
        $response->assertSee('data-list-failed="تعذّر تحديث النتائج. حاول مرة أخرى."', false);
    }

    private function visibleText(string $html): string
    {
        $html = preg_replace('~<(script|style)\b.*?</\1>~is', ' ', $html);

        return html_entity_decode(strip_tags($html));
    }
}
