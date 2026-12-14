<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Http\Middleware\StudentAuth;
use App\Models\Category;
use App\Models\Setting;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

/**
 * The page a student opens from the link the academy sent them, to give their
 * own account a password for the first time.
 *
 * A student the admin writes by hand has no password and is never told one:
 * there is no password to tell. This link is how the account reaches its owner,
 * and it is the same shape as the reset link: signed, expiring, and tied to the
 * password on the row, so setting one uses it up.
 */
class PasswordSetupController extends Controller
{
    public function show(Request $request, $id, $hash)
    {
        return view('student.auth.set-password', [
            'student' => $this->studentForLink($id, $hash),
            // posted back to the signed address it came from, so the signature
            // and the expiry are checked again when the password is set
            'action' => $request->fullUrl(),
        ])->with($this->siteData());
    }

    public function save(Request $request, $id, $hash)
    {
        $student = $this->studentForLink($id, $hash);

        // The same policy as registration and as a reset, so a first password
        // cannot be weaker than any other.
        $data = $request->validate([
            'password' => [
                'bail',
                'required',
                'string',
                'confirmed',
                Password::defaults(),
            ],
        ]);

        $student->password = Hash::make($data['password']);

        // Opening the link proved they own the address.
        if (! $student->hasVerifiedEmail()) {
            $student->email_verified_at = now();
        }

        $student->setRememberToken(Str::random(60));
        $student->save();

        $request->session()->regenerate();
        auth()->guard('student')->login($student);
        $request->session()->put(StudentAuth::SESSION_PASSWORD, $student->password);

        return redirect(route('student.enrollments'))
            ->with('status', __('messages.password.set_done'));
    }

    /**
     * The student this link belongs to, or a refusal.
     *
     * The signed middleware has already checked the signature and the expiry.
     * This checks the two things that make it a one-time link: it was made for
     * this account, and the account still has no password. Once a password is
     * set, the hash in the link no longer matches anything.
     */
    private function studentForLink($id, $hash): Student
    {
        $student = Student::findOrFail($id);

        if (! $student->hasPassword() && hash_equals((string) $hash, $student->passwordSetupHash())) {
            return $student;
        }

        abort(403, 'This link has already been used, or it does not belong to that account.');
    }

    /**
     * The front-end header and footer read the site settings and the category
     * menu, so this page passes them the same way the other student pages do.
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
