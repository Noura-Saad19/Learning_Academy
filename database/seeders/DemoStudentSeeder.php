<?php

namespace Database\Seeders;

use App\Models\Course;
use App\Models\RejectionReason;
use App\Models\Student;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoStudentSeeder extends Seeder
{
    /**
     * The student account created by this seeder. Change the password before
     * putting the site anywhere public.
     */
    public const EMAIL = 'student@learningacademy.test';

    public const PASSWORD = 'DemoAcademy-2026!';

    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $student = Student::firstOrNew(['email' => self::EMAIL]);
        $isNewStudent = ! $student->exists;
        $student->name = 'Demo Student';
        $student->speciality = 'Backend';
        if ($isNewStudent) {
            $student->password = Hash::make(self::PASSWORD);
        }
        // The demo account is usable straight away, so its address counts as
        // confirmed.
        $student->email_verified_at = now();
        $student->save();

        $statuses = ['pending', 'approve', 'reject'];

        // The rejected request needs a reason on it, or the demo's rejected
        // state is a blank line where the answer should be. The reason comes
        // from the list the admin picks from, and its two languages are copied
        // onto the row the way the admin's decision copies them, so the text
        // that was shown that day survives the reason being edited later.
        $reason = RejectionReason::ordered()->first();

        foreach (Course::orderBy('id')->take(count($statuses))->get() as $index => $course) {
            $status = $statuses[$index];

            $attributes = [
                'status' => $status,
                'created_at' => now()->subDays($index + 2),
                'updated_at' => now()->subDays($index + 2),
            ];

            if ($status === 'reject' && $reason) {
                $attributes['rejection_reason_id'] = $reason->id;
                $attributes['rejection_reason_en'] = $reason->text_en;
                $attributes['rejection_reason_ar'] = $reason->text_ar;
            }

            if (! $student->courses()->where('course_id', $course->id)->exists()) {
                $student->courses()->attach($course->id, $attributes);
            }
        }

        // A demo database seeded before the reason existed has the rejected
        // request but no text on it. Fill that one in too, without touching a
        // decision an admin has already made.
        if ($reason) {
            foreach ($student->courses()->wherePivot('status', 'reject')->get() as $course) {
                if ($course->pivot->rejection_reason_id === null) {
                    $student->courses()->updateExistingPivot($course->id, [
                        'rejection_reason_id' => $reason->id,
                        'rejection_reason_en' => $reason->text_en,
                        'rejection_reason_ar' => $reason->text_ar,
                    ]);
                }
            }
        }
    }
}
