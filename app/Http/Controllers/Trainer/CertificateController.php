<?php

namespace App\Http\Controllers\Trainer;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Support\Certificates;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * What one course has handed out.
 *
 * A trainer cannot issue a certificate, and there is no button here that does:
 * the list is a record of what the students earned by finishing the lessons,
 * which is the only thing that has ever issued one. What the trainer can do is
 * read it, check that the names and dates match what they taught, and open any
 * certificate to see the paper a student was given.
 *
 * A course that is not this trainer's answers 404 rather than 403, like the
 * roster, the lessons and the progress report beside it.
 */
class CertificateController extends Controller
{
    public function course(Request $request, int $course)
    {
        $ownCourse = Course::findOrFail($course);
        abort_unless(Gate::allows('view', $ownCourse), 404);

        return view('trainer.certificates.course', [
            'course' => $ownCourse,
            'certificates' => Certificates::forCourse($ownCourse),
        ]);
    }
}
