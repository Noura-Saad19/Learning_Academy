<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\Support\Providers\RouteServiceProvider as ServiceProvider;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

class RouteServiceProvider extends ServiceProvider
{
    /**
     * The path to the "home" route for your application.
     *
     * This is used by Laravel authentication to redirect users after login.
     *
     * @var string
     */
    public const HOME = '/home';

    /**
     * The controller namespace for the application.
     *
     * When present, controller route declarations will automatically be prefixed with this namespace.
     *
     * @var string|null
     */
    // protected $namespace = 'App\\Http\\Controllers';

    /**
     * Define your route model bindings, pattern filters, etc.
     *
     * @return void
     */
    public function boot()
    {
        $this->configureRateLimiting();

        $this->routes(function () {
            Route::prefix('api')
                ->middleware('api')
                ->namespace($this->namespace)
                ->group(base_path('routes/api.php'));

            Route::middleware('web')
                ->namespace($this->namespace)
                ->group(base_path('routes/web.php'));
        });
    }

    /**
     * Configure the rate limiters for the application.
     *
     * @return void
     */
    protected function configureRateLimiting()
    {
        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(60)->by(optional($request->user())->id ?: $request->ip());
        });

        // The two forms anyone can post to. A person fills them in one at a
        // time; a script filling the academy's inbox is what these are for.
        // The answer is the friendly one in App\Exceptions\Handler, not a raw
        // 429 page.
        RateLimiter::for('public-contact', function (Request $request) {
            return Limit::perMinute(5)->by($request->ip());
        });

        RateLimiter::for('public-newsletter', function (Request $request) {
            return Limit::perMinute(5)->by($request->ip());
        });

        // Asking for a place sends mail to the academy, so it is counted per
        // student rather than per connection: one account cannot fill the
        // inbox by asking over and over.
        RateLimiter::for('student-enrollment-request', function (Request $request) {
            return Limit::perMinute(10)->by(optional($request->user('student'))->id ?: $request->ip());
        });

        // Asking for a reset link sends mail, so it is the tightest of the
        // three, and it is counted twice: per connection, and per address, so
        // one visitor cannot flood somebody else's inbox either.
        RateLimiter::for('student-password-email', function (Request $request) {
            return [
                Limit::perMinute(6)->by($request->ip()),
                Limit::perMinute(3)->by(Str::lower((string) $request->input('email'))),
            ];
        });
    }
}
