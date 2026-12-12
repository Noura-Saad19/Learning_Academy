<?php

use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\HomeController;
use App\Http\Controllers\Admin\ProfileController;
use App\Http\Controllers\front\ContactController;
use App\Http\Controllers\Admin\CourseController;
use App\Http\Controllers\Admin\EnrollmentRequestController;
use App\Http\Controllers\front\CoursesController;
use App\Http\Controllers\front\HomepageController;
use App\Http\Controllers\front\MessageController;
use App\Http\Controllers\Admin\CatController;
use App\Http\Controllers\LanguageController;
use App\Http\Controllers\Admin\TrainerController;
use App\Http\Controllers\Admin\StudentController;
use App\Http\Controllers\Admin\ReviewController as AdminReviewController;
use App\Http\Controllers\Student\AuthController as StudentAuthController;
use App\Http\Controllers\Student\PasswordResetController as StudentPasswordController;
use App\Http\Controllers\Student\ProfileController as StudentProfileController;
use App\Http\Controllers\Student\EnrollmentController;
use App\Http\Controllers\Student\ReviewController as StudentReviewController;
use App\Http\Controllers\Student\VerificationController;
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
Route::get('/category/{id}', [CoursesController::class, 'category'])->name('front.category');
Route::get('/category/{id}/course/{c_id}', [CoursesController::class, 'show'])->name('front.show');
Route::get('/contact', [ContactController::class, 'index'])->name('front.contact');
// Anyone can post to these three, so each is counted per connection; the
// limits themselves live in RouteServiceProvider, and the answer to a visitor
// who has used them up is in App\Exceptions\Handler.
Route::post('/message/newsletter', [MessageController::class, 'newsletter'])
    ->middleware('throttle:public-newsletter')
    ->name('front.message.newsletter');
Route::post('/message/contact', [MessageController::class, 'contact'])
    ->middleware('throttle:public-contact')
    ->name('front.message.contact');
Route::post('/message/enroll', [MessageController::class, 'enroll'])
    ->middleware('throttle:public-enroll')
    ->name('front.message.enroll');


Route::get('/student/login', [StudentAuthController::class, 'login'])->name('student.login');
Route::post('/student/do-login', [StudentAuthController::class, 'doLogin'])->name('student.doLogin');
Route::get('/student/register', [StudentAuthController::class, 'register'])->name('student.register');
Route::post('/student/register', [StudentAuthController::class, 'store'])->name('student.doRegister');

// Setting a new password from a link we email. The link is signed and expires
// like the verification link, and it carries the hash of the password on the
// row, so it stops working once it has been used.
Route::get('/student/password/forgot', [StudentPasswordController::class, 'requestForm'])
    ->name('student.password.request');
Route::post('/student/password/email', [StudentPasswordController::class, 'sendLink'])
    ->middleware('throttle:student-password-email')
    ->name('student.password.email');
Route::get('/student/password/reset/{id}/{hash}', [StudentPasswordController::class, 'resetForm'])
    ->middleware(['signed', 'throttle:6,1'])
    ->name('student.password.reset');
Route::post('/student/password/reset/{id}/{hash}', [StudentPasswordController::class, 'updatePassword'])
    ->middleware(['signed', 'throttle:6,1'])
    ->name('student.password.update');

Route::get('/student/email/verify', [VerificationController::class, 'notice'])
    ->name('student.verification.notice');
Route::get('/student/email/verify/{id}/{hash}', [VerificationController::class, 'verify'])
    ->middleware(['signed', 'throttle:6,1'])
    ->name('student.verification.verify');
Route::post('/student/email/verification-notification', [VerificationController::class, 'resend'])
    ->middleware('throttle:6,1')
    ->name('student.verification.send');

Route::middleware('StudentAuth:student')->group(function () {
    // A POST, so another page cannot sign a student out with an image tag, and
    // the form that sends it carries the CSRF token like every other form.
    Route::post('/student/logout', [StudentAuthController::class, 'logout'])->name('student.logout');
});

Route::middleware(['StudentAuth:student', 'StudentVerified'])->group(function () {
    // The student's own account: the name and the address the academy writes
    // to, and the password. Changing the address sends a new confirmation
    // link, so the access the old one earned is not carried over.
    Route::get('/student/profile', [StudentProfileController::class, 'edit'])->name('student.profile.edit');
    Route::post('/student/profile', [StudentProfileController::class, 'update'])->name('student.profile.update');
    Route::post('/student/profile/password', [StudentProfileController::class, 'updatePassword'])->name('student.profile.password');

    Route::get('/student/enrollments', [EnrollmentController::class, 'index'])->name('student.enrollments');
    Route::post('/student/enrollments/{course_id}/cancel', [EnrollmentController::class, 'cancel'])
        ->name('student.enrollments.cancel');

    // One page per course the student was approved for: the review they wrote,
    // or the form to write it.
    Route::get('/student/enrollments/{course_id}/review', [StudentReviewController::class, 'edit'])
        ->name('student.reviews.edit');
    Route::post('/student/enrollments/{course_id}/review', [StudentReviewController::class, 'store'])
        ->name('student.reviews.store');
});


Route::get('/dashboard/login', [AuthController::class, 'login'])->name('admin.login');
Route::post('/dashboard/do-login', [AuthController::class, 'doLogin'])->name('admin.doLogin');


Route::middleware('AdminAuth:admin')->group(function () {
    Route::get('/dashboard', [HomeController::class, 'index'])->name('admin.home');
    Route::post('/dashboard/logout', [AuthController::class, 'logout'])->name('admin.logout');

    Route::get('/dashboard/profile', [ProfileController::class, 'edit'])->name('admin.profile.edit');
    Route::post('/dashboard/profile', [ProfileController::class, 'update'])->name('admin.profile.update');
    Route::post('/dashboard/profile/password', [ProfileController::class, 'updatePassword'])->name('admin.profile.password');
    Route::get('/dashboard/cats', [CatController::class, 'index'])->name('admin.cats.index');
    Route::get('/dashboard/cats/create', [CatController::class, 'create'])->name('admin.cats.create');
    Route::get('/dashboard/cats/edit/{id}', [CatController::class, 'edit'])->name('admin.cats.edit');
    Route::post('/dashboard/cats/store', [CatController::class, 'store'])->name('admin.cats.store');
    Route::post('/dashboard/cats/delete/{id}', [CatController::class, 'delete'])->name('admin.cats.delete');
    Route::post('/dashboard/cats/update', [CatController::class, 'update'])->name('admin.cats.update');


    Route::get('/dashboard/trainers', [TrainerController::class, 'index'])->name('admin.trainers.index');
    Route::get('/dashboard/trainers/create', [TrainerController::class, 'create'])->name('admin.trainers.create');
    Route::get('/dashboard/trainers/edit/{id}', [TrainerController::class, 'edit'])->name('admin.trainers.edit');
    Route::post('/dashboard/trainers/store', [TrainerController::class, 'store'])->name('admin.trainers.store');
    Route::post('/dashboard/trainers/delete/{id}', [TrainerController::class, 'delete'])->name('admin.trainers.delete');
    Route::post('/dashboard/trainers/update', [TrainerController::class, 'update'])->name('admin.trainers.update');

    Route::get('/dashboard/courses', [CourseController::class, 'index'])->name('admin.courses.index');
    Route::get('/dashboard/courses/create', [CourseController::class, 'create'])->name('admin.courses.create');
    Route::get('/dashboard/courses/edit/{id}', [CourseController::class, 'edit'])->name('admin.courses.edit');
    Route::post('/dashboard/courses/store', [CourseController::class, 'store'])->name('admin.courses.store');
    Route::post('/dashboard/courses/delete/{id}', [CourseController::class, 'delete'])->name('admin.courses.delete');
    Route::post('/dashboard/courses/update', [CourseController::class, 'update'])->name('admin.courses.update');

    // Archiving takes a course off the public site and keeps its history. It is
    // the reversible answer for a course that cannot be deleted because it has
    // enrolments, so it is a POST like every other change of state.
    Route::post('/dashboard/courses/{id}/archive', [CourseController::class, 'archive'])->name('admin.courses.archive');
    Route::post('/dashboard/courses/{id}/unarchive', [CourseController::class, 'unarchive'])->name('admin.courses.unarchive');

    Route::get('/dashboard/requests', [EnrollmentRequestController::class, 'index'])->name('admin.requests.index');

    Route::get('/dashboard/reviews', [AdminReviewController::class, 'index'])->name('admin.reviews.index');
    Route::post('/dashboard/reviews/{id}/approve', [AdminReviewController::class, 'approve'])->name('admin.reviews.approve');
    Route::post('/dashboard/reviews/{id}/reject', [AdminReviewController::class, 'reject'])->name('admin.reviews.reject');

    Route::get('/dashboard/students', [StudentController::class, 'index'])->name('admin.students.index');
    Route::get('/dashboard/students/create', [StudentController::class, 'create'])->name('admin.students.create');
    Route::get('/dashboard/students/edit/{id}', [StudentController::class, 'edit'])->name('admin.students.edit');
    Route::post('/dashboard/students/store', [StudentController::class, 'store'])->name('admin.students.store');
    Route::post('/dashboard/students/delete/{id}', [StudentController::class, 'delete'])->name('admin.students.delete');
    Route::post('/dashboard/students/update', [StudentController::class, 'update'])->name('admin.students.update');
    Route::get('/dashboard/students/showCourses/{id}', [StudentController::class, 'showCourses'])->name('admin.students.showCourses');

    Route::post('/dashboard/students/{id}/archive', [StudentController::class, 'archive'])->name('admin.students.archive');
    Route::post('/dashboard/students/{id}/unarchive', [StudentController::class, 'unarchive'])->name('admin.students.unarchive');

    Route::post('/dashboard/students/{id}/courses/{c_id}/approve', [StudentController::class, 'approveCourses'])->name('admin.students.approveCourses');
    Route::post('/dashboard/students/{id}/courses/{c_id}/reject', [StudentController::class, 'rejectCourses'])->name('admin.students.rejectCourses');

    // Take one student off one course. The enrolment row goes and the removal
    // is recorded, which is what makes it traceable afterwards.
    Route::post('/dashboard/students/{id}/courses/{c_id}/remove', [StudentController::class, 'removeCourse'])->name('admin.students.removeCourse');

    Route::get('/dashboard/students/{id}/addCourse', [StudentController::class, 'addCourse'])->name('admin.students.addCourse');
    Route::post('/dashboard/students/{id}/addCourse', [StudentController::class, 'storeCourse'])->name('admin.students.storeCourse');


});


require __DIR__.'/trainer.php';
