<?php

namespace App\Providers;

use App\Models\Admin;
use App\Models\AuditEntry;
use App\Models\Category;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\Review;
use App\Models\Student;
use App\Models\Trainer;
use App\Policies\AdminPolicy;
use App\Policies\AuditEntryPolicy;
use App\Policies\CategoryPolicy;
use App\Policies\CoursePolicy;
use App\Policies\LessonPolicy;
use App\Policies\ReviewPolicy;
use App\Policies\StudentPolicy;
use App\Policies\TrainerPolicy;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Gate;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * The policy mappings for the application.
     *
     * Each guarded area asks for the ability it needs on the model it works
     * with: the dashboard and the trainer workspace share CoursePolicy, and
     * each answers for the guard its request arrived on.
     *
     * @var array<class-string, class-string>
     */
    protected $policies = [
        Admin::class => AdminPolicy::class,
        AuditEntry::class => AuditEntryPolicy::class,
        Category::class => CategoryPolicy::class,
        Course::class => CoursePolicy::class,
        Lesson::class => LessonPolicy::class,
        Review::class => ReviewPolicy::class,
        Student::class => StudentPolicy::class,
        Trainer::class => TrainerPolicy::class,
    ];

    /**
     * Register any authentication / authorization services.
     *
     * @return void
     */
    public function boot()
    {
        $this->registerPolicies();

        // The dashboard's front door, asked once per request by the admin
        // middleware before the route runs. What the admin may do inside is the
        // policies' business.
        Gate::define('access-admin', function ($user = null) {
            return $user instanceof Admin;
        });
    }
}
