<?php

use App\Http\Controllers\Admin\AcademySettingsController;
use App\Http\Controllers\Admin\ActivityController;
use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\HomeController;
use App\Http\Controllers\Admin\ProfileController;
use App\Http\Controllers\front\ContactController;
use App\Http\Controllers\Admin\CommissionController;
use App\Http\Controllers\Admin\CourseController;
use App\Http\Controllers\Admin\CouponController;
use App\Http\Controllers\Admin\KpiController;
use App\Http\Controllers\Admin\EnrollmentRequestController;
use App\Http\Controllers\front\CoursesController;
use App\Http\Controllers\front\HomepageController;
use App\Http\Controllers\front\MessageController;
use App\Http\Controllers\Admin\CatController;
use App\Http\Controllers\Admin\ReasonController;
use App\Http\Controllers\Admin\RevenueController;
use App\Http\Controllers\LanguageController;
use App\Http\Controllers\Admin\TrainerController;
use App\Http\Controllers\Admin\InvoiceController;
use App\Http\Controllers\Admin\StudentController;
use App\Http\Controllers\Admin\NotificationController as AdminNotificationController;
use App\Http\Controllers\Admin\ReviewController as AdminReviewController;
use App\Http\Controllers\Student\AuthController as StudentAuthController;
use App\Http\Controllers\Student\PasswordResetController as StudentPasswordController;
use App\Http\Controllers\Student\PasswordSetupController as StudentPasswordSetupController;
use App\Http\Controllers\Student\ProfileController as StudentProfileController;
use App\Http\Controllers\Student\EnrollmentController;
use App\Http\Controllers\Student\LessonController as StudentLessonController;
use App\Http\Controllers\Student\CertificateController as StudentCertificateController;
use App\Http\Controllers\CertificateVerificationController;
use App\Http\Controllers\Student\NotificationController as StudentNotificationController;
use App\Http\Controllers\Student\ReviewController as StudentReviewController;
use App\Http\Controllers\Student\VerificationController;
use App\Http\Controllers\LessonController;
use App\Http\Controllers\LessonFileController;
use App\Http\Controllers\Student\WaitingListController;
use App\Http\Controllers\Admin\WaitingListController as AdminWaitingListController;
use App\Http\Controllers\PaymentController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

Route::get('/', [HomepageController::class, 'index'])->name('front.homepage');

// The language switcher. One address for the whole site, so the public pages,
// the student area and the dashboard all change language the same way.
Route::get('/language/{locale}', [LanguageController::class, 'switch'])->name('language.switch');

// The demo sign-in buttons on the three sign-in pages: one button per area, so
// a visitor from a CV sees the work instead of typing a password. The controller
// answers 404 unless DEMO_MODE is on, and only signs in the accounts in
// config/demo.php.
Route::post('/demo/login/{role}', [\App\Http\Controllers\DemoLoginController::class, 'login'])
    ->middleware('throttle:10,1')
    ->name('demo.login');

// Where the browser signs its private notification channel, when the academy has
// Pusher configured. One address for the three areas: the controller reads
// whichever guard is signed in and authorises only that reader's own channel, so
// there is nothing here to get wrong per area. Counted per connection because it
// is reachable without an account and answers 403 to anyone without one.
Route::post('/notifications/push-auth', \App\Http\Controllers\PushAuthController::class)
    ->middleware('throttle:60,1')
    ->name('notifications.push-auth');

// The page those buttons replaced. The address is in links that are already out
// there, so it forwards to the student sign-in page rather than answering 404 -
// and it forwards with the flag off too, because a dead link helps nobody.
Route::get('/demo', fn () => redirect()->route('student.login'));
Route::get('/category/{id}', [CoursesController::class, 'category'])->name('front.courses.category');
Route::get('/category/{id}/course/{c_id}', [CoursesController::class, 'show'])->name('front.show');
Route::get('/contact', [ContactController::class, 'index'])->name('front.contact');

// Checking a certificate. Open to anybody on purpose: the person holding the
// paper is usually not the person who earned it, and an employer will not make
// an account here to read one line. The code is drawn at random rather than
// counted up, so this is not a way to walk the roll, and both routes are counted
// per connection on top of that.
// The two pages the footer links to. Public, and the words come from the
// academy's own settings row.
Route::get('/privacy', [\App\Http\Controllers\LegalController::class, 'privacy'])->name('front.legal.privacy');
Route::get('/terms', [\App\Http\Controllers\LegalController::class, 'terms'])->name('front.legal.terms');

Route::get('/verify', [CertificateVerificationController::class, 'form'])
    ->middleware('throttle:30,1')
    ->name('certificates.verify');
Route::get('/verify/{code}', [CertificateVerificationController::class, 'show'])
    ->where('code', '[A-Za-z0-9-]{1,40}')
    ->middleware('throttle:30,1')
    ->name('certificates.verify.code');
// Anyone can post to these two, so each is counted per connection; the
// limits themselves live in RouteServiceProvider, and the answer to a visitor
// who has used them up is in App\Exceptions\Handler.
Route::post('/message/newsletter', [MessageController::class, 'newsletter'])
    ->middleware('throttle:public-newsletter')
    ->name('front.message.newsletter');
Route::post('/message/contact', [MessageController::class, 'contact'])
    ->middleware('throttle:public-contact')
    ->name('front.message.contact');


// Paying for a place.
//
// The link in the email is signed and expires, so a guessable id is not a way
// in and a forwarded message stops working. Every state change is a POST with
// the token, like the rest of the site.
Route::get('/pay/{payment}', [PaymentController::class, 'show'])
    ->where('payment', '[1-9][0-9]{0,17}')
    ->middleware(['signed', 'throttle:20,1'])
    ->name('payments.show');

Route::post('/pay/{payment}', [PaymentController::class, 'pay'])
    ->where('payment', '[1-9][0-9]{0,17}')
    ->middleware(['signed', 'throttle:10,1'])
    ->name('payments.pay');

// A coupon, applied on the page the student pays on. The same signed link is
// the credential: only the person holding the message can change what this
// payment costs, and the code's own rules decide by how much.
Route::post('/pay/{payment}/coupon', [PaymentController::class, 'applyCoupon'])
    ->where('payment', '[1-9][0-9]{0,17}')
    ->middleware(['signed', 'throttle:10,1'])
    ->name('payments.coupon.apply');

Route::post('/pay/{payment}/coupon/remove', [PaymentController::class, 'removeCoupon'])
    ->where('payment', '[1-9][0-9]{0,17}')
    ->middleware(['signed', 'throttle:10,1'])
    ->name('payments.coupon.remove');

// Test mode only: a stand-in for the gateway's callback, for a laptop with no
// address Paymob can reach. It is not registered in live mode, and the
// controller refuses it again there.
if (config('services.paymob.mode') !== 'live') {
    Route::post('/pay/{payment}/simulate', [PaymentController::class, 'simulate'])
        ->where('payment', '[1-9][0-9]{0,17}')
        ->middleware(['signed', 'throttle:10,1'])
        ->name('payments.simulate');
}

// Where Paymob sends the browser back to. Read-only: it never marks anything
// paid, because a redirect proves nothing.
Route::get('/pay/{payment}/return', [PaymentController::class, 'returned'])
    ->where('payment', '[1-9][0-9]{0,17}')
    ->name('payments.return');

// Paymob's transaction callback. No session and no CSRF token: it is verified
// by the HMAC on its query string.
Route::post('/payments/paymob/webhook', [PaymentController::class, 'webhook'])
    ->middleware('throttle:120,1')
    ->name('payments.webhook');


// The student area. Every address starts with /student and every route name
// with "student.", so a route inside the group names only what comes after
// that: ->name('login') is student.login, and '/login' is /student/login.
Route::prefix('student')->name('student.')->group(function () {
    // The forms a visitor fills in to get a session, and the two posts that
    // open one. A student who already has a session is sent to their own area
    // instead of being shown them: the token in a form left open in another tab
    // belongs to the session that tab has since replaced, so that form could
    // only come back as "your session expired". The signed-in student is the
    // student guard's answer rather than the default guard's, so it is named.
    Route::middleware('signedIn:student,student.enrollments')->group(function () {
        Route::get('/login', [StudentAuthController::class, 'login'])->name('login');
        Route::post('/do-login', [StudentAuthController::class, 'doLogin'])->name('doLogin');
        Route::get('/register', [StudentAuthController::class, 'register'])->name('register');
        Route::post('/register', [StudentAuthController::class, 'store'])->name('doRegister');
    });

    // Setting a new password from a link we email. The link is signed and expires
    // like the verification link, and it carries the hash of the password on the
    // row, so it stops working once it has been used.
    Route::get('/password/forgot', [StudentPasswordController::class, 'requestForm'])
        ->name('password.request');
    Route::post('/password/email', [StudentPasswordController::class, 'sendLink'])
        ->middleware('throttle:student-password-email')
        ->name('password.email');
    Route::get('/password/reset/{id}/{hash}', [StudentPasswordController::class, 'resetForm'])
        ->middleware(['signed', 'throttle:6,1'])
        ->name('password.reset');
    Route::post('/password/reset/{id}/{hash}', [StudentPasswordController::class, 'updatePassword'])
        ->middleware(['signed', 'throttle:6,1'])
        ->name('password.update');

    // The link a student the academy wrote by hand opens to give their own
    // account a password. Signed, expiring after a day, and tied to the empty
    // password on the row, so it works once.
    Route::get('/set-password/{id}/{hash}', [StudentPasswordSetupController::class, 'show'])
        ->middleware(['signed', 'throttle:6,1'])
        ->name('password.setup');
    Route::post('/set-password/{id}/{hash}', [StudentPasswordSetupController::class, 'save'])
        ->middleware(['signed', 'throttle:6,1'])
        ->name('password.setup.save');

    Route::get('/email/verify', [VerificationController::class, 'notice'])
        ->name('verification.notice');
    Route::get('/email/verify/{id}/{hash}', [VerificationController::class, 'verify'])
        ->middleware(['signed', 'throttle:6,1'])
        ->name('verification.verify');
    Route::post('/email/verification-notification', [VerificationController::class, 'resend'])
        ->middleware('throttle:6,1')
        ->name('verification.send');

    Route::middleware('StudentAuth:student')->group(function () {
        // A POST, so another page cannot sign a student out with an image tag, and
        // the form that sends it carries the CSRF token like every other form.
        Route::post('/logout', [StudentAuthController::class, 'logout'])->name('logout');
    });

    Route::middleware('StudentAuth:student')->group(function () {
        // The student's own account stays readable before confirmation; a new
        // email address still has to be confirmed before asking for a course.
        Route::get('/profile', [StudentProfileController::class, 'edit'])->name('profile.edit');
        Route::post('/profile', [StudentProfileController::class, 'update'])->name('profile.update');
        Route::post('/profile/password', [StudentProfileController::class, 'updatePassword'])->name('profile.password');
        // The student's own photo, set, changed and removed from this page.
        Route::post('/profile/photo', [StudentProfileController::class, 'updatePhoto'])->name('profile.photo');

        // What the academy has told this student, and the bell that points at
        // it. Opening the page marks what it shows as read.
        Route::get('/notifications', [StudentNotificationController::class, 'index'])->name('notifications.index');
        Route::post('/notifications/read', [StudentNotificationController::class, 'readAll'])->name('notifications.readAll');
        Route::get('/notifications/feed', [StudentNotificationController::class, 'feed'])->name('notifications.feed');

        Route::get('/enrollments', [EnrollmentController::class, 'index'])->name('enrollments');
        Route::post('/enrollments/{course_id}/cancel', [EnrollmentController::class, 'cancel'])
            ->name('enrollments.cancel');

        // A place is asked for from inside the account. The student is signed
        // in, and StudentVerified gates this action until the address is proven,
        // so the request is tied to a student id and never to a name and an
        // email typed by a stranger. Asking
        // sends mail to the academy, so it is counted per student.
        Route::post('/enrollments/{course_id}/request', [EnrollmentController::class, 'request'])
            ->middleware(['StudentVerified', 'throttle:student-enrollment-request'])
            ->name('enrollments.request');

        // The queue in front of a full course: joining it, leaving it, and
        // taking a place that was offered. Each is a POST, so a link on another
        // site cannot put a student in a queue or take a place for them. Joining
        // and taking a place both end in mail, so both are counted per student.
        Route::post('/waiting-list/{course_id}', [WaitingListController::class, 'store'])
            ->middleware(['StudentVerified', 'throttle:student-enrollment-request'])
            ->name('waiting-list.join');
        Route::post('/waiting-list/{course_id}/leave', [WaitingListController::class, 'destroy'])
            ->name('waiting-list.leave');
        Route::post('/waiting-list/{course_id}/claim', [WaitingListController::class, 'claim'])
            ->middleware(['StudentVerified', 'throttle:student-enrollment-request'])
            ->name('waiting-list.claim');

        // One page per course the student was approved for: the review they wrote,
        // or the form to write it.
        Route::get('/enrollments/{course_id}/review', [StudentReviewController::class, 'edit'])
            ->name('reviews.edit');
        Route::post('/enrollments/{course_id}/review', [StudentReviewController::class, 'store'])
            ->name('reviews.store');

        // The lessons of a course this student was approved for, and the
        // lessons themselves. Both are behind the enrolment check the
        // controller asks (App\Support\LessonAccess), and neither exists for
        // anybody else.
        Route::get('/courses/{course}', [StudentLessonController::class, 'course'])
            ->where('course', '[1-9][0-9]{0,17}')->name('courses.show');

        // A question on the course page. Every approved student on the course
        // reads it and the trainer's answer; there is no private thread.
        Route::post('/courses/{course}/questions', [\App\Http\Controllers\Student\CourseQuestionController::class, 'store'])
            ->where('course', '[1-9][0-9]{0,17}')->name('courses.questions.store');
        Route::get('/lessons/{lesson}', [StudentLessonController::class, 'show'])
            ->where('lesson', '[1-9][0-9]{0,17}')->name('lessons.show');

        // The bytes. A video is a file like any other, so it is served by one
        // route that checks the enrolment and then streams it with the headers
        // a browser needs to play and to scrub.
        Route::get('/lessons/{lesson}/content', [LessonFileController::class, 'student'])
            ->where('lesson', '[1-9][0-9]{0,17}')->name('lessons.content');

        // What the student has done with the lesson: finished it, taken that
        // back, and how far into the video they got. All three ask the same
        // question the page asks, so a student who may not open a lesson may not
        // mark it either. Finishing is a POST of its own rather than a page
        // view, because it is the fact a certificate will be issued on.
        Route::post('/lessons/{lesson}/complete', [StudentLessonController::class, 'complete'])
            ->where('lesson', '[1-9][0-9]{0,17}')->name('lessons.complete');
        Route::post('/lessons/{lesson}/incomplete', [StudentLessonController::class, 'incomplete'])
            ->where('lesson', '[1-9][0-9]{0,17}')->name('lessons.incomplete');
        // The player reports its position as it plays, a few times a minute at
        // most, so the count is generous but the route is not unlimited.
        Route::post('/lessons/{lesson}/position', [StudentLessonController::class, 'position'])
            ->where('lesson', '[1-9][0-9]{0,17}')
            ->middleware('throttle:120,1')->name('lessons.position');

        // The certificate a finished course earns: the list, the paper itself,
        // and the same paper as a PDF. All three ask one question first, which
        // is whether the certificate names this student; there is no route that
        // issues one, because finishing the lessons is what issues one.
        Route::get('/certificates', [StudentCertificateController::class, 'index'])
            ->name('certificates.index');
        Route::get('/certificates/{certificate}', [StudentCertificateController::class, 'show'])
            ->where('certificate', '[1-9][0-9]{0,17}')->name('certificates.show');
        Route::get('/certificates/{certificate}/download', [StudentCertificateController::class, 'download'])
            ->where('certificate', '[1-9][0-9]{0,17}')
            ->middleware('throttle:20,1')->name('certificates.download');
    });
});


// The dashboard. The same shape: /dashboard on every address, "admin." on
// every route name, and the names inside the group carry only the rest.
Route::prefix('dashboard')->name('admin.')->group(function () {
    // The same rule as the student forms: an admin who is already signed in
    // goes to the dashboard rather than to a form whose session has moved on.
    Route::middleware('signedIn:admin,admin.home')->group(function () {
        Route::get('/login', [AuthController::class, 'login'])->name('login');
        Route::post('/do-login', [AuthController::class, 'doLogin'])->name('doLogin');
    });


    Route::middleware('AdminAuth:admin')->group(function () {
        Route::get('/', [HomeController::class, 'index'])->name('home');
        Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

        Route::get('/notifications', [AdminNotificationController::class, 'index'])->name('notifications.index');
        Route::post('/notifications/read', [AdminNotificationController::class, 'readAll'])->name('notifications.readAll');
        Route::get('/notifications/feed', [AdminNotificationController::class, 'feed'])->name('notifications.feed');

        Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
        Route::post('/profile', [ProfileController::class, 'update'])->name('profile.update');
        Route::post('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');
        // The academy's own details, and the payment rules it used to keep in a
        // configuration file. One row, edited here, read by the whole site.
        Route::prefix('settings/academy')->name('settings.academy.')->group(function () {
            Route::get('/', [AcademySettingsController::class, 'edit'])->name('edit');
            Route::post('/', [AcademySettingsController::class, 'update'])->name('update');
        });

        // Writing to a reader: one student, a course's students, or a trainer.
        Route::get('/mail', [\App\Http\Controllers\Admin\MailController::class, 'index'])->name('mail.index');
        Route::post('/mail', [\App\Http\Controllers\Admin\MailController::class, 'send'])->name('mail.send');

        // What the academy takes from a course, and the range a price may fall
        // in, per category.
        Route::post('/settings/commission/{id}', [CommissionController::class, 'update'])
            ->whereNumber('id')->name('settings.commission.update');

        Route::prefix('settings/rejection-reasons')->name('reasons.')->group(function () {
            Route::get('/', [ReasonController::class, 'index'])->name('index');
            Route::post('/', [ReasonController::class, 'store'])->name('store');
            Route::get('/{id}/edit', [ReasonController::class, 'edit'])->whereNumber('id')->name('edit');
            Route::post('/{id}/update', [ReasonController::class, 'update'])->whereNumber('id')->name('update');
            Route::post('/{id}/delete', [ReasonController::class, 'delete'])->whereNumber('id')->name('delete');
            Route::post('/{id}/move', [ReasonController::class, 'move'])->whereNumber('id')->name('move');
        });

        Route::get('/cats', [CatController::class, 'index'])->name('cats.index');
        Route::get('/cats/create', [CatController::class, 'create'])->name('cats.create');
        Route::get('/cats/edit/{id}', [CatController::class, 'edit'])->name('cats.edit');
        Route::post('/cats/store', [CatController::class, 'store'])->name('cats.store');
        Route::post('/cats/delete/{id}', [CatController::class, 'delete'])->name('cats.delete');
        Route::post('/cats/update', [CatController::class, 'update'])->name('cats.update');


        Route::get('/trainers', [TrainerController::class, 'index'])->name('trainers.index');
        Route::get('/trainers/create', [TrainerController::class, 'create'])->name('trainers.create');
        Route::get('/trainers/edit/{id}', [TrainerController::class, 'edit'])->name('trainers.edit');
        Route::post('/trainers/store', [TrainerController::class, 'store'])->name('trainers.store');
        Route::post('/trainers/delete/{id}', [TrainerController::class, 'delete'])->name('trainers.delete');
        Route::post('/trainers/update', [TrainerController::class, 'update'])->name('trainers.update');

        // The searchable selects ask these as somebody types. One endpoint per
        // kind of thing, each behind the ability of the page that shows it.
        Route::get('/search/courses', [\App\Http\Controllers\Admin\SearchController::class, 'courses'])->name('search.courses');
        Route::get('/search/categories', [\App\Http\Controllers\Admin\SearchController::class, 'categories'])->name('search.categories');
        Route::get('/search/trainers', [\App\Http\Controllers\Admin\SearchController::class, 'trainers'])->name('search.trainers');
        Route::get('/search/specialities', [\App\Http\Controllers\Admin\SearchController::class, 'specialities'])->name('search.specialities');
        Route::get('/search/admins', [\App\Http\Controllers\Admin\SearchController::class, 'admins'])->name('search.admins');
        Route::get('/search/reasons', [\App\Http\Controllers\Admin\SearchController::class, 'reasons'])->name('search.reasons');


        // The courses a trainer wrote that the academy has not read yet, and
        // the approval that also sets what the course costs.
        Route::get('/courses/pending', [\App\Http\Controllers\Admin\CourseApprovalController::class, 'index'])->name('courses.pending');
        Route::post('/courses/{id}/approve', [\App\Http\Controllers\Admin\CourseApprovalController::class, 'approve'])
            ->whereNumber('id')->name('courses.approvePending');
        Route::get('/courses', [CourseController::class, 'index'])->name('courses.index');
        Route::get('/courses/create', [CourseController::class, 'create'])->name('courses.create');
        Route::get('/courses/edit/{id}', [CourseController::class, 'edit'])->name('courses.edit');
        Route::post('/courses/store', [CourseController::class, 'store'])->name('courses.store');
        Route::post('/courses/delete/{id}', [CourseController::class, 'delete'])->name('courses.delete');
        Route::post('/courses/update', [CourseController::class, 'update'])->name('courses.update');

        // Archiving takes a course off the public site and keeps its history. It is
        // the reversible answer for a course that cannot be deleted because it has
        // enrolments, so it is a POST like every other change of state.
        Route::post('/courses/{id}/archive', [CourseController::class, 'archive'])->name('courses.archive');
        Route::post('/courses/{id}/unarchive', [CourseController::class, 'unarchive'])->name('courses.unarchive');

        // The lessons of a course. The dashboard writes them for any course,
        // the trainer workspace for its own; both go through the same
        // controller, and LessonPolicy answers for both roles.
        Route::get('/courses/{course}/lessons', [LessonController::class, 'index'])
            ->where('course', '[1-9][0-9]{0,17}')->name('lessons.index');
        Route::get('/courses/{course}/lessons/create', [LessonController::class, 'create'])
            ->where('course', '[1-9][0-9]{0,17}')->name('lessons.create');
        Route::post('/courses/{course}/lessons', [LessonController::class, 'store'])
            ->where('course', '[1-9][0-9]{0,17}')->name('lessons.store');
        Route::get('/courses/{course}/lessons/{lesson}/edit', [LessonController::class, 'edit'])
            ->where(['course' => '[1-9][0-9]{0,17}', 'lesson' => '[1-9][0-9]{0,17}'])->name('lessons.edit');
        Route::post('/courses/{course}/lessons/{lesson}', [LessonController::class, 'update'])
            ->where(['course' => '[1-9][0-9]{0,17}', 'lesson' => '[1-9][0-9]{0,17}'])->name('lessons.update');
        Route::post('/courses/{course}/lessons/{lesson}/delete', [LessonController::class, 'delete'])
            ->where(['course' => '[1-9][0-9]{0,17}', 'lesson' => '[1-9][0-9]{0,17}'])->name('lessons.delete');
        Route::post('/courses/{course}/lessons/{lesson}/move', [LessonController::class, 'move'])
            ->where(['course' => '[1-9][0-9]{0,17}', 'lesson' => '[1-9][0-9]{0,17}'])->name('lessons.move');
        Route::post('/courses/{course}/lessons/{lesson}/publish', [LessonController::class, 'publish'])
            ->where(['course' => '[1-9][0-9]{0,17}', 'lesson' => '[1-9][0-9]{0,17}'])->name('lessons.publish');
        Route::post('/courses/{course}/lessons/{lesson}/unpublish', [LessonController::class, 'unpublish'])
            ->where(['course' => '[1-9][0-9]{0,17}', 'lesson' => '[1-9][0-9]{0,17}'])->name('lessons.unpublish');

        // The admin's own look at a lesson's file, behind the same policy the
        // edit page uses.
        Route::get('/lessons/{lesson}/content', [LessonFileController::class, 'staff'])
            ->where('lesson', '[1-9][0-9]{0,17}')->name('lessons.content');

        Route::get('/requests', [EnrollmentRequestController::class, 'index'])->name('requests.index');

        // What the academy earned, and the codes it gives off a fee. Both read
        // or write the same money the pay page does, through the same classes.
        Route::get('/revenue', [RevenueController::class, 'index'])->name('revenue.index');

        // One page that answers "how are we doing" without opening five
        // screens: the money, the people, the places and who has gone quiet,
        // each counted from the record it came from. Read-only.
        Route::get('/kpis', [KpiController::class, 'index'])->name('kpis.index');

        Route::prefix('coupons')->name('coupons.')->group(function () {
            Route::get('/', [CouponController::class, 'index'])->name('index');
            Route::get('/create', [CouponController::class, 'create'])->name('create');
            Route::post('/', [CouponController::class, 'store'])->name('store');
            // A trainer's code waits for the academy's answer: yes lets it out,
            // no carries the reason the trainer reads.
            Route::post('/{id}/approve', [CouponController::class, 'approve'])->whereNumber('id')->name('approve');
            Route::post('/{id}/refuse', [CouponController::class, 'refuse'])->whereNumber('id')->name('refuse');
            Route::post('/{id}/toggle', [CouponController::class, 'toggle'])->whereNumber('id')->name('toggle');
            Route::post('/{id}/delete', [CouponController::class, 'delete'])->whereNumber('id')->name('delete');
        });
        // The questions on the courses, as the academy sees them: every course,
        // hidden ones included, with the two answers an admin has.
        Route::get('/questions', [\App\Http\Controllers\Admin\CourseQuestionController::class, 'index'])->name('questions.index');
        Route::post('/questions/{question}/answer', [\App\Http\Controllers\Admin\CourseQuestionController::class, 'answer'])
            ->whereNumber('question')->name('questions.answer');
        Route::post('/questions/{question}/hide', [\App\Http\Controllers\Admin\CourseQuestionController::class, 'hide'])
            ->whereNumber('question')->name('questions.hide');
        Route::post('/questions/{question}/show', [\App\Http\Controllers\Admin\CourseQuestionController::class, 'unhide'])
            ->whereNumber('question')->name('questions.show');

        // The contact form's inbox: what visitors wrote, and the academy's
        // answer to each, which goes by email to the address they typed.
        Route::get('/inbox', [\App\Http\Controllers\Admin\ContactInboxController::class, 'index'])->name('inbox.index');
        Route::get('/inbox/{id}', [\App\Http\Controllers\Admin\ContactInboxController::class, 'show'])
            ->whereNumber('id')->name('inbox.show');
        Route::post('/inbox/{id}/reply', [\App\Http\Controllers\Admin\ContactInboxController::class, 'reply'])
            ->whereNumber('id')->name('inbox.reply');

        // The people who asked to hear from the academy. The box on the public
        // site writes the rows; this is the only screen that reads them, and
        // nothing in the application sends to the list.
        Route::get('/subscribers', [\App\Http\Controllers\Admin\SubscriberController::class, 'index'])->name('subscribers.index');
        Route::get('/subscribers/export', [\App\Http\Controllers\Admin\SubscriberController::class, 'export'])->name('subscribers.export');
        Route::post('/subscribers/{id}/remove', [\App\Http\Controllers\Admin\SubscriberController::class, 'destroy'])
            ->whereNumber('id')->name('subscribers.destroy');

        // The certificates the academy has issued: read-only, and the roll can
        // be taken away as a file. Nothing here issues or withdraws one; the
        // student's own progress does that.
        Route::get('/certificates', [\App\Http\Controllers\Admin\CertificateController::class, 'index'])->name('certificates.index');
        Route::get('/certificates/export', [\App\Http\Controllers\Admin\CertificateController::class, 'export'])->name('certificates.export');

        // The lists, as files. Each one reads the same filters the page it sits
        // on reads, so the file holds what the screen was showing.
        Route::get('/exports/students', [\App\Http\Controllers\Admin\ExportController::class, 'students'])->name('exports.students');
        Route::get('/exports/requests', [\App\Http\Controllers\Admin\ExportController::class, 'requests'])->name('exports.requests');
        Route::get('/exports/payments', [\App\Http\Controllers\Admin\ExportController::class, 'payments'])->name('exports.payments');
        Route::get('/exports/revenue', [\App\Http\Controllers\Admin\ExportController::class, 'revenue'])->name('exports.revenue');

        // The queues in front of the full courses: who is waiting, in what
        // order, and the two things an admin does there by hand.
        Route::get('/waiting-list', [AdminWaitingListController::class, 'index'])->name('waiting-list.index');
        Route::post('/waiting-list/{course_id}/offer', [AdminWaitingListController::class, 'offer'])
            ->whereNumber('course_id')->name('waiting-list.offer');
        Route::post('/waiting-list/{entry_id}/remove', [AdminWaitingListController::class, 'remove'])
            ->whereNumber('entry_id')->name('waiting-list.remove');

        Route::get('/reviews', [AdminReviewController::class, 'index'])->name('reviews.index');
        Route::post('/reviews/{id}/approve', [AdminReviewController::class, 'approve'])->name('reviews.approve');
        Route::post('/reviews/{id}/reject', [AdminReviewController::class, 'reject'])->name('reviews.reject');

        // The dashboard's own record of what has been done in it: who did what,
        // when, and what moved. Read-only by design - there is no route here
        // that writes, changes or removes an entry.
        Route::get('/activity', [ActivityController::class, 'index'])->name('activity.index');

        Route::get('/students', [StudentController::class, 'index'])->name('students.index');
        Route::get('/students/create', [StudentController::class, 'create'])->name('students.create');
        Route::get('/students/edit/{id}', [StudentController::class, 'edit'])->name('students.edit');
        Route::post('/students/store', [StudentController::class, 'store'])->name('students.store');
        Route::post('/students/delete/{id}', [StudentController::class, 'delete'])->name('students.delete');
        Route::post('/students/update', [StudentController::class, 'update'])->name('students.update');
        Route::get('/students/showCourses/{id}', [StudentController::class, 'showCourses'])->name('students.showCourses');
        // The nudge to one student about one course, by hand.
        Route::post('/students/{id}/winback/{course_id}', [StudentController::class, 'winback'])
            ->whereNumber('id')->whereNumber('course_id')->name('students.winback');

        Route::post('/students/{id}/archive', [StudentController::class, 'archive'])->name('students.archive');
        Route::post('/students/{id}/unarchive', [StudentController::class, 'unarchive'])->name('students.unarchive');

        Route::post('/students/{id}/courses/{c_id}/approve', [StudentController::class, 'approveCourses'])->name('students.approveCourses');
        Route::post('/students/{id}/courses/{c_id}/reject', [StudentController::class, 'rejectCourses'])->name('students.rejectCourses');

        // Take one student off one course. The enrolment row goes and the removal
        // is recorded, which is what makes it traceable afterwards.
        // Money taken at the desk: cash, or a transfer that has arrived.
        Route::post('/students/{id}/courses/{c_id}/payment', [StudentController::class, 'recordPayment'])
            ->whereNumber(['id', 'c_id'])->name('students.recordPayment');
        Route::post('/students/{id}/courses/{c_id}/remove', [StudentController::class, 'removeCourse'])->name('students.removeCourse');
        // The academy gave the money back. Recording it is what lets a paid
        // student be rejected or removed.
        // A fresh pay link, and one more expiry allowed, both by hand on the
        // student's course row.
        Route::post('/students/{id}/courses/{c_id}/link', [StudentController::class, 'issueLink'])
            ->whereNumber(['id', 'c_id'])->name('students.issueLink');
        Route::post('/students/{id}/courses/{c_id}/expiry-grant', [StudentController::class, 'grantExpiry'])
            ->whereNumber(['id', 'c_id'])->name('students.grantExpiry');

        // The link that gives a hand-written account its first password.
        Route::post('/students/{id}/password-link', [StudentController::class, 'sendPasswordLink'])
            ->whereNumber('id')->name('students.passwordLink');
        Route::post('/students/{id}/courses/{c_id}/refund', [StudentController::class, 'refundCourse'])
            ->whereNumber(['id', 'c_id'])->name('students.refundCourse');
        // The document a refund produces, downloaded when it is asked for.
        Route::get('/refunds/{id}/document', [StudentController::class, 'refundDocument'])
            ->whereNumber('id')->name('refunds.document');

        // The invoice for money that has come in: issued from the payment, read
        // here, downloaded as the paper the student was given.
        Route::post('/students/{id}/courses/{c_id}/invoice', [InvoiceController::class, 'issue'])
            ->whereNumber(['id', 'c_id'])->name('students.issueInvoice');
        Route::get('/invoices', [InvoiceController::class, 'index'])->name('invoices.index');
        Route::get('/invoices/{id}', [InvoiceController::class, 'show'])->whereNumber('id')->name('invoices.show');
        Route::get('/invoices/{id}/pdf', [InvoiceController::class, 'pdf'])->whereNumber('id')->name('invoices.pdf');

        Route::get('/students/{id}/addCourse', [StudentController::class, 'addCourse'])->name('students.addCourse');
        Route::post('/students/{id}/addCourse', [StudentController::class, 'storeCourse'])->name('students.storeCourse');


    });
});


require __DIR__.'/trainer.php';
