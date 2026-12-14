<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Http\Middleware\StudentAuth;
use App\Http\Requests\Student\UpdatePasswordRequest;
use App\Http\Requests\Student\UpdatePhotoRequest;
use App\Http\Requests\Student\UpdateProfileRequest;
use App\Models\Category;
use App\Models\Setting;
use App\Support\PhotoUpload;
use Illuminate\Support\Facades\Hash;

class ProfileController extends Controller
{
    /**
     * The signed-in student's own account: the name and address the academy
     * writes to, and the two forms that change them.
     */
    public function edit()
    {
        $data['student'] = auth()->guard('student')->user();
        $data['Category'] = Category::select('id', 'name')->get();
        $data['setting'] = Setting::select('logo', 'favicon')->first();
        $data['set'] = Setting::first();

        return view('student.profile.index')->with($data);
    }

    /**
     * Name, address and speciality. The password has its own form, so a change
     * there always asks for the current one.
     */
    public function update(UpdateProfileRequest $request)
    {
        $student = auth()->guard('student')->user();

        // The same rules the student met when they registered: a name and an
        // address of up to 191 characters, and an address nobody else holds.
        $data = $request->validated();

        $emailChanged = $data['email'] !== $student->email;

        $student->fill($data);

        // A new address has not been proven yet. Clearing the mark is what
        // sends the student to the confirmation page instead of letting them
        // keep the access the old address earned.
        if ($emailChanged) {
            $student->email_verified_at = null;
        }

        $student->save();

        if ($emailChanged) {
            // The link carries a hash of the new address, so the one that was
            // already in an inbox for the old address stops working.
            $request->session()->put(StudentAuth::SESSION_VERIFY_EMAIL, $student->email);
            $student->sendEmailVerificationNotification();
            $request->session()->put(StudentAuth::SESSION_VERIFY_EMAIL, $student->email);

            return redirect()
                ->route('student.verification.notice')
                ->with('status', __('messages.profile.email_changed_verify'));
        }

        return redirect()
            ->route('student.profile.edit')
            ->with('profile_status', __('messages.profile.saved'));
    }

    /**
     * The student's own photo.
     *
     * A new upload replaces the old file, the remove box clears the column and
     * deletes the file with it, and a save that touches neither leaves the
     * picture alone. A new upload beside a ticked box wins: the student chose a
     * file, and the new photo replaces the old one rather than leaving them
     * with nothing.
     *
     * The record always comes from the session, never from the form, so one
     * student cannot change another's photo by posting an id of their own.
     */
    public function updatePhoto(UpdatePhotoRequest $request)
    {
        $student = auth()->guard('student')->user();

        if (! $request->hasFile('img') && ! $request->boolean('remove_img')) {
            return redirect()->route('student.profile.edit');
        }

        $oldPhoto = $student->img;
        $newPhoto = null;
        $cleared = false;

        if ($request->hasFile('img')) {
            $newPhoto = PhotoUpload::store($request->file('img'), 'students');
            $student->img = $newPhoto;
        } else {
            $student->img = '';
            $cleared = true;
        }

        try {
            $student->save();
        } catch (\Throwable $exception) {
            // The record still points at the old photo, so the new one is the
            // only file that can go.
            PhotoUpload::delete($newPhoto, 'students');

            throw $exception;
        }

        // The file the record used to point at goes once the record has
        // stopped pointing at it: replaced, or removed on request.
        if ($newPhoto !== null || $cleared) {
            PhotoUpload::delete($oldPhoto, 'students');
        }

        return redirect()
            ->route('student.profile.edit')
            ->with('profile_status', __('messages.profile.photo_saved'));
    }

    /**
     * A new password, with the strength the registration form asks for, and
     * only for someone who can prove they are already signed in to this account.
     */
    public function updatePassword(UpdatePasswordRequest $request)
    {
        $student = auth()->guard('student')->user();

        // Checked against the stored hash, never against a readable value.
        if (! Hash::check($request->input('current_password'), $student->password)) {
            return redirect()
                ->route('student.profile.edit')
                ->withErrors(['current_password' => __('messages.profile.current_password_wrong')]);
        }

        $student->update(['password' => Hash::make($request->input('password'))]);

        // The session carries the hash it was opened with, and StudentAuth
        // signs out a session whose value no longer matches the row. Putting
        // the new hash here is what keeps this session, and only this one.
        $request->session()->put(StudentAuth::SESSION_PASSWORD, $student->getAuthPassword());

        return redirect()
            ->route('student.profile.edit')
            ->with('password_status', __('messages.profile.password_changed'));
    }
}
