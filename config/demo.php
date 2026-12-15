<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Demo mode
    |--------------------------------------------------------------------------
    |
    | A demo installation is open to strangers: it shows the sample content and
    | lets a visitor try each side with one click. Off unless DEMO_MODE is set,
    | so a normal installation behaves exactly as it did before this flag
    | existed. The demo login route, the demo link on the login pages and the
    | trainer fixture all read this value.
    |
    */

    'enabled' => filter_var(env('DEMO_MODE', false), FILTER_VALIDATE_BOOLEAN),

    /*
    |--------------------------------------------------------------------------
    | The demo accounts
    |--------------------------------------------------------------------------
    |
    | One account per role the site has. The seeders create these, and the demo
    | login page signs in with them by name: the role comes from the route and
    | the account from here, so no request input ever chooses an email.
    |
    | guard  the auth guard the role signs in on (see config/auth.php)
    | model  the model that guard reads
    | home   where that role lands after the one-click sign-in
    |
    */

    'accounts' => [

        'student' => [
            'email' => env('DEMO_STUDENT_EMAIL', 'student@learningacademy.test'),
            'password' => env('DEMO_STUDENT_PASSWORD', 'DemoAcademy-2026!'),
            'guard' => 'student',
            'model' => \App\Models\Student::class,
            'home' => '/student/enrollments',
        ],

        'trainer' => [
            'email' => env('DEMO_TRAINER_EMAIL', 'trainer@learningacademy.test'),
            'password' => env('DEMO_TRAINER_PASSWORD', 'DemoAcademy-2026!'),
            'guard' => 'trainer',
            'model' => \App\Models\Trainer::class,
            'home' => '/trainer',
        ],

        'admin' => [
            'email' => env('DEMO_ADMIN_EMAIL', 'admin@learningacademy.test'),
            'password' => env('DEMO_ADMIN_PASSWORD', 'DemoAcademy-2026!'),
            'guard' => 'admin',
            'model' => \App\Models\Admin::class,
            'home' => '/dashboard',
        ],

    ],

];
