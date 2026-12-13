<?php

namespace Tests\Feature\Admin;

use App\Exceptions\AppendOnlyRecord;
use App\Models\Admin;
use App\Models\AuditEntry;
use App\Models\Category;
use App\Models\Course;
use App\Models\RejectionReason;
use App\Models\Review;
use App\Models\Setting;
use App\Models\Student;
use App\Models\Trainer;
use App\Services\AuditLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * The dashboard's record of what was done in it.
 *
 * Three things are proved here. Every kind of change the dashboard makes leaves
 * a line, written where the change is made rather than by whoever remembered to
 * call something. A line says what moved, with the value before and after, so
 * "somebody edited a student" is not the whole story. And the record cannot be
 * rewritten: no route changes or removes an entry, and the model refuses both.
 */
class AuditLogTest extends TestCase
{
    use RefreshDatabase;

    /**
     * The newest line for one action.
     */
    private function entry(string $action): ?AuditEntry
    {
        return AuditEntry::where('action', $action)->orderByDesc('id')->first();
    }

    /**
     * The enrolment row, written the way the public form writes it.
     */
    private function enroll(Student $student, Course $course, string $status = 'pending'): void
    {
        $student->courses()->attach($course->id, ['status' => $status]);
    }

    public function test_creating_a_category_is_recorded_with_what_it_was_created_with(): void
    {
        $admin = $this->signInAsAdmin();

        $this->post(route('admin.cats.store'), ['name' => 'Physics'])->assertRedirect(route('admin.cats.index'));

        $entry = $this->entry('created');

        $this->assertNotNull($entry);
        $this->assertSame('category', $entry->subject_type);
        $this->assertSame('Physics', $entry->subject_label);
        $this->assertSame($admin->id, $entry->admin_id);
        $this->assertSame($admin->username, $entry->admin_name);
        $this->assertSame(['old' => null, 'new' => 'Physics'], $entry->changes['name']);
    }

    public function test_editing_a_student_records_only_the_field_that_moved(): void
    {
        $student = Student::factory()->create([
            'name' => 'Nour Adel',
            'email' => 'nour@example.com',
            'speciality' => 'Design',
        ]);

        $this->signInAsAdmin();

        $this->post(route('admin.students.update'), [
            'id' => $student->id,
            'name' => 'Nour Adel',
            'email' => 'nour.adel@example.com',
            'speciality' => 'Design',
        ])->assertRedirect();

        $entry = $this->entry('updated');

        $this->assertSame('student', $entry->subject_type);
        $this->assertSame($student->id, $entry->subject_id);
        $this->assertSame(['email'], array_keys($entry->changes));
        $this->assertSame('nour@example.com', $entry->changes['email']['old']);
        $this->assertSame('nour.adel@example.com', $entry->changes['email']['new']);
    }

    public function test_deleting_a_record_keeps_what_it_was_called(): void
    {
        $category = Category::factory()->create(['name' => 'Chemistry']);

        $this->signInAsAdmin();

        $this->from(route('admin.cats.index'))
            ->post(route('admin.cats.delete', $category->id))
            ->assertRedirect();

        $entry = $this->entry('deleted');

        $this->assertSame('category', $entry->subject_type);
        $this->assertSame($category->id, $entry->subject_id);
        $this->assertSame('Chemistry', $entry->subject_label);
        $this->assertSame('Chemistry', $entry->changes['name']['old']);
        $this->assertNull($entry->changes['name']['new']);
    }

    public function test_archiving_a_course_is_its_own_line(): void
    {
        $course = Course::factory()->create(['name' => 'Algebra']);

        $this->signInAsAdmin();

        $this->post(route('admin.courses.archive', $course->id))->assertRedirect();

        $entry = $this->entry('archived');

        $this->assertSame('course', $entry->subject_type);
        $this->assertSame('Algebra', $entry->subject_label);
        $this->assertSame(['archived_at'], array_keys($entry->changes));

        $this->post(route('admin.courses.unarchive', $course->id))->assertRedirect();

        $this->assertSame('unarchived', $this->entry('unarchived')->action);
    }

    public function test_publishing_a_review_is_recorded_as_publishing_it(): void
    {
        $review = Review::factory()->create();

        $this->signInAsAdmin();

        $this->post(route('admin.reviews.approve', $review->id))->assertRedirect();

        $entry = $this->entry('review_published');

        $this->assertSame('review', $entry->subject_type);
        $this->assertSame(Review::PENDING, $entry->changes['status']['old']);
        $this->assertSame(Review::PUBLISHED, $entry->changes['status']['new']);
    }

    public function test_approving_a_request_is_recorded_with_the_state_it_came_from(): void
    {
        $student = Student::factory()->create(['name' => 'Mona Said']);
        $course = Course::factory()->create(['name' => 'Calculus']);
        $this->enroll($student, $course);

        $this->signInAsAdmin();

        $this->post(route('admin.students.approveCourses', [$student->id, $course->id]))->assertRedirect();

        $entry = $this->entry('enrollment_approved');

        $this->assertSame('student', $entry->subject_type);
        $this->assertSame($student->id, $entry->subject_id);
        $this->assertSame('Mona Said', $entry->subject_label);
        $this->assertSame('Calculus', $entry->changes['course']['new']);
        $this->assertSame('pending', $entry->changes['status']['old']);
        $this->assertSame('approve', $entry->changes['status']['new']);
    }

    public function test_rejecting_a_request_is_recorded(): void
    {
        $student = Student::factory()->create();
        $course = Course::factory()->create(['name' => 'Calculus']);
        $this->enroll($student, $course);

        $this->signInAsAdmin();

        $this->post(route('admin.students.rejectCourses', [$student->id, $course->id]), [
            'rejection_reason' => RejectionReason::ordered()->first()->id,
        ])->assertRedirect();

        $entry = $this->entry('enrollment_rejected');

        $this->assertSame('pending', $entry->changes['status']['old']);
        $this->assertSame('reject', $entry->changes['status']['new']);
    }

    public function test_adding_a_course_by_hand_is_recorded(): void
    {
        $student = Student::factory()->create();
        $course = Course::factory()->create(['name' => 'Geometry']);

        $this->signInAsAdmin();

        $this->post(route('admin.students.storeCourse', $student->id), ['course_id' => $course->id])
            ->assertRedirect(route('admin.students.showCourses', $student->id));

        $entry = $this->entry('enrollment_assigned');

        $this->assertSame($student->id, $entry->subject_id);
        $this->assertSame('Geometry', $entry->changes['course']['new']);
    }

    public function test_removing_a_student_from_a_course_is_recorded(): void
    {
        $student = Student::factory()->create(['name' => 'Hala Mostafa']);
        $course = Course::factory()->create(['name' => 'Statistics']);
        $this->enroll($student, $course, 'approve');

        $this->signInAsAdmin();

        $this->post(route('admin.students.removeCourse', [$student->id, $course->id]))->assertRedirect();

        $entry = $this->entry('enrollment_removed');

        $this->assertSame('student', $entry->subject_type);
        $this->assertSame($student->id, $entry->subject_id);
        $this->assertSame('Hala Mostafa', $entry->subject_label);
        $this->assertSame('Statistics', $entry->changes['course']['new']);
        $this->assertSame('approve', $entry->changes['status']['old']);
    }

    public function test_saving_the_academy_settings_is_recorded(): void
    {
        $this->seedSiteWideContent();

        $settings = Setting::first();

        $this->signInAsAdmin();

        $this->post(route('admin.settings.academy.update'), [
            'name' => 'Learning Academy',
            'city' => 'Giza',
            'address' => 'A new address',
            'phone' => $settings->phone,
            'work_hours' => $settings->work_hours,
            'email' => $settings->email,
            'map' => (string) $settings->map,
            'fb' => (string) $settings->fb,
            'twitter' => (string) $settings->twitter,
            'insta' => (string) $settings->insta,
            'currency' => 'EGP',
            'seat_hold_hours' => 48,
            'link_hours' => 72,
            'lesson_video_max_mb' => \App\Support\LessonLimits::DEFAULT_VIDEO_MB,
            'lesson_file_max_mb' => \App\Support\LessonLimits::DEFAULT_FILE_MB,
            'lesson_file_extensions' => \App\Support\LessonLimits::extensionList(),
        ])->assertRedirect(route('admin.settings.academy.edit'));

        $entry = $this->entry('updated');

        $this->assertSame('settings', $entry->subject_type);
        $this->assertSame($settings->address, $entry->changes['address']['old']);
        $this->assertSame('A new address', $entry->changes['address']['new']);
    }

    public function test_granting_and_taking_back_a_capability_are_recorded(): void
    {
        $trainer = Trainer::factory()->create(['name' => 'Omar Fathy', 'img' => 'trainer.png']);

        $this->signInAsAdmin();

        $this->post(route('admin.trainers.update'), [
            'id' => $trainer->id,
            'name' => 'Omar Fathy',
            'speciality' => $trainer->speciality,
            'can_remove_students' => '1',
        ])->assertRedirect(route('admin.trainers.index'));

        $granted = $this->entry('permission_granted');

        $this->assertSame('trainer', $granted->subject_type);
        $this->assertSame('Omar Fathy', $granted->subject_label);
        $this->assertFalse($granted->changes['remove_students']['old']);
        $this->assertTrue($granted->changes['remove_students']['new']);

        $this->post(route('admin.trainers.update'), [
            'id' => $trainer->id,
            'name' => 'Omar Fathy',
            'speciality' => $trainer->speciality,
            'can_remove_students' => '0',
        ])->assertRedirect(route('admin.trainers.index'));

        $this->assertTrue($this->entry('permission_revoked')->changes['remove_students']['old']);
    }

    public function test_a_password_change_is_recorded_without_the_password(): void
    {
        $this->fakeBreachService();

        $this->signInAsAdmin();

        $this->post(route('admin.profile.password'), [
            'current_password' => 'password',
            'password' => 'A-new-secret-1234',
            'password_confirmation' => 'A-new-secret-1234',
        ])->assertRedirect(route('admin.profile.edit'));

        $entry = $this->entry('password_changed');

        $this->assertSame(['password'], array_keys($entry->changes));
        $this->assertSame(AuditLog::HIDDEN, $entry->changes['password']['old']);
        $this->assertStringNotContainsString('A-new-secret-1234', json_encode($entry->changes));
    }

    public function test_a_students_own_actions_are_not_in_the_dashboard_log(): void
    {
        $student = Student::factory()->create();
        $course = Course::factory()->create();
        $this->enroll($student, $course);

        $this->actingAs($student, 'student')
            ->post(route('student.enrollments.cancel', $course->id))
            ->assertRedirect();

        $this->assertSame(0, AuditEntry::count());
    }

    public function test_an_entry_cannot_be_changed(): void
    {
        $entry = $this->oneEntry();

        $this->expectException(AppendOnlyRecord::class);

        $entry->update(['action' => 'deleted']);
    }

    public function test_an_entry_cannot_be_removed(): void
    {
        $entry = $this->oneEntry();

        $this->expectException(AppendOnlyRecord::class);

        $entry->delete();
    }

    public function test_no_route_can_change_or_remove_an_entry(): void
    {
        $writing = [];

        foreach (Route::getRoutes() as $route) {
            if (strpos($route->uri(), 'dashboard/activity') === false) {
                continue;
            }

            // A read is a GET; anything else on this address would be a way to
            // change the record.
            if ($route->methods() === ['GET', 'HEAD']) {
                continue;
            }

            $writing[] = implode('|', $route->methods()).' '.$route->uri();
        }

        $this->assertSame([], $writing);

        $this->signInAsAdmin();
        $this->post(route('admin.activity.index'))->assertStatus(405);
    }

    public function test_the_page_is_for_a_signed_in_admin(): void
    {
        $this->get(route('admin.activity.index'))->assertRedirect(route('admin.login'));

        $this->signInAsAdmin();

        $this->get(route('admin.activity.index'))
            ->assertOk()
            ->assertSee(__('admin.activity.title'));
    }

    public function test_the_page_prints_the_value_before_and_after(): void
    {
        $student = Student::factory()->create(['email' => 'before@example.com']);

        $this->signInAsAdmin();

        $this->post(route('admin.students.update'), [
            'id' => $student->id,
            'name' => $student->name,
            'email' => 'after@example.com',
            'speciality' => $student->speciality,
        ]);

        $this->get(route('admin.activity.index'))
            ->assertOk()
            ->assertSee('before@example.com')
            ->assertSee('after@example.com')
            ->assertSee(__('admin.activity.fields.email'));
    }

    public function test_the_log_can_be_narrowed_by_who_did_it(): void
    {
        $first = Admin::factory()->create(['username' => 'first.admin']);
        $second = Admin::factory()->create(['username' => 'second.admin']);

        $this->actingAs($first, 'admin')->post(route('admin.cats.store'), ['name' => 'First Cat']);
        $this->actingAs($second, 'admin')->post(route('admin.cats.store'), ['name' => 'Second Cat']);

        $this->get(route('admin.activity.index', ['admin' => $first->id]))
            ->assertOk()
            ->assertViewHas('entries', function ($rows) use ($first) {
                return $rows->pluck('admin_id')->unique()->values()->all() === [$first->id];
            })
            ->assertSee('First Cat');
    }

    public function test_the_log_can_be_narrowed_by_kind_of_action(): void
    {
        $category = Category::factory()->create(['name' => 'Physics']);

        $this->signInAsAdmin();

        $this->post(route('admin.cats.store'), ['name' => 'Chemistry']);
        $this->post(route('admin.cats.update'), ['id' => $category->id, 'name' => 'Physics II']);

        $this->get(route('admin.activity.index', ['action' => 'created']))
            ->assertOk()
            ->assertViewHas('entries', function ($rows) {
                return $rows->every(fn ($entry) => $entry->action === 'created');
            });
    }

    public function test_the_log_can_be_narrowed_to_a_period(): void
    {
        $this->signInAsAdmin();

        $this->post(route('admin.cats.store'), ['name' => 'Older']);
        $this->post(route('admin.cats.store'), ['name' => 'Newer']);

        AuditEntry::where('subject_label', 'Older')->update(['created_at' => now()->subDays(10)]);

        $this->get(route('admin.activity.index', ['from' => now()->subDays(2)->toDateString()]))
            ->assertOk()
            ->assertViewHas('entries', function ($rows) {
                return $rows->pluck('subject_label')->all() === ['Newer'];
            });

        $this->get(route('admin.activity.index', ['to' => now()->subDays(5)->toDateString()]))
            ->assertOk()
            ->assertViewHas('entries', function ($rows) {
                return $rows->pluck('subject_label')->all() === ['Older'];
            });
    }

    public function test_the_log_can_be_narrowed_to_one_record(): void
    {
        $one = Student::factory()->create(['name' => 'One Student']);
        $two = Student::factory()->create(['name' => 'Two Student']);

        $this->signInAsAdmin();

        foreach ([$one, $two] as $student) {
            $this->post(route('admin.students.update'), [
                'id' => $student->id,
                'name' => $student->name,
                'email' => 'changed'.$student->id.'@example.com',
                'speciality' => $student->speciality,
            ]);
        }

        $this->get(route('admin.activity.index', ['subject_type' => 'student', 'subject_id' => $one->id]))
            ->assertOk()
            ->assertViewHas('entries', function ($rows) use ($one) {
                return $rows->pluck('subject_id')->unique()->values()->all() === [$one->id];
            })
            ->assertSee('One Student')
            ->assertDontSee('Two Student');
    }

    public function test_a_filter_the_page_does_not_offer_is_ignored(): void
    {
        $this->signInAsAdmin();

        $this->post(route('admin.cats.store'), ['name' => 'Physics']);

        $this->get(route('admin.activity.index', [
            'admin' => '999999',
            'action' => 'nonsense',
            'from' => '2026-13-45',
            'subject_type' => 'nothing',
            'subject_id' => 'not-an-id',
        ]))
            ->assertOk()
            ->assertViewHas('entries', function ($rows) {
                return $rows->total() === 1;
            });
    }

    public function test_the_page_reads_in_arabic_and_right_to_left(): void
    {
        $this->signInAsAdmin();

        $this->post(route('admin.cats.store'), ['name' => 'Physics']);

        $this->withSession(['locale' => 'ar'])
            ->get(route('admin.activity.index'))
            ->assertOk()
            ->assertSee('dir="rtl"', false)
            ->assertSee('سجل النشاط')
            ->assertSee('إنشاء')
            ->assertDontSee('admin.activity');
    }

    /**
     * One entry, written the way an admin's change writes it.
     */
    private function oneEntry(): AuditEntry
    {
        $this->signInAsAdmin();

        $this->post(route('admin.cats.store'), ['name' => 'Physics']);

        return AuditEntry::orderByDesc('id')->firstOrFail();
    }
}
