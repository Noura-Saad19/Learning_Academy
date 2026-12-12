<?php

use App\Http\Controllers\Trainer\AuthController;
use App\Http\Controllers\Trainer\DashboardController;
use App\Http\Controllers\Trainer\PasswordController;
use App\Http\Controllers\Trainer\ProfileController;
use App\Http\Middleware\TrainerAuth;
use Illuminate\Support\Facades\Route;

Route::prefix('trainer')->name('trainer.')->group(function () {
    Route::get('/login', [AuthController::class, 'show'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:25,1,trainer-login-ip:')->name('login.store');
    Route::get('/forgot-password', [PasswordController::class, 'requestLink'])->name('password.request');
    Route::post('/forgot-password', [PasswordController::class, 'sendLink'])->middleware('throttle:6,1,trainer-reset-request:')->name('password.email');
    Route::get('/reset-password/{token}', [PasswordController::class, 'showReset'])
        ->where('token', '[a-f0-9]{64}')->middleware('throttle:15,1,trainer-reset-link:')->name('password.reset');
    Route::get('/reset-password', [PasswordController::class, 'form'])->name('password.form');
    Route::post('/reset-password', [PasswordController::class, 'reset'])->middleware('throttle:10,1,trainer-reset-submit:')->name('password.update');

    Route::middleware(TrainerAuth::class)->group(function () {
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('/courses/{course}', [DashboardController::class, 'course'])->where('course', '[1-9][0-9]{0,17}')->name('courses.show');
        Route::get('/requests/{enrollment}', [DashboardController::class, 'show'])->where('enrollment', '[1-9][0-9]{0,17}')->name('requests.show');
        Route::post('/requests/decide', [DashboardController::class, 'decideMany'])->name('requests.decide-many');
        Route::post('/courses/{course}/requests/{student}', [DashboardController::class, 'decide'])
            ->where(['course' => '[1-9][0-9]{0,17}', 'student' => '[1-9][0-9]{0,17}'])->name('requests.decide');
        Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
        Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
        Route::post('/profile/password', [ProfileController::class, 'changePassword'])
            ->middleware('throttle:8,1,trainer-profile-password:')->name('profile.password');
        Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    });
});
