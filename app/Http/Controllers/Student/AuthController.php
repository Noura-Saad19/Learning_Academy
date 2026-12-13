<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Concerns\EndsTheSession;
use App\Http\Controllers\Concerns\ThrottlesLogins;
use App\Http\Controllers\Controller;
use App\Http\Middleware\StudentAuth;
use App\Http\Requests\Student\LoginRequest;
use App\Http\Requests\Student\RegisterRequest;
use App\Models\Category;
use App\Models\Course;
use App\Models\Setting;
use App\Models\Admin;
use App\Models\Student;
use App\Models\Trainer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    use EndsTheSession, ThrottlesLogins;

    /**
     * Namespace for this form's attempts, so a lock on the student login says
     * nothing about the admin login.
     */
    private const THROTTLE_PREFIX = 'student-login';

    public function login()
    {
        return view('student.auth.login')->with($this->siteData());
    }

    public function doLogin(LoginRequest $request)
    {
        $data = $request->validated();

        $email = $data['email'];
        $ip = $request->ip();

        // Five failed attempts from one IP for one address locks the pair for
        // fifteen minutes. Checked before the password, so guessing gains
        // nothing once the lock is on.
        if ($this->tooManyLoginAttempts(self::THROTTLE_PREFIX, $email, $ip)) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => $this->loginLockoutMessage(self::THROTTLE_PREFIX, $email, $ip)]);
        }

        // A trainer or an admin who typed their own address here is not a
        // student, and telling them to confirm an address that was never a
        // student's would be wrong. The door is named only once the password
        // has been proved against that row, so this form cannot be used to
        // find out which addresses have accounts: a wrong password gets the
        // same answer an unknown address gets.
        $door = $this->staffDoor($email);

        if ($door !== null && $this->staffPasswordMatches($door, $email, $data['password'])) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => __('messages.student.'.$door.'_account')])
                ->with('staff_door', $door);
        }

        $credentials = [
            'email' => $email,
            'password' => $data['password'],
        ];

        if (! auth()->guard('student')->attempt($credentials)) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => $this->recordFailedLogin(self::THROTTLE_PREFIX, $email, $ip)]);
        }

        // The password was right, so the attempts go. This also covers a
        // student whose address is still unproven: they know their password and
        // must not be counted as somebody guessing.
        $this->clearFailedLogins(self::THROTTLE_PREFIX, $email, $ip);

        $student = auth()->guard('student')->user();

        // A correct password opens the account even before email confirmation.
        // Send at most one verification message per student every five minutes.
        $verificationMessage = null;

        if (! $student->hasVerifiedEmail()) {
            $request->session()->put(StudentAuth::SESSION_VERIFY_EMAIL, $student->email);

            $cooldownKey = 'student-verification-login:'.$student->getKey();
            $sent = Cache::add($cooldownKey, true, 5);

            if ($sent) {
                $student->sendEmailVerificationNotification();
            }

            $verificationMessage = $sent
                ? __('messages.student.verification_login_sent')
                : __('messages.student.verification_login_recent');
        }

        // A new session id on sign-in, and the password hash this session is
        // opened with: a reset from another device changes the hash, and this
        // session is signed out on its next request instead of lingering.
        $request->session()->regenerate();
        $request->session()->put(StudentAuth::SESSION_PASSWORD, $student->getAuthPassword());

        if ($verificationMessage !== null) {
            return redirect()->route('student.enrollments')->with('status', $verificationMessage);
        }

        return redirect()->intended(route('student.enrollments'));
    }

    public function register(Request $request)
    {
        // The course page sends a visitor here with the course they wanted, so
        // the form can say what the account is for and keep it until the
        // address is proven.
        $data = $this->siteData();
        $data['course'] = $this->intendedCourse($request->query('course'));

        return view('student.auth.register')->with($data);
    }

    public function store(RegisterRequest $request)
    {
        $data = $request->validated();

        // A trainer or an admin already signs in with this address through
        // another door. A student row for it would be a second way in for the
        // same address, so the form says which door it belongs to and stops.
        $door = $this->staffDoor($data['email']);

        if ($door !== null) {
            return back()
                ->withInput($request->only('email', 'name'))
                ->withErrors(['email' => __('messages.student.'.$door.'_account')]);
        }

        $student = Student::where('email', $data['email'])->first();

        // A verified account belongs to whoever proved that address, so it
        // cannot be registered again. A row that was never verified (created
        // by an enrollment request, or by a registration that was abandoned)
        // can be picked up: the password is replaced and a new link goes out,
        // and the saved enrolments remain tied to that address.
        if ($student !== null && $student->hasVerifiedEmail()) {
            return back()
                ->withInput($request->only('email', 'name'))
                ->withErrors(['email' => __('messages.student.account_exists')]);
        }

        if ($student === null) {
            $student = Student::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'],
                'password' => Hash::make($data['password']),
            ]);
        } else {
            // An unproven row is picked up again, so the number the student
            // just gave replaces whatever was there.
            $student->update([
                'phone' => $data['phone'],
                'password' => Hash::make($data['password']),
            ]);
        }

        $student->sendEmailVerificationNotification();

        // The confirmation page names the address the link went to, and the
        // visitor is not signed in yet, so it is kept in the session.
        $request->session()->put(StudentAuth::SESSION_VERIFY_EMAIL, $student->email);

        // The course the visitor came from waits in the session for the
        // verification link, which sends them back to it. A session that is
        // lost only means they land on their own requests page instead.
        $course = $this->intendedCourse($request->input('course'));

        if ($course !== null) {
            $request->session()->put(StudentAuth::INTENDED_COURSE, $course->id);
        }

        return redirect(route('student.verification.notice'))
            ->with('status', __('messages.student.verification_sent', ['email' => $student->email]));
    }

    public function logout(Request $request)
    {
        $this->endSession($request, 'student');

        return redirect(route('student.login'));
    }

    /**
     * Which staff door an address belongs to, if any: "trainer", "admin" or
     * null for an address that is nobody's yet. Compared without case, because
     * the three forms do not have to agree on it to mean the same address.
     */
    private function staffDoor(string $email): ?string
    {
        $address = Str::lower(trim($email));

        if (Trainer::whereRaw('lower(email) = ?', [$address])->exists()) {
            return 'trainer';
        }

        if (Admin::whereRaw('lower(email) = ?', [$address])->exists()) {
            return 'admin';
        }

        return null;
    }

    /**
     * Whether the password is the one that door signs in with. A row without a
     * password yet (a trainer the admin has not given one to) matches nothing.
     */
    private function staffPasswordMatches(string $door, string $email, string $password): bool
    {
        $model = $door === 'trainer' ? Trainer::class : Admin::class;

        $row = $model::whereRaw('lower(email) = ?', [Str::lower(trim($email))])->first();

        return $row !== null
            && $row->password !== null
            && Hash::check($password, $row->password);
    }

    /**
     * The course a link or a form named, if it is a real course still on the
     * public site. Anything else is ignored rather than refused: a stale link
     * must not stop somebody creating an account.
     */
    private function intendedCourse($id): ?Course
    {
        if (! ctype_digit((string) $id)) {
            return null;
        }

        return Course::active()->find((int) $id, ['id', 'name', 'category_id']);
    }

    /**
     * The front-end header and footer read the site settings and the category
     * menu, so the student pages pass them the same way the front pages do.
     *
     * @return array
     */
    private function siteData()
    {
        return [
            'Category' => Category::select('id', 'name')->get(),
            'setting' => Setting::select('logo', 'favicon')->first(),
            'set' => Setting::first(),
        ];
    }
}
