<?php

namespace App\Exceptions;

use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Session\TokenMismatchException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Throwable;

class Handler extends ExceptionHandler
{
    /**
     * A list of the exception types that are not reported.
     *
     * @var array<int, class-string<Throwable>>
     */
    protected $dontReport = [
        //
    ];

    /**
     * A list of the inputs that are never flashed for validation exceptions.
     *
     * @var array<int, string>
     */
    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
        'token',
    ];

    /**
     * Register the exception handling callbacks for the application.
     *
     * @return void
     */
    public function register()
    {
        $this->reportable(function (Throwable $e) {
            //
        });
    }

    /**
     * The three framework answers a visitor can run into on this site: an
     * expired session, too many requests, and a session that is simply gone.
     * All of them say what happened in words, and all of them offer a way on,
     * instead of the bare page the framework would show.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Throwable  $e
     * @return \Symfony\Component\HttpFoundation\Response
     */
    public function render($request, Throwable $e)
    {
        // An address that matches no route never reaches the web group, so
        // SetLocale does not run and the error page would come back in the
        // default language. The chosen language is in the session, so it is
        // applied here before anything is rendered.
        $locale = $request->hasSession()
            ? $request->session()->get(\App\Http\Middleware\SetLocale::SESSION_KEY)
            : null;

        if (! \App\Http\Middleware\SetLocale::isSupported($locale)) {
            $locale = $request->cookie(\App\Http\Middleware\SetLocale::COOKIE_NAME);
        }

        if (\App\Http\Middleware\SetLocale::isSupported($locale)) {
            app()->setLocale($locale);
            \Illuminate\Support\Carbon::setLocale($locale);
        }

        if ($e instanceof TokenMismatchException) {
            return $this->sessionExpired($request);
        }

        if ($e instanceof ThrottleRequestsException) {
            return $this->tooManyRequests($request, $e);
        }

        // The public 404 is a page of the site (resources/views/errors/404).
        // Inside the dashboard that page would take the sidebar away from
        // whoever is working, so that area keeps a page of its own.
        if ($e instanceof NotFoundHttpException && ! $request->expectsJson()
            && $request->is('dashboard', 'dashboard/*')) {
            return response()->view('errors.404-dashboard', [], 404);
        }

        return parent::render($request, $e);
    }

    /**
     * A form posted after its session expired: the page it came from can be
     * sent again, so say that rather than showing "CSRF token mismatch".
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse|\Illuminate\Http\RedirectResponse
     */
    private function sessionExpired($request)
    {
        $message = 'Your session expired, so the form was not sent. Reload the page and send it again.';

        if ($request->expectsJson()) {
            return response()->json(['ok' => false, 'message' => $message], 419);
        }

        return $this->backToSignIn($request, $message);
    }

    /**
     * @param  \Illuminate\Http\Request  $request
     * @param  \Illuminate\Http\Exceptions\ThrottleRequestsException  $e
     * @return \Illuminate\Http\JsonResponse|\Illuminate\Http\RedirectResponse
     */
    private function tooManyRequests($request, ThrottleRequestsException $e)
    {
        $seconds = (int) ($e->getHeaders()['Retry-After'] ?? 60);
        $seconds = max(1, $seconds);

        // A signed-in student asking for a place is not a stranger on the site,
        // and the sentence about their connection is not one that makes sense to
        // them. Their refusal goes back to the course page under the field that
        // page already prints errors in.
        if ($request->user('student') !== null && $request->is('student/enrollments/*')) {
            $message = __(
                $seconds === 1 ? 'messages.enrollments.throttled_one' : 'messages.enrollments.throttled',
                ['seconds' => $seconds]
            );

            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'message' => $message], 429, ['Retry-After' => $seconds]);
            }

            return redirect()->back(302, [], route('front.homepage'))
                ->withErrors(['enrollment' => $message], 'student');
        }

        $message = 'Too many requests from your connection. Please wait '
            .$seconds.' second'.($seconds === 1 ? '' : 's').' and try again.';

        if ($request->expectsJson()) {
            return response()->json(['ok' => false, 'message' => $message], 429, ['Retry-After' => $seconds]);
        }

        return redirect()->back(302, [], route('front.homepage'))
            ->withErrors(['form' => $message], $this->areaOf($request));
    }

    /**
     * The area a request belongs to, so an answer flashed by the framework
     * lands in that area's bag and is read by that area's page, not by whichever
     * form happens to render next.
     */
    private function areaOf($request): string
    {
        if ($request->is('student', 'student/*')) {
            return 'student';
        }

        if ($request->is('trainer', 'trainer/*')) {
            return 'trainer';
        }

        if ($request->is('dashboard', 'dashboard/*')) {
            return 'admin';
        }

        return 'front';
    }

    /**
     * A session that has gone, on a page that needed one.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Illuminate\Auth\AuthenticationException  $exception
     * @return \Illuminate\Http\JsonResponse|\Illuminate\Http\RedirectResponse
     */
    protected function unauthenticated($request, AuthenticationException $exception)
    {
        if ($request->expectsJson()) {
            return response()->json(['ok' => false, 'message' => 'Please log in to continue.'], 401);
        }

        return $this->backToSignIn($request, 'Please log in to continue.');
    }

    /**
     * Where a visitor lands after a session problem: the sign-in page for the
     * part of the site they were in, or the page they came from when the form
     * was on a public page.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  string  $message
     * @return \Illuminate\Http\RedirectResponse
     */
    private function backToSignIn($request, string $message)
    {
        if ($request->is('dashboard', 'dashboard/*')) {
            return redirect()->route('admin.login')->withErrors(['email' => $message], 'admin');
        }

        if ($request->is('student', 'student/*')) {
            return redirect()->route('student.login')->withErrors(['email' => $message], 'student');
        }

        if ($request->is('trainer', 'trainer/*')) {
            return redirect()->route('trainer.login')->withErrors(['email' => $message], 'trainer');
        }

        return redirect()->back(302, [], route('front.homepage'))
            ->withErrors(['form' => $message], $this->areaOf($request));
    }
}
