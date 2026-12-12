<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Course;
use App\Models\Student;
use App\Models\Trainer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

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
    public function update(Request $request)
    {
        $admin = auth('admin')->user();
        $this->authorize('update', $admin);

        $data = $request->validate([
            'username' => 'required|string|max:191',
            'email' => [
                'required',
                'email',
                'max:191',
                Rule::unique('admins', 'email')->ignore($admin->getKey()),
            ],
        ]);

        $admin->update($data);

        return redirect()
            ->route('admin.profile.edit')
            ->with('profile_status', __('messages.profile.saved'));
    }

    /**
     * A new password, with the strength the student accounts use, and only
     * for someone who can prove they are already signed in to this account.
     */
    public function updatePassword(Request $request)
    {
        $admin = auth('admin')->user();
        $this->authorize('updatePassword', $admin);

        $request->validate([
            'current_password' => 'required|string',
            'password' => [
                'bail',
                'required',
                'string',
                'confirmed',
                'min:8',
                // Spelled out rather than left to the framework's Password
                // rule, whose messages are English whatever the page language
                // is. See validation.custom.password.regex.
                'regex:/\p{Ll}/u',
                'regex:/\p{Lu}/u',
                'regex:/\p{N}/u',
                'regex:/[\p{Z}\p{S}\p{P}]/u',
            ],
        ]);

        // Checked against the stored hash, never against a readable value.
        if (! Hash::check($request->input('current_password'), $admin->password)) {
            return redirect()
                ->route('admin.profile.edit')
                ->withErrors(['current_password' => __('messages.profile.current_password_wrong')]);
        }

        $admin->update(['password' => Hash::make($request->input('password'))]);

        return redirect()
            ->route('admin.profile.edit')
            ->with('password_status', __('messages.profile.password_changed'));
    }
}
