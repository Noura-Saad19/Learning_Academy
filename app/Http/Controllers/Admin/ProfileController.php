<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Middleware\AdminAuth;
use App\Http\Requests\Admin\UpdatePasswordRequest;
use App\Http\Requests\Admin\UpdateProfileRequest;
use App\Models\Category;
use App\Models\Course;
use App\Models\Student;
use App\Models\Trainer;
use Illuminate\Support\Facades\Hash;

class ProfileController extends Controller
{
    /**
     * The signed-in admin's own account: who they are, what the account
     * manages, and the two forms that change it.
     */
    public function edit()
    {
        $this->authorize('view', auth('admin')->user());

        return view('admin.profile.index', [
            'admin' => auth('admin')->user(),
            'students_count' => Student::count(),
            'courses_count' => Course::count(),
            'trainers_count' => Trainer::count(),
            'categories_count' => Category::count(),
        ]);
    }

    /**
     * Name and email only. The password has its own form so a change there
     * always asks for the current one.
     */
    public function update(UpdateProfileRequest $request)
    {
        $admin = auth('admin')->user();
        $this->authorize('update', $admin);

        $data = $request->validated();

        $admin->update($data);

        return redirect()
            ->route('admin.profile.edit')
            ->with('admin_profile_status', __('messages.profile.saved'));
    }

    /**
     * A new password, with the strength the student accounts use, and only
     * for someone who can prove they are already signed in to this account.
     */
    public function updatePassword(UpdatePasswordRequest $request)
    {
        $admin = auth('admin')->user();
        $this->authorize('updatePassword', $admin);

        // Checked against the stored hash, never against a readable value.
        if (! Hash::check($request->input('current_password'), $admin->password)) {
            return redirect()
                ->route('admin.profile.edit')
                ->withErrors(['current_password' => __('messages.profile.current_password_wrong')], 'admin');
        }

        $admin->update(['password' => Hash::make($request->input('password'))]);

        // Keep only this session: rotate its identifier and record the password
        // it now stands for. Every other session for this account still holds
        // the old fingerprint, so AdminAuth signs it out on its next request.
        $request->session()->regenerate(true);
        $request->session()->put(
            AdminAuth::SESSION_PASSWORD,
            AdminAuth::fingerprint((string) $admin->getAuthPassword())
        );

        return redirect()
            ->route('admin.profile.edit')
            ->with('admin_password_status', __('messages.profile.password_changed'));
    }
}
