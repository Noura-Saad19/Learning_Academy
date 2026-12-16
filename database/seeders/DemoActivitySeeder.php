<?php

namespace Database\Seeders;

use App\Models\Admin;
use App\Models\Coupon;
use App\Models\Course;
use App\Models\CourseQuestion;
use App\Models\Invoice;
use App\Models\LessonProgress;
use App\Models\Payment;
use App\Models\Review;
use App\Models\Student;
use App\Models\Trainer;
use App\Notifications\CourseQuestionAsked;
use App\Notifications\EnrollmentRequested;
use App\Notifications\ReviewAwaitingModeration;
use Illuminate\Database\Seeder;
use Illuminate\Notifications\Channels\DatabaseChannel;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;

/**
 * Everything else a visitor can create, so no page of the demo is empty.
 *
 * The other seeders fill the catalogue: categories, trainers, courses, lessons,
 * reviews, testimonials. What is left are the pages a visitor reaches from the
 * dashboard, the trainer workspace and the student area, and each of them was
 * an empty state on a fresh demo: no coupons, no payments or invoices, nobody
 * waiting for a place, an empty inbox, no questions on a course, no certificate.
 * A demo that only shows empty states shows nothing of what the site does.
 *
 * The rows are written the way the application writes them - a payment points at
 * the enrolment it settles, an invoice at its payment, a question at a lesson on
 * its own course, a coupon at the trainer who issued it - so the pages that read
 * them read them as real records rather than as filler. The last three blocks
 * cover what only a visitor's own actions would otherwise create: the newsletter
 * list, the two bells, and the lessons and question of the trainer's own course.
 *
 * Every block leaves existing rows alone, so a reset restores the sample content
 * without overwriting what the seeder itself already wrote.
 */
class DemoActivitySeeder extends Seeder
{
    public function run()
    {
        $admin = Admin::query()->orderBy('id')->first();
        // The demo trainer, not simply the first trainer: the coupons are the
        // trainer workspace's own page, and a visitor who signs in as the demo
        // trainer should find them there rather than on somebody else's.
        $trainer = Trainer::query()->where('email', config('demo.accounts.trainer.email'))->first()
            ?? Trainer::query()->orderBy('id')->first();
        $student = Student::query()->where('email', config('demo.accounts.student.email'))->first();

        $this->rejectionReasons();
        $this->coupons($admin, $trainer);
        $this->paymentsAndInvoices($admin);
        $this->waitingList($student);
        $this->inbox($admin);
        $this->questions($student, $trainer, $admin);
        $this->certificate($student);
        $this->activity($admin);
        $this->subscribers();
        // The trainer's own course last, because the notice it writes reads the
        // question this block asks on it.
        $question = $this->trainerCourse($trainer);
        $this->notices($question);
    }

    /**
     * The reasons the academy offers when it refuses a request. The admin's
     * refusal box is empty without them.
     */
    private function rejectionReasons(): void
    {
        if (DB::table('rejection_reasons')->exists()) {
            return;
        }

        $reasons = [
            ['The course is full for this intake.', 'الدورة مكتملة في هذه الدفعة.', 1],
            ['The request did not include the documents the course asks for.', 'لم يتضمن الطلب المستندات التي تطلبها الدورة.', 2],
            ['The applicant is outside the age range for this course.', 'المتقدم خارج الفئة العمرية لهذه الدورة.', 3],
            ['The academy has not confirmed the payment yet.', 'لم تؤكد الأكاديمية الدفع بعد.', 4],
        ];

        foreach ($reasons as [$english, $arabic, $position]) {
            DB::table('rejection_reasons')->insert([
                'text_en' => $english,
                'text_ar' => $arabic,
                'position' => $position,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    /**
     * Four codes: one the academy runs itself, one the trainer's that the
     * academy approved, one still waiting for a decision, and one it refused.
     * The trainer's coupons page and the admin's coupon page each show a
     * different state without anybody having to create one first.
     */
    private function coupons(?Admin $admin, ?Trainer $trainer): void
    {
        if (DB::table('coupons')->exists()) {
            return;
        }

        $course = $trainer ? $trainer->courses()->orderBy('id')->first() : null;

        $rows = [
            [
                'code' => 'ACADEMY10', 'type' => Coupon::TYPE_PERCENT, 'value' => 10,
                'course_id' => null, 'max_uses' => 100, 'trainer_id' => null,
                'approved_at' => now(), 'refusal_reason' => null,
            ],
            [
                'code' => 'EARLYBIRD', 'type' => Coupon::TYPE_FIXED, 'value' => 300,
                'course_id' => $course->id ?? null, 'max_uses' => 25, 'trainer_id' => $trainer->id ?? null,
                'approved_at' => now(), 'refusal_reason' => null,
            ],
            [
                'code' => 'NEWTERM', 'type' => Coupon::TYPE_PERCENT, 'value' => 15,
                'course_id' => $course->id ?? null, 'max_uses' => null, 'trainer_id' => $trainer->id ?? null,
                'approved_at' => null, 'refusal_reason' => null,
            ],
            [
                'code' => 'HALFPRICE', 'type' => Coupon::TYPE_PERCENT, 'value' => 50,
                'course_id' => $course->id ?? null, 'max_uses' => null, 'trainer_id' => $trainer->id ?? null,
                'approved_at' => null,
                'refusal_reason' => 'Half the fee is more than the academy can take off a course.',
            ],
        ];

        foreach ($rows as $row) {
            $row['is_active'] = true;
            $row['created_by'] = $row['trainer_id'] === null && $admin !== null ? $admin->id : null;
            $row['created_at'] = now();
            $row['updated_at'] = now();

            DB::table('coupons')->insert($row);
        }
    }

    /**
     * A payment and its invoice for every place the academy has already
     * confirmed, which is what the revenue page and the invoices page read.
     */
    private function paymentsAndInvoices(?Admin $admin): void
    {
        if (DB::table('payments')->exists()) {
            return;
        }

        $enrolments = DB::table('course_student')
            ->join('courses', 'courses.id', '=', 'course_student.course_id')
            ->where('course_student.status', 'approve')
            ->orderBy('course_student.id')
            ->get([
                'course_student.id as enrolment_id',
                'course_student.student_id',
                'course_student.course_id',
                'courses.price',
                'courses.name as course_name',
            ]);

        $sequence = 0;
        $year = (int) now()->year;

        foreach ($enrolments as $index => $enrolment) {
            $paidAt = Carbon::now()->subDays(20 - ($index % 15))->setTime(11, 15);

            $paymentId = DB::table('payments')->insertGetId([
                'course_student_id' => $enrolment->enrolment_id,
                'student_id' => $enrolment->student_id,
                'course_id' => $enrolment->course_id,
                'amount' => (int) $enrolment->price,
                'currency' => 'EGP',
                'status' => Payment::PAID,
                'gateway' => null,
                'paid_at' => $paidAt,
                'created_at' => $paidAt,
                'updated_at' => $paidAt,
            ]);

            $sequence++;
            $student = DB::table('students')->where('id', $enrolment->student_id)->first();
            $trainerName = DB::table('trainers')
                ->join('courses', 'courses.trainer_id', '=', 'trainers.id')
                ->where('courses.id', $enrolment->course_id)
                ->value('trainers.name');

            DB::table('invoices')->insert([
                'number' => sprintf('INV-%d-%04d', $year, $sequence),
                'year' => $year,
                'sequence' => $sequence,
                'student_id' => $enrolment->student_id,
                'course_id' => $enrolment->course_id,
                'payment_id' => $paymentId,
                'course_student_id' => $enrolment->enrolment_id,
                'issued_on' => $paidAt->toDateString(),
                'status' => Invoice::ISSUED,
                'subtotal' => (int) $enrolment->price,
                'discount' => 0,
                'discount_code' => null,
                'tax_rate' => 0,
                'tax_amount' => 0,
                'total' => (int) $enrolment->price,
                // The invoice keeps the academy's details as they were on the
                // day it was issued, so renaming the academy does not rewrite
                // an invoice that has already gone to a student.
                'academy_name' => \App\Support\Academy::name(),
                'academy_address' => null,
                'academy_phone' => null,
                'academy_email' => null,
                'academy_tax_number' => null,
                'student_name' => $student->name ?? 'Student',
                'student_email' => $student->email ?? null,
                'course_name' => $enrolment->course_name,
                'course_trainer' => $trainerName,
                'created_at' => $paidAt,
                'updated_at' => $paidAt,
            ]);
        }
    }

    /**
     * Two people waiting for a place, and one who was offered a place and has
     * not answered yet, so the waiting list page shows both states.
     */
    private function waitingList(?Student $demoStudent): void
    {
        if (DB::table('course_waiting_list')->exists()) {
            return;
        }

        $course = Course::query()->orderBy('id')->first();

        if ($course === null) {
            return;
        }

        // Students who are not on the course: the waiting list is for the ones
        // who could not get a place.
        $students = Student::query()
            ->whereNotIn('id', function ($query) use ($course) {
                $query->select('student_id')->from('course_student')->where('course_id', $course->id);
            })
            ->orderBy('id')
            ->limit(3)
            ->get();

        foreach ($students as $index => $student) {
            $joined = Carbon::now()->subDays(4 - $index)->setTime(9, 30);

            DB::table('course_waiting_list')->insert([
                'course_id' => $course->id,
                'student_id' => $student->id,
                'status' => $index === 0 ? 'offered' : 'waiting',
                'source' => 'course_page',
                'joined_at' => $joined,
                'offered_at' => $index === 0 ? Carbon::now()->subHours(6) : null,
                'offer_expires_at' => $index === 0 ? Carbon::now()->addHours(18) : null,
                'created_at' => $joined,
                'updated_at' => $joined,
            ]);
        }
    }

    /**
     * The admin's inbox: three enquiries, one of them already answered, so the
     * page shows the answered and unanswered states.
     */
    private function inbox(?Admin $admin): void
    {
        if (DB::table('messages')->exists()) {
            return;
        }

        $enquiries = [
            ['Nour Hassan', 'nour.hassan@example.test', 'Starting date for the medical course',
                'Good evening. I would like to know when the next medical course starts and whether the lessons are in the evening.', 0],
            ['Omar Fathy', 'omar.fathy@example.test', 'Certificate after finishing',
                'Do I get a certificate with a verification code when I finish all the lessons?', 2],
            ['Salma Adel', 'salma.adel@example.test', 'Paying in two parts',
                'Can the fee be paid in two parts before the course starts?', 5],
        ];

        foreach ($enquiries as [$name, $email, $subject, $body, $daysAgo]) {
            $sentAt = Carbon::now()->subDays($daysAgo)->setTime(19, 40);

            $id = DB::table('messages')->insertGetId([
                'name' => $name,
                'email' => $email,
                'subject' => $subject,
                'message' => $body,
                'created_at' => $sentAt,
                'updated_at' => $sentAt,
            ]);

            if ($daysAgo === 0) {
                continue;
            }

            DB::table('message_replies')->insert([
                'message_id' => $id,
                'admin_id' => $admin->id ?? null,
                'sent_to' => $email,
                'body' => 'Good evening. Yes - the answer is on the course page, and the academy replies to every enquiry within one working day.',
                'sent_at' => $sentAt->copy()->addHours(14),
                'created_at' => $sentAt->copy()->addHours(14),
                'updated_at' => $sentAt->copy()->addHours(14),
            ]);
        }
    }

    /**
     * Questions on a course, answered by its trainer and by an admin, so the
     * course page's question list is not empty and the trainer has something to
     * answer in the workspace.
     */
    private function questions(?Student $student, ?Trainer $trainer, ?Admin $admin): void
    {
        if (DB::table('course_questions')->exists() || $student === null) {
            return;
        }

        $courses = Course::query()
            ->whereIn('id', DB::table('course_student')
                ->where('student_id', $student->id)
                ->where('status', 'approve')
                ->pluck('course_id'))
            ->with('lessons')
            ->get();

        foreach ($courses->take(2) as $course) {
            $lesson = $course->lessons->first();

            $asked = Carbon::now()->subDays(3)->setTime(20, 10);

            $questionId = DB::table('course_questions')->insertGetId([
                'course_id' => $course->id,
                'lesson_id' => $lesson->id ?? null,
                'student_id' => $student->id,
                'body' => 'I followed the first lesson twice and the last exercise still gives me a different result. Is the order of the steps what matters here?',
                'created_at' => $asked,
                'updated_at' => $asked,
            ]);

            DB::table('course_answers')->insert([
                'course_question_id' => $questionId,
                'trainer_id' => $course->trainer_id ?? ($trainer->id ?? null),
                'admin_id' => null,
                'body' => 'The order is the whole lesson. Do the steps in the order the lesson gives them, then compare your result with the one at the end of the lesson before you change anything.',
                'created_at' => $asked->copy()->addHours(16),
                'updated_at' => $asked->copy()->addHours(16),
            ]);
        }
    }

    /**
     * A finished course and the certificate it earned, so the student's
     * certificates page and the admin's certificate list have a row each.
     */
    private function certificate(?Student $student): void
    {
        if (DB::table('certificates')->exists() || $student === null) {
            return;
        }

        $course = Course::query()
            ->whereIn('id', DB::table('course_student')
                ->where('student_id', $student->id)
                ->where('status', 'approve')
                ->pluck('course_id'))
            ->with('lessons')
            ->first();

        if ($course === null) {
            return;
        }

        $opened = Carbon::now()->subDays(9);

        foreach ($course->lessons as $index => $lesson) {
            DB::table('lesson_progress')->insert([
                'student_id' => $student->id,
                'lesson_id' => $lesson->id,
                'first_opened_at' => $opened->copy()->addDays($index),
                'last_opened_at' => $opened->copy()->addDays($index)->addHour(),
            ]);
        }

        $issued = Carbon::now()->subDays(2)->setTime(12, 0);

        DB::table('certificates')->insert([
            'student_id' => $student->id,
            'course_id' => $course->id,
            // Drawn from the alphabet the app draws its own serials from
            // (no 0 or O, no 1, I or L), twelve characters, printed in groups
            // of four: K7M3-QXF2-BWT9.
            'serial' => 'K7M3QXF2BWT9',
            'student_name' => $student->name,
            'course_name' => $course->name,
            'lessons_count' => $course->lessons->count(),
            'issued_at' => $issued,
            'created_at' => $issued,
            'updated_at' => $issued,
        ]);
    }

    /**
     * A short history for the activity log, which otherwise says nothing has
     * happened on a demo that has just been seeded.
     */
    private function activity(?Admin $admin): void
    {
        if (DB::table('audit_entries')->exists()) {
            return;
        }

        $course = Course::query()->orderBy('id')->first();

        $entries = [
            ['coupon.approved', 'Coupon', 'EARLYBIRD', 6],
            ['course.updated', 'Course', $course->name ?? 'Course', 4],
            ['enrolment.approved', 'Enrolment', 'Demo Student', 3],
            ['review.published', 'Review', 'Programming Course 1', 1],
        ];

        foreach ($entries as [$action, $type, $label, $daysAgo]) {
            DB::table('audit_entries')->insert([
                'admin_id' => $admin->id ?? null,
                'admin_name' => $admin->username ?? 'Administrator',
                'action' => $action,
                'subject_type' => $type,
                'subject_id' => $course->id ?? null,
                'subject_label' => $label,
                'changes' => null,
                'ip' => '127.0.0.1',
                'created_at' => Carbon::now()->subDays($daysAgo),
            ]);
        }
    }

    /**
     * The addresses on the newsletter list.
     *
     * The footer form is the only way onto this list, so a demo nobody has
     * visited yet shows an empty screen and an empty CSV export. These are the
     * same people who wrote to the academy, subscribed on different days, so the
     * list has an order to it and the export has something to export.
     */
    private function subscribers(): void
    {
        if (DB::table('newsletters')->exists()) {
            return;
        }

        $addresses = [
            ['nour.hassan@example.test', 9],
            ['omar.fathy@example.test', 6],
            ['salma.adel@example.test', 4],
            ['youssef.ibrahim@example.test', 2],
            ['mona.sherif@example.test', 0],
        ];

        foreach ($addresses as [$email, $daysAgo]) {
            $at = Carbon::now()->subDays($daysAgo)->setTime(18, 20);

            // The column is unique: an address that is already on the list is
            // left as it is rather than failing the whole run.
            DB::table('newsletters')->insertOrIgnore([
                'email' => $email,
                'created_at' => $at,
                'updated_at' => $at,
            ]);
        }
    }

    /**
     * The demo trainer's course as a course somebody has actually taken.
     *
     * Its one enrolled student reads every lesson, which is what earns the
     * certificate the trainer's certificates page lists and what fills the
     * progress page; the student then asks a question, which is what the trainer
     * answers from the course page. Without this the workspace of the account a
     * visitor signs in as says "Opened 0 of 5", "No certificate has been issued",
     * and asks the trainer to answer a question nobody asked.
     *
     * The certificate is not written here: marking the last lesson complete
     * writes it, through the same hook the student's own button goes through, so
     * the row and its serial are the ones the application would have made.
     */
    private function trainerCourse(?Trainer $trainer): ?CourseQuestion
    {
        if ($trainer === null) {
            return null;
        }

        $course = $trainer->courses()->orderBy('id')->first();

        if ($course === null) {
            return null;
        }

        $student = Student::query()
            ->where('email', 'trainer-demo-approve@learningacademy.test')
            ->first();

        if ($student === null) {
            return null;
        }

        $lessons = $course->visibleLessons()->get();

        if ($lessons->isNotEmpty() && ! DB::table('lesson_progress')->where('student_id', $student->getKey())->exists()) {
            // One lesson a day, finishing a week ago, so the class does not look
            // as though it read everything in the same minute.
            $first = Carbon::now()->subDays(6)->setTime(19, 15);

            foreach ($lessons as $index => $lesson) {
                $opened = $first->copy()->addDays($index);

                LessonProgress::create([
                    'student_id' => $student->getKey(),
                    'lesson_id' => $lesson->getKey(),
                    'first_opened_at' => $opened,
                    'last_opened_at' => $opened->copy()->addMinutes(25),
                    'completed_at' => $opened->copy()->addMinutes(22),
                ]);
            }

            // The hook stamps the certificate when the last lesson is saved; the
            // date it carries is when that lesson was finished.
            $finished = $first->copy()->addDays($lessons->count() - 1)->addMinutes(22);

            DB::table('certificates')
                ->where('student_id', $student->getKey())
                ->where('course_id', $course->getKey())
                ->update(['issued_at' => $finished, 'created_at' => $finished, 'updated_at' => $finished]);
        }

        if (DB::table('course_questions')->where('course_id', $course->getKey())->exists()) {
            return null;
        }

        $asked = Carbon::now()->subDays(2)->setTime(20, 5);
        $firstLesson = $lessons->first();

        return CourseQuestion::create([
            'course_id' => $course->getKey(),
            'lesson_id' => $firstLesson === null ? null : $firstLesson->getKey(),
            'student_id' => $student->getKey(),
            'body' => 'I followed the last exercise twice and my answer still differs from the one at the end of the lesson. Which step decides the result?',
            'created_at' => $asked,
            'updated_at' => $asked,
        ]);
    }

    /**
     * The bell of the two accounts a visitor signs in as.
     *
     * Every row is written by the notification the application itself sends for
     * that event, through the database channel alone: the page reads the same
     * keys, prints the same sentences in either language, and links where the
     * real notice would link. The mail half is not sent - a seeder has no reader
     * to write to - and nothing here is written when the row already exists.
     */
    private function notices(?CourseQuestion $trainerQuestion): void
    {
        if (DB::table('notifications')->exists()) {
            return;
        }

        $channel = app(DatabaseChannel::class);
        $admins = Admin::query()->orderBy('id')->get();

        // Every request still waiting for an answer, to the academy and to the
        // trainer whose course it is: that is exactly who the live event tells.
        $pending = DB::table('course_student')->where('status', 'pending')->orderBy('id')->get();

        foreach ($pending as $enrolment) {
            $course = Course::find($enrolment->course_id);
            $student = Student::find($enrolment->student_id);

            if ($course === null || $student === null) {
                continue;
            }

            $readers = $admins->all();

            if ($course->trainer !== null) {
                $readers[] = $course->trainer;
            }

            $this->write($channel, $readers, function () use ($student, $course) {
                return new EnrollmentRequested($student, $course);
            }, Carbon::parse($enrolment->created_at));
        }

        // Every review still waiting for a decision, to the academy.
        foreach (Review::query()->where('status', Review::PENDING)->orderBy('id')->get() as $review) {
            $this->write($channel, $admins->all(), function () use ($review) {
                return new ReviewAwaitingModeration($review);
            }, Carbon::parse($review->created_at));
        }

        // The question the trainer's own course now carries, to that trainer.
        if ($trainerQuestion !== null && $trainerQuestion->course !== null && $trainerQuestion->course->trainer !== null) {
            $this->write($channel, [$trainerQuestion->course->trainer], function () use ($trainerQuestion) {
                return new CourseQuestionAsked($trainerQuestion);
            }, Carbon::parse($trainerQuestion->created_at));
        }
    }

    /**
     * One notice per reader.
     *
     * A notification carries its own id, and that id is the row's primary key, so
     * two readers cannot share one instance. The row is then dated to the event
     * it describes rather than to the moment the seeder ran, which is what the
     * page prints.
     *
     * @param  array<int, mixed>  $readers
     */
    private function write(DatabaseChannel $channel, array $readers, callable $make, Carbon $at): void
    {
        foreach ($readers as $reader) {
            $notification = $make();
            // The row's primary key is the notification's own id, so it has to
            // exist before the channel writes the row.
            $notification->id = (string) Str::uuid();

            $channel->send($reader, $notification);

            DB::table('notifications')
                ->where('id', $notification->id)
                ->update(['created_at' => $at, 'updated_at' => $at]);
        }
    }
}
