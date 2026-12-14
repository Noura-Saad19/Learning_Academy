<?php

namespace App\Providers;

use App\Models\Category;
use App\Models\Setting;
use App\Rules\PasswordPolicy;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        //
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        // A notice that has just been written is pushed to the reader's open
        // tabs, when the academy has configured push. Nothing happens on a site
        // without it, and nothing here can fail a notification that is already
        // stored: the listener reports and carries on.
        \Illuminate\Support\Facades\Event::listen(
            \Illuminate\Notifications\Events\NotificationSent::class,
            function ($event) {
                if ($event->channel !== 'database' || ! \App\Support\PushNotifications::enabled()) {
                    return;
                }

                try {
                    \App\Support\PushNotifications::notify(
                        $event->notifiable,
                        (int) $event->notifiable->unreadNotifications()->count()
                    );
                } catch (\Throwable $exception) {
                    report($exception);
                }
            }
        );

        // One new-password policy for the whole site: the student registration,
        // reset and profile forms, the admin profile form, and the trainer
        // reset and profile forms all ask for Password::defaults(), so the
        // rules are written here once and nowhere else. Twelve characters with
        // both cases, a number and a symbol; not one that has turned up in a
        // breach; and no more than 72 bytes, because bcrypt cuts a longer
        // password silently instead of refusing it.
        Password::defaults(function () {
            return PasswordPolicy::min(PasswordPolicy::MIN_LENGTH)
                ->mixedCase()
                ->numbers()
                ->symbols()
                ->uncompromised()
                ->maxBytes(72);
        });

        // The header and the footer read the site settings and the category
        // menu, and every page hands them over. The error pages are rendered by
        // the framework with no controller behind them, so they get the same
        // data here: a page that cannot find what was asked for should still
        // look like the site, with its logo and its menu.
        // Every message the application sends wears the same shell, and that
        // shell carries the academy's logo and contact details: the same rows
        // the site footer reads. A message must still draw when the settings
        // were never filled in, so an empty row stands in for a missing one.
        View::composer('emails.layout', function ($view) {
            if (! array_key_exists('set', $view->getData())) {
                $view->with('set', Setting::first() ?: new Setting());
            }
        });

        View::composer(['front.inc.header', 'front.inc.footer', 'errors.404'], function ($view) {
            $data = $view->getData();

            if (! array_key_exists('Category', $data)) {
                $view->with('Category', Category::select('id', 'name')->get());
            }

            if (($data['set'] ?? null) === null) {
                // An empty row rather than null: the header reads its columns
                // directly, and a page must not fail to draw because the site
                // settings were never filled in. A controller that found no row
                // hands over null, which is the case this covers as well.
                $view->with('set', Setting::first() ?: new Setting());
            }
        });
    }
}
