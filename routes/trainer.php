<?php

use App\Http\Controllers\Trainer\AuthController;
use App\Http\Controllers\LessonController;
use App\Http\Controllers\LessonFileController;
use App\Http\Controllers\Trainer\CertificateController;
use App\Http\Controllers\Trainer\CouponController;
use App\Http\Controllers\Trainer\DashboardController;
use App\Http\Controllers\Trainer\NotificationController;
use App\Http\Controllers\Trainer\PasswordController;
use App\Http\Controllers\Trainer\ProgressController;
use App\Http\Controllers\Trainer\ProfileController;
use App\Http\Middleware\TrainerAuth;
use Illuminate\Support\Facades\Route;

Route::prefix('trainer')->name('trainer.')->group(function () {
    // A trainer who is already signed in goes to the workspace, not to a
    // sign-in form whose session has moved on. Same rule as the student and
    // admin forms.
    Route::middleware('signedIn:trainer,trainer.dashboard')->group(function () {
        Route::get('/login', [AuthController::class, 'show'])->name('login');
        Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:25,1,trainer-login-ip:')->name('login.store');
    });
    Route::get('/forgot-password', [PasswordController::class, 'requestLink'])->name('password.request');
    Route::post('/forgot-password', [PasswordController::class, 'sendLink'])->middleware('throttle:6,1,trainer-reset-request:')->name('password.email');
    Route::get('/reset-password/{token}', [PasswordController::class, 'showReset'])
        ->where('token', '[a-f0-9]{64}')->middleware('throttle:15,1,trainer-reset-link:')->name('password.reset');
    Route::get('/reset-password', [PasswordController::class, 'form'])->name('password.form');
    Route::post('/reset-password', [PasswordController::class, 'reset'])->middleware('throttle:10,1,trainer-reset-submit:')->name('password.update');

    Route::middleware(TrainerAuth::class)->group(function () {
        // The lists the workspace's searchable selects ask for. Scoped to the
        // signed-in trainer, never to a value from the request.
        Route::get('/search/courses', [\App\Http\Controllers\Trainer\SearchController::class, 'courses'])->name('search.courses');
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
        // A trainer writes a course. It waits for the academy before it is on
        // the site, so this is the only place it can be seen until then.
        Route::get('/courses/create', [\App\Http\Controllers\Trainer\CourseController::class, 'create'])->name('courses.create');
        Route::post('/courses', [\App\Http\Controllers\Trainer\CourseController::class, 'store'])->name('courses.store');
        Route::get('/courses/{course}', [DashboardController::class, 'course'])->where('course', '[1-9][0-9]{0,17}')->name('courses.show');
        Route::post('/courses/{course}/requests/{student}/report', [DashboardController::class, 'report'])
            ->where(['course' => '[1-9][0-9]{0,17}', 'student' => '[1-9][0-9]{0,17}'])->name('requests.report');
        // The roster's own actions: take a student off the course, write to
        // everyone still on it, and download the list.
        Route::post('/courses/{course}/students/{student}/remove', [DashboardController::class, 'remove'])
            ->where(['course' => '[1-9][0-9]{0,17}', 'student' => '[1-9][0-9]{0,17}'])->name('courses.remove');
        Route::post('/courses/{course}/email', [DashboardController::class, 'announce'])
            ->where('course', '[1-9][0-9]{0,17}')->name('courses.email');
        Route::get('/courses/{course}/roster.csv', [DashboardController::class, 'exportRoster'])
            ->where('course', '[1-9][0-9]{0,17}')->name('courses.export');
        // The lessons of one of this trainer's courses. Every one of these
        // answers 404 for a course that is not theirs, and the tests name each
        // route rather than trusting the page to hide a link.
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
        Route::get('/lessons/{lesson}/content', [LessonFileController::class, 'staff'])
            ->where('lesson', '[1-9][0-9]{0,17}')->name('lessons.content');

        // What the class has done with those lessons: who opened each one, how
        // far they got, who finished, and who has gone quiet. There are no live
        // sessions, so this is the register. Both answer 404 for a course that
        // is not this trainer's, and for a lesson of a course that is not.
        Route::get('/courses/{course}/progress', [ProgressController::class, 'course'])
            ->where('course', '[1-9][0-9]{0,17}')->name('courses.progress');
        Route::get('/courses/{course}/lessons/{lesson}/progress', [ProgressController::class, 'lesson'])
            ->where(['course' => '[1-9][0-9]{0,17}', 'lesson' => '[1-9][0-9]{0,17}'])->name('lessons.progress');

        // What the course has handed out: the certificates its students earned by
        // finishing the lessons. Read only, because nothing issues a certificate
        // except a student finishing their last lesson.
        Route::get('/courses/{course}/certificates', [CertificateController::class, 'course'])
            ->where('course', '[1-9][0-9]{0,17}')->name('courses.certificates');

        // The trainer's own notices: a request that arrived, a student taken off
        // one of their courses. Opening the page marks what it shows as read.
        // The course's questions: answering one, and hiding one with the reason
        // kept. Another trainer's course answers 404, and so does another
        // course's question.
        Route::post('/courses/{course}/questions/{question}/answer', [\App\Http\Controllers\Trainer\CourseQuestionController::class, 'answer'])
            ->where(['course' => '[1-9][0-9]{0,17}', 'question' => '[1-9][0-9]{0,17}'])->name('questions.answer');
        Route::post('/courses/{course}/questions/{question}/hide', [\App\Http\Controllers\Trainer\CourseQuestionController::class, 'hide'])
            ->where(['course' => '[1-9][0-9]{0,17}', 'question' => '[1-9][0-9]{0,17}'])->name('questions.hide');
        Route::post('/courses/{course}/questions/{question}/show', [\App\Http\Controllers\Trainer\CourseQuestionController::class, 'unhide'])
            ->where(['course' => '[1-9][0-9]{0,17}', 'question' => '[1-9][0-9]{0,17}'])->name('questions.show');

        Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
        Route::post('/notifications/read', [NotificationController::class, 'readAll'])->name('notifications.readAll');
        Route::get('/notifications/feed', [NotificationController::class, 'feed'])->name('notifications.feed');

        // The trainer's own codes. A code is written and read here; it is not
        // edited, because an approved code may already have been used. The
        // academy's answer is what lets it work, and it arrives on the list.
        Route::get('/coupons', [CouponController::class, 'index'])->name('coupons.index');
        Route::get('/coupons/create', [CouponController::class, 'create'])->name('coupons.create');
        Route::post('/coupons', [CouponController::class, 'store'])->name('coupons.store');

        Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
        Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
        Route::post('/profile/password', [ProfileController::class, 'changePassword'])
            ->middleware('throttle:8,1,trainer-profile-password:')->name('profile.password');
        Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    });
});
