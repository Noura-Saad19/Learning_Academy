<?php

namespace App\Exceptions;

use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Http\Exceptions\PostTooLargeException;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Routing\Exceptions\InvalidSignatureException;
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
        // The same order the middleware uses, so an error page speaks the
        // language of the area it was reached from.
        $locale = \App\Http\Middleware\SetLocale::localeFor($request);

        app()->setLocale($locale);
        \Illuminate\Support\Carbon::setLocale($locale);

        if ($e instanceof TokenMismatchException) {
            // A student who signed in from another tab, then sent a form that was
            // drawn before that sign-in. The token is stale, but the session is
            // not gone: the request carries the session the sign-in opened. The
            // sentence about reloading the page would send them back to a form
            // that cannot work, so they are told the state they are in instead.
            if ($this->signedInStudentPostingASignInForm($request)) {
                return $this->alreadySignedInAsStudent($request, $request->user('student'));
            }

            return $this->sessionExpired($request);
        }

        if ($e instanceof ThrottleRequestsException) {
            return $this->tooManyRequests($request, $e);
        }

        // A form with a file larger than PHP's own post_max_size is refused by
        // the framework before any page or session exists, so the trainer would
        // get a bare "413 Payload Too Large" and no way back. The site says it
        // in words instead, with the size the server accepts.
        if ($e instanceof PostTooLargeException) {
            return $this->uploadRefusedByServer($request);
        }

        // The public 404 is a page of the site (resources/views/errors/404).
        // Inside the dashboard that page would take the sidebar away from
        // whoever is working, so that area keeps a page of its own.
        if ($e instanceof NotFoundHttpException && ! $request->expectsJson()
            && $request->is('dashboard', 'dashboard/*')) {
            return response()->view('errors.404-dashboard', [], 404);
        }

        // Every payment address is a signed link that stops matching when it
        // expires, and the framework answers that with a bare "Invalid
        // signature". A student who took a few minutes on the Paymob page and
        // then pressed the button again would see that page and read it as the
        // site doing nothing, so the payment area says what happened and what
        // to do about it instead.
        if ($e instanceof InvalidSignatureException && ! $request->expectsJson()
            && $request->routeIs('payments.*')) {
            return response()->view('errors.expired-link', [], 403);
        }

        return parent::render($request, $e);
    }

    /**
     * A request PHP refused for its size, answered in the site's own words.
     *
     * There is no session at this point - the body was dropped before the web
     * group ran - so this is a page rather than a flash message.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse|\Symfony\Component\HttpFoundation\Response
     */
    private function uploadRefusedByServer($request)
    {
        $ceiling = \App\Support\ServerUploadLimits::ceilingLabel();

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => false,
                'message' => __('errors.upload_too_large.body', [
                    'ceiling' => $ceiling ?: __('errors.upload_too_large.unknown'),
                ]),
            ], 413);
        }

        return response()->view('errors.413', ['ceiling' => $ceiling], 413);
    }

    /**
     * A form posted with a token that no longer matches its session.
     *
     * The request is refused, and that is right: the token is what proves the
     * form came from this site and not from somebody else's page. What used to
     * happen next was wrong - the visitor was sent to the sign-in page, which
     * they did not need, and everything they had typed was thrown away. They go
     * back to the form they were filling in, with what they wrote still in it
     * and the sentence saying why it was not sent.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse|\Illuminate\Http\RedirectResponse
     */
    private function sessionExpired($request)
    {
        $message = 'Your session expired while this form was open, so it was not sent. What you wrote is still here: check it and send it again.';

        if ($request->expectsJson()) {
            return response()->json(['ok' => false, 'message' => $message], 419);
        }

        return redirect()->to($this->formPage($request), 302)
            ->withInput($request->except($this->dontFlash))
            ->withErrors(['form' => $message]);
    }

    /**
     * The page the form was on, so the visitor lands back on their own entries.
     *
     * The browser's Referer is that page; it is followed only when it is this
     * site. Without one, the area's own start is the safe answer: a redirect to
     * the address that was just posted would be a GET to a form that only
     * answers POST.
     */
    private function formPage($request): string
    {
        $referer = (string) $request->headers->get('referer');

        if ($referer !== '') {
            $parts = parse_url($referer);
            $scheme = strtolower((string) ($parts['scheme'] ?? ''));
            $port = (int) ($parts['port'] ?? ($scheme === 'https' ? 443 : 80));

            if (is_array($parts)
                && $scheme === $request->getScheme()
                && strtolower((string) ($parts['host'] ?? '')) === strtolower($request->getHost())
                && $port === (int) $request->getPort()
                && trim((string) ($parts['path'] ?? ''), '/') !== '') {
                $query = (string) ($parts['query'] ?? '');

                return $request->getSchemeAndHttpHost()
                    .'/'.ltrim((string) $parts['path'], '/')
                    .($query === '' ? '' : '?'.$query);
            }
        }

        if ($request->is('dashboard', 'dashboard/*')) {
            return route('admin.home');
        }

        if ($request->is('student', 'student/*')) {
            return route('student.enrollments');
        }

        if ($request->is('trainer', 'trainer/*')) {
            return route('trainer.dashboard');
        }

        return route('front.homepage');
    }

    /**
     * Whether this is one of the two posts that open a student session, sent by
     * a student who already has one. A session is one identity: requests,
     * reviews and mail are all keyed to the signed-in student, so a second
     * account opened inside the same session is how somebody ends up asking for
     * a course from the wrong account. The answer is the state they are in, not
     * a second attempt.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return bool
     */
    private function signedInStudentPostingASignInForm($request): bool
    {
        return $request->isMethod('post')
            && $request->routeIs('student.doLogin', 'student.doRegister')
            && $request->hasSession()
            && $request->user('student') !== null;
    }

    /**
     * Who the visitor is already signed in as, and where the sign-out is. The
     * page it lands on carries both: the address at the top, and the sign-out
     * button the student header shows to a signed-in student. Nothing from the
     * form that was sent is used.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\Student  $student
     * @return \Illuminate\Http\JsonResponse|\Illuminate\Http\RedirectResponse
     */
    private function alreadySignedInAsStudent($request, $student)
    {
        $message = __('messages.student.already_signed_in', ['email' => $student->email]);

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => false,
                'message' => $message,
                'signed_in_as' => $student->email,
                'sign_out_url' => route('student.logout'),
            ], 422);
        }

        return redirect(route('student.enrollments'))->withErrors(['account' => $message]);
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

            return redirect()->back(302, [], route('front.homepage'))->withErrors(['enrollment' => $message]);
        }

        $message = 'Too many requests from your connection. Please wait '
            .$seconds.' second'.($seconds === 1 ? '' : 's').' and try again.';

        if ($request->expectsJson()) {
            return response()->json(['ok' => false, 'message' => $message], 429, ['Retry-After' => $seconds]);
        }

        return redirect()->back(302, [], route('front.homepage'))->withErrors(['form' => $message]);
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
            return redirect()->route('admin.login')->withErrors(['email' => $message]);
        }

        if ($request->is('student', 'student/*')) {
            return redirect()->route('student.login')->withErrors(['email' => $message]);
        }

        return redirect()->back(302, [], route('front.homepage'))->withErrors(['form' => $message]);
    }
}
