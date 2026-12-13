<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Course;
use App\Models\Student;
use App\Models\Trainer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

/**
 * The line a change answers with comes from the language files, so the same
 * change reads in Arabic on an Arabic page and keeps its English words on an
 * English one: the admin CRUD lines, the archive and removal lines, the four
 * refusals, the trainer's own profile and password lines, and the student's
 * reset line.
 */
class LocalisedFlashTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'midnight-academy-472';
    private const CHANGED = 'Paper-Lantern-592';

    protected function setUp(): void
    {
        parent::setUp();

        // A new password is checked against the breach service.
        $this->fakeBreachService();
    }

    public function test_the_admin_lines_for_a_category_read_in_arabic(): void
    {
        $this->signInAsAdmin();

        $this->arabic()->post(route('admin.cats.store'), ['name' => 'design'])
            ->assertSessionHas('admin_status', 'تم إنشاء التصنيف.');

        $category = Category::where('name', 'design')->firstOrFail();

        $this->arabic()->post(route('admin.cats.update'), ['id' => $category->id, 'name' => 'designs'])
            ->assertSessionHas('admin_status', 'تم تحديث التصنيف.');

        $this->arabic()->from(route('admin.cats.index'))
            ->post(route('admin.cats.delete', $category->id))
            ->assertSessionHas('admin_status', 'تم حذف التصنيف.');
    }

    public function test_the_admin_lines_for_a_student_read_in_arabic(): void
    {
        $this->signInAsAdmin();

        $this->arabic()->post(route('admin.students.store'), [
            'name' => 'Mona Ibrahim',
            'email' => 'mona@example.com',
            'speciality' => 'Backend',
        ])->assertSessionHas('admin_status', 'تمت إضافة الطالب.');

        $student = Student::where('email', 'mona@example.com')->firstOrFail();

        $this->arabic()->post(route('admin.students.update'), [
            'id' => $student->id,
            'name' => 'Mona Fathy',
            'email' => 'mona@example.com',
        ])->assertSessionHas('admin_status', 'تم تحديث بيانات الطالب.');

        $this->arabic()->from(route('admin.students.index'))
            ->post(route('admin.students.delete', $student->id))
            ->assertSessionHas('admin_status', 'تم حذف الطالب.');
    }

    public function test_the_admin_lines_for_a_trainer_read_in_arabic(): void
    {
        $this->signInAsAdmin();

        $this->arabic()->post(route('admin.trainers.store'), [
            'name' => 'Yahia Srour',
            'phone' => '01000000000',
            'speciality' => 'Web Development',
            'img' => UploadedFile::fake()->image('trainer.png'),
        ])->assertSessionHas('admin_status', 'تمت إضافة المدرّب.');

        $trainer = Trainer::where('name', 'Yahia Srour')->firstOrFail();

        $this->arabic()->post(route('admin.trainers.update'), [
            'id' => $trainer->id,
            'name' => 'Yahia Srour',
            'speciality' => 'Laravel',
        ])->assertSessionHas('admin_status', 'تم تحديث بيانات المدرّب.');

        $this->arabic()->from(route('admin.trainers.index'))
            ->post(route('admin.trainers.delete', $trainer->id))
            ->assertSessionHas('admin_status', 'تم حذف المدرّب.');
    }

    public function test_the_admin_lines_for_a_course_read_in_arabic(): void
    {
        $this->signInAsAdmin();
        $course = $this->course();

        $this->arabic()->post(route('admin.courses.update'), $this->courseForm($course) + ['name' => 'PHP Advanced'])
            ->assertSessionHas('admin_status', 'تم تحديث الدورة.');

        $this->arabic()->from(route('admin.courses.index'))
            ->post(route('admin.courses.delete', $course->id))
            ->assertSessionHas('admin_status', 'تم حذف الدورة.');

        $this->arabic()->post(route('admin.courses.store'), [
            'name' => 'PHP Basics',
            'price' => '1500',
            'small_desc' => 'Start with PHP',
            'desc' => 'A longer description of the course.',
            'category_id' => $course->category_id,
            'trainer_id' => $course->trainer_id,
            'language' => 'en',
            'img' => UploadedFile::fake()->image('course.png'),
        ])->assertSessionHas('admin_status', 'تم إنشاء الدورة.');
    }

    public function test_the_archive_and_removal_lines_read_in_arabic(): void
    {
        $this->signInAsAdmin();
        $course = $this->course();
        $student = Student::factory()->create(['name' => 'Mona Fathy']);
        $student->courses()->attach($course->id, ['status' => 'approve']);

        $this->arabic()->from(route('admin.courses.index'))
            ->post(route('admin.courses.archive', $course->id))
            ->assertSessionHas('admin_status', 'أُرشفت دورة PHP Basics وأُزيلت من الموقع العام، ولم تعد تستقبل طلبات جديدة، وسجلّها ما يزال محفوظًا.');

        $this->arabic()->from(route('admin.courses.index'))
            ->post(route('admin.courses.unarchive', $course->id))
            ->assertSessionHas('admin_status', 'عادت دورة PHP Basics إلى الموقع العام.');

        $this->arabic()->from(route('admin.students.index'))
            ->post(route('admin.students.archive', $student->id))
            ->assertSessionHas('admin_status', 'أُرشف الطالب Mona Fathy وأُزيل من القوائم العاملة، ويبقى سجلّه محفوظًا.');

        $this->arabic()->from(route('admin.students.index'))
            ->post(route('admin.students.unarchive', $student->id))
            ->assertSessionHas('admin_status', 'عاد الطالب Mona Fathy إلى القوائم العاملة.');

        $this->arabic()->post(route('admin.students.removeCourse', [$student->id, $course->id]))
            ->assertSessionHas('admin_status', 'أُزيل الطالب Mona Fathy من دورة PHP Basics، وسُجّلت الإزالة أدناه.');
    }

    public function test_the_delete_refusals_read_in_arabic_with_the_number_in_agreement(): void
    {
        $this->signInAsAdmin();
        $course = $this->course();
        $student = Student::factory()->create(['name' => 'Mona Fathy']);
        $student->courses()->attach($course->id, ['status' => 'pending']);

        // one student waiting on the course: the singular sentence
        $this->arabic()->from(route('admin.courses.index'))
            ->post(route('admin.courses.delete', $course->id))
            ->assertSessionHas('admin_error', 'لا يمكن حذف دورة PHP Basics، فعليها طالب واحد مسجّل أو منتظر للرد. أرشفها بدلًا من حذفها: تخرج من الموقع العام ويبقى سجلّ الالتحاق محفوظًا.');

        // three of them: the sentence that carries the number
        foreach (Student::factory()->count(2)->create() as $extra) {
            $extra->courses()->attach($course->id, ['status' => 'approve']);
        }

        $this->arabic()->from(route('admin.courses.index'))
            ->post(route('admin.courses.delete', $course->id))
            ->assertSessionHas('admin_error', 'لا يمكن حذف دورة PHP Basics، فعليها 3 طلاب مسجّلون أو منتظرون للرد. أرشفها بدلًا من حذفها: تخرج من الموقع العام ويبقى سجلّ الالتحاق محفوظًا.');

        // a student who still holds a request
        $this->arabic()->from(route('admin.students.index'))
            ->post(route('admin.students.delete', $student->id))
            ->assertSessionHas('admin_error', 'لا يمكن حذف الطالب Mona Fathy، فعليه طلب دورة واحد مسجّل. أرشف الطالب بدلًا من حذفه: يخرج من القوائم العاملة ويبقى سجلّه محفوظًا.');

        // a category that still holds the course
        $this->arabic()->from(route('admin.cats.index'))
            ->post(route('admin.cats.delete', $course->category_id))
            ->assertSessionHas('admin_error', 'لا يزال التصنيف '.Category::find($course->category_id)->name.' يحمل دورة واحدة. انقلها إلى تصنيف آخر أولًا ثم احذف التصنيف.');

        // a trainer who still teaches two of them
        Course::factory()->create([
            'category_id' => $course->category_id,
            'trainer_id' => $course->trainer_id,
        ]);

        $this->arabic()->from(route('admin.trainers.index'))
            ->post(route('admin.trainers.delete', $course->trainer_id))
            ->assertSessionHas('admin_error', 'لا يزال المدرّب '.Trainer::find($course->trainer_id)->name.' يدرّس دورتين. انقلها إلى مدرّب آخر أولًا ثم احذف المدرّب.');
    }

    public function test_the_trainer_lines_read_in_arabic(): void
    {
        Notification::fake();
        $trainer = $this->trainer();
        $this->signIn($trainer);

        $this->arabic()->patch('/trainer/profile', [
            'name' => 'Updated trainer',
            'phone' => '+20 1234567',
            'speciality' => 'Laravel',
        ])->assertSessionHas('trainer_status', 'تم حفظ ملف المدرّب.');

        $this->arabic()->post('/trainer/profile/password', [
            'password' => self::CHANGED,
            'password_confirmation' => self::CHANGED,
            'current_password' => self::PASSWORD,
        ])->assertSessionHas('trainer_status', 'تم تغيير كلمة المرور، وتم تسجيل الخروج من جلسات المدرّب الأخرى.');

        $this->arabic()->post('/trainer/forgot-password', ['email' => 'nobody@example.test'])
            ->assertSessionHas('trainer_status', 'إذا كان بريد المدرّب هذا مسجّلًا فسيُرسل إليه رابط كلمة المرور.');

        $token = Password::broker('trainers')->createToken($trainer->fresh());
        $this->arabic()->get('/trainer/reset-password/'.$token.'?email='.$trainer->email)
            ->assertRedirect('/trainer/reset-password');

        $this->arabic()->post('/trainer/reset-password', [
            'password' => 'Another-Academy-Password1',
            'password_confirmation' => 'Another-Academy-Password1',
        ])->assertSessionHas('trainer_status', 'تم حفظ كلمة المرور. سجّل الدخول بكلمة المرور الجديدة.');
    }

    public function test_the_student_reset_line_reads_in_arabic(): void
    {
        $student = Student::create([
            'name' => 'Mona',
            'email' => 'mona@example.com',
            'password' => Hash::make('secret-password'),
            'email_verified_at' => now(),
        ]);

        $url = URL::temporarySignedRoute('student.password.reset', now()->addMinutes(60), [
            'id' => $student->id,
            'hash' => $student->passwordResetHash(),
        ]);

        $this->arabic()->post($url, [
            'password' => 'Brand-New-Secret1',
            'password_confirmation' => 'Brand-New-Secret1',
        ])->assertSessionHas('student_status', 'تم تغيير كلمة المرور، وأنت مسجّل الدخول بها الآن.');
    }

    public function test_the_english_lines_are_the_words_they_were(): void
    {
        $this->signInAsAdmin();
        $course = $this->course();
        $student = Student::factory()->create(['name' => 'Mona Ibrahim']);
        $student->courses()->attach($course->id, ['status' => 'pending']);

        $this->post(route('admin.cats.store'), ['name' => 'design'])
            ->assertSessionHas('admin_status', 'Category created.');

        $this->from(route('admin.courses.index'))
            ->post(route('admin.courses.archive', $course->id))
            ->assertSessionHas('admin_status', 'PHP Basics is archived. It is off the public site and no longer takes new requests; its history is still here.');

        $this->from(route('admin.courses.index'))
            ->post(route('admin.courses.delete', $course->id))
            ->assertSessionHas('admin_error', 'PHP Basics has 1 student enrolled or waiting for an answer, so the course cannot be deleted. Archive it instead: it leaves the public site and keeps its enrolment history.');

        $this->from(route('admin.students.index'))
            ->post(route('admin.students.delete', $student->id))
            ->assertSessionHas('admin_error', 'Mona Ibrahim has 1 course request on record, so the student cannot be deleted. Archive the student instead: they leave the working lists and keep their history.');

        $this->from(route('admin.students.index'))
            ->post(route('admin.students.removeCourse', [$student->id, $course->id]))
            ->assertSessionHas('admin_status', 'Mona Ibrahim was removed from PHP Basics. The removal is on record below.');
    }

    /**
     * The next request answers in Arabic, the way the language switcher leaves
     * the session.
     */
    private function arabic()
    {
        return $this->withSession(['locale' => 'ar']);
    }

    private function course(): Course
    {
        $category = Category::factory()->create(['name' => 'programming']);
        $trainer = Trainer::factory()->create(['name' => 'Yahia Srour']);

        return Course::factory()->create([
            'name' => 'PHP Basics',
            'category_id' => $category->id,
            'trainer_id' => $trainer->id,
            'img' => 'nonexistent-photo.png',
        ]);
    }

    /**
     * The edit form's payload: the fields the course already holds, so only the
     * name in the test changes.
     */
    private function courseForm(Course $course): array
    {
        return [
            'id' => $course->id,
            'name' => $course->name,
            'price' => (string) $course->price,
            'small_desc' => $course->small_desc,
            'desc' => $course->desc,
            'category_id' => $course->category_id,
            'trainer_id' => $course->trainer_id,
            'language' => 'en',
        ];
    }

    private function trainer(): Trainer
    {
        $trainer = Trainer::factory()->create();
        $trainer->email = 'coach@example.test';
        $trainer->password = Hash::make(self::PASSWORD);
        $trainer->save();

        return $trainer;
    }

    private function signIn(Trainer $trainer): void
    {
        Auth::forgetGuards();
        $this->post('/trainer/login', ['email' => $trainer->email, 'password' => self::PASSWORD])
            ->assertRedirect('/trainer');
    }
}
