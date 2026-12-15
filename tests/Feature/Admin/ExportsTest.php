<?php

namespace Tests\Feature\Admin;

use App\Models\Certificate;
use App\Models\Course;
use App\Models\Newsletter;
use App\Models\Payment;
use App\Models\Student;
use App\Models\Trainer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * The lists as files.
 *
 * Two things are worth a test on every one of them: the file starts with the
 * byte-order mark that makes Excel read Arabic, and it holds the same rows the
 * screen was showing, filters and all. A file that quietly ignores the filters
 * is worse than no button, because nobody checks a spreadsheet they asked for.
 */
class ExportsTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_students_export_holds_the_rows_the_filter_keeps(): void
    {
        $this->signInAsAdmin();

        Student::factory()->create(['name' => 'Active Student', 'email' => 'active@example.test']);
        $archived = Student::factory()->create(['name' => 'Archived Student', 'email' => 'archived@example.test']);
        $archived->forceFill(['archived_at' => now()])->save();

        $body = $this->get(route('admin.exports.students', ['status' => 'archived']))->streamedContent();

        $this->assertStringStartsWith("\xEF\xBB\xBF", $body);
        $this->assertStringContainsString('Archived Student', $body);
        $this->assertStringNotContainsString('Active Student', $body);
        // The header row is the one the admin was reading on screen.
        $this->assertStringContainsString('Joined on', $body);
    }

    public function test_the_requests_export_follows_the_status_tab(): void
    {
        $this->signInAsAdmin();

        $course = Course::factory()->create(['name' => 'Quiet Course']);
        $waiting = Student::factory()->create(['name' => 'Waiting Student']);
        $decided = Student::factory()->create(['name' => 'Decided Student']);

        $waiting->courses()->attach($course->id, ['status' => 'pending']);
        $decided->courses()->attach($course->id, ['status' => 'approve']);

        $body = $this->get(route('admin.exports.requests', ['status' => 'pending']))->streamedContent();

        $this->assertStringContainsString('Waiting Student', $body);
        $this->assertStringNotContainsString('Decided Student', $body);
    }

    public function test_the_payments_export_writes_money_as_a_plain_number(): void
    {
        $this->signInAsAdmin();

        $student = Student::factory()->create(['name' => 'Paying Student']);
        $course = Course::factory()->create(['name' => 'Paid Course']);

        Payment::create([
            'student_id' => $student->id,
            'course_id' => $course->id,
            'amount' => 150000,
            'status' => Payment::PAID,
            'paid_at' => now(),
        ]);

        $body = $this->get(route('admin.exports.payments'))->streamedContent();

        $this->assertStringContainsString('Paying Student', $body);
        $this->assertStringContainsString('1500.00', $body);
        $this->assertStringNotContainsString('EGP 1,500', $body);
    }

    public function test_the_revenue_export_carries_the_period_and_both_breakdowns(): void
    {
        $this->signInAsAdmin();

        $trainer = Trainer::factory()->create(['name' => 'Money Trainer']);
        $course = Course::factory()->create(['name' => 'Earning Course', 'trainer_id' => $trainer->id]);
        $student = Student::factory()->create();

        Payment::create([
            'student_id' => $student->id,
            'course_id' => $course->id,
            'amount' => 100000,
            'status' => Payment::PAID,
            'paid_at' => Carbon::now(),
        ]);

        $body = $this->get(route('admin.exports.revenue'))->streamedContent();

        $this->assertStringContainsString('Period', $body);
        $this->assertStringContainsString('By course', $body);
        $this->assertStringContainsString('By trainer', $body);
        $this->assertStringContainsString('Earning Course', $body);
        $this->assertStringContainsString('Money Trainer', $body);
        $this->assertStringContainsString('1000.00', $body);
    }

    public function test_the_certificate_roll_lists_what_was_issued_and_can_be_exported(): void
    {
        $this->signInAsAdmin();

        $student = Student::factory()->create();
        $course = Course::factory()->create(['name' => 'Finished Course']);

        Certificate::create([
            'student_id' => $student->id,
            'course_id' => $course->id,
            'serial' => '7K3M9QXF2BWT',
            'student_name' => 'Graduate Student',
            'course_name' => 'Finished Course',
            'lessons_count' => 8,
            'issued_at' => now(),
        ]);

        $page = $this->get(route('admin.certificates.index'));
        $page->assertOk();
        $page->assertSee('Graduate Student');
        $page->assertSee('7K3M-9QXF-2BWT');
        $page->assertSee('Current');

        $body = $this->get(route('admin.certificates.export'))->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $body);
        $this->assertStringContainsString('Graduate Student', $body);
        $this->assertStringContainsString('7K3M9QXF2BWT', $body);
    }

    public function test_the_header_row_follows_the_language_on_screen(): void
    {
        $this->signInAsAdmin();

        Newsletter::create(['email' => 'reader@example.test']);

        // The language is the one on the admin's screen, kept in the session.
        $this->get('/language/ar')->assertRedirect();

        $body = $this->get(route('admin.subscribers.export'))->streamedContent();

        $this->assertStringContainsString('العنوان', $body);
        $this->assertStringContainsString('تاريخ الاشتراك', $body);
        $this->assertStringNotContainsString('Subscribed on', $body);
    }

    public function test_a_student_cannot_reach_any_of_the_files(): void
    {
        $student = Student::factory()->create();
        $this->actingAs($student, 'student');

        foreach ([
            route('admin.exports.students'),
            route('admin.exports.requests'),
            route('admin.exports.payments'),
            route('admin.exports.revenue'),
            route('admin.certificates.index'),
            route('admin.certificates.export'),
        ] as $url) {
            $this->get($url)->assertRedirect(route('admin.login'));
        }
    }
}
