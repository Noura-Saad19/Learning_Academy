<?php

namespace App\Providers;

use App\Models\Admin;
use App\Models\AuditEntry;
use App\Models\Category;
use App\Models\Certificate;
use App\Models\Coupon;
use App\Models\CouponRedemption;
use App\Models\Course;
use App\Models\CourseAnswer;
use App\Models\CourseQuestion;
use App\Models\MessageReply;
use App\Models\WinbackEmail;
use App\Models\CourseStudent;
use App\Models\EnrollmentRemoval;
use App\Models\Invoice;
use App\Models\Lesson;
use App\Models\LessonProgress;
use App\Models\Message;
use App\Models\Newsletter;
use App\Models\Payment;
use App\Models\PaymentLinkEvent;
use App\Models\PaymentRefund;
use App\Models\Payout;
use App\Models\RejectionReason;
use App\Models\Review;
use App\Models\Setting;
use App\Models\SiteContent;
use App\Models\Student;
use App\Models\Testmonial;
use App\Models\Trainer;
use App\Models\TrainerPermission;
use App\Models\User;
use App\Models\WaitingListEntry;
use App\Observers\AuditObserver;
use Illuminate\Support\ServiceProvider;

/**
 * Which models leave a line in the dashboard's audit log.
 *
 * The list is the whole answer to "will the next screen be recorded?". A screen
 * that saves one of these is recorded without calling anything, so a new admin
 * page is covered by being built the way the rest of the dashboard is built.
 * The models that are deliberately not recorded are named beside them, with the
 * reason, and tests/Feature/Admin/AuditCoverageTest fails when a model in
 * app/Models is in neither list. Adding a model therefore asks the question
 * once, when it is added, instead of leaving the gap to be found later.
 *
 * Everything here is recorded for the admin guard only: the observer writes
 * nothing unless an admin is signed in, so a student's own pages and the
 * payment gateway's callback pass through without a line.
 */
class AuditServiceProvider extends ServiceProvider
{
    /**
     * Recorded: every model the dashboard creates, edits or deletes.
     *
     * @var array<int, class-string>
     */
    private const AUDITED = [
        Admin::class,
        Category::class,
        Coupon::class,
        Course::class,
        EnrollmentRemoval::class,
        Lesson::class,
        RejectionReason::class,
        Review::class,
        Setting::class,
        Student::class,
        Trainer::class,
        WaitingListEntry::class,
    ];

    /**
     * Not recorded, and why. Each of these is a real answer, not a gap: a write
     * to any of them is either not an admin's action or not a change to
     * something the academy keeps.
     *
     * @var array<class-string, string>
     */
    private const NOT_AUDITED = [
        AuditEntry::class => 'The log itself: it is append-only, and an entry about an entry would never end.',
        Certificate::class => 'Issued and withdrawn by App\Support\Certificates when a course is finished or a lesson is taken back: the student\'s own progress writes it, and no dashboard screen does.',
        CouponRedemption::class => 'Written by the payment path when a code is used, never by the dashboard.',
        CourseQuestion::class => 'A question a student asked on a course page. The student writes it, and hiding it is recorded on the row itself with the reason.',
        WinbackEmail::class => 'The record of one nudge the scheduled command wrote to a student about a course. The command writes it, not a dashboard screen, and it exists so nobody is written to twice.',
        MessageReply::class => 'One answer the academy wrote to a contact-form message, kept with how its send ended. The reply form writes it, and a failed send is marked on the row rather than logged as a change.',
        CourseAnswer::class => 'The answer to a course question, written by the course trainer or by an admin moderating. One row per question, replaced in place rather than edited from a dashboard form.',
        CourseStudent::class => 'The enrolment row. Its changes are recorded where they are made, by the service that decides or removes an enrolment.',
        LessonProgress::class => 'The student\'s own record of how far they got. Their lesson page writes it and the trainer reads it, so it is not a change the dashboard makes.',
        Message::class => 'A message from the public contact form. The visitor wrote it, not an admin.',
        Newsletter::class => 'A newsletter address from the public form. The visitor wrote it, not an admin.',
        Invoice::class => 'Issued once, then only refunded or cancelled, and each of those writes its own line: an invoice is never edited in place, and its number may never be reused.',
        Payment::class => 'Written by the payment path, the gateway callback and the desk-payment form. The desk recording leaves its own line through App\\Services\\Payments\\RecordManualPayment.',
        PaymentLinkEvent::class => 'The ledger of what happened to a payment link: the sweep writes the expiries and the two admin controls write their own entries in the activity log when they act.',
        PaymentRefund::class => 'Recorded by App\Services\Payments\RecordRefund, which writes its own entry for the refund in one place.',

        Payout::class => 'Money paid out to a trainer: recorded by hand on the trainer payouts screen, and never edited to correct a balance.',
        SiteContent::class => 'Homepage copy, seeded rather than edited on the dashboard.',
        Testmonial::class => 'Homepage testimonials, seeded rather than edited on the dashboard.',
        TrainerPermission::class => 'A trainer capability. Granted and revoked through the trainer form, which records both in one place.',
        User::class => 'The framework model. This project has no users table and nothing writes it.',
    ];

    public function boot()
    {
        foreach (self::audited() as $model) {
            $model::observe(AuditObserver::class);
        }
    }

    /**
     * @return array<int, class-string>
     */
    public static function audited(): array
    {
        return self::AUDITED;
    }

    /**
     * @return array<class-string, string>
     */
    public static function notAudited(): array
    {
        return self::NOT_AUDITED;
    }
}
