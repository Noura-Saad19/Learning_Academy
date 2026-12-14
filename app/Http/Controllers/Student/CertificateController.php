<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Certificate;
use App\Support\CertificatePdf;
use App\Support\Certificates;
use Illuminate\Http\Request;

/**
 * The student's own certificates: the list, the paper itself, and the download.
 *
 * A certificate belongs to the student it names, so every page here asks the
 * same question first: is this row yours? Somebody else's certificate answers
 * 404 rather than 403, like the rest of the student area: confirming that a
 * certificate exists is itself something only its owner should learn.
 *
 * These pages are not behind the enrolment check the lessons are. A student who
 * has been taken off a course keeps the certificate they earned on it; removing
 * a place is not the same as un-earning a certificate, and the page that proves
 * they finished has to stay reachable for the employer they send it to.
 */
class CertificateController extends Controller
{
    /**
     * Everything this student has been issued, newest first.
     */
    public function index(Request $request)
    {
        $student = $request->user('student');

        return view('student.certificates.index', [
            'certificates' => Certificates::forStudent($student),
        ]);
    }

    /**
     * One certificate, on screen, with the code a verifier would type.
     */
    public function show(Request $request, int $certificate)
    {
        return view('student.certificates.show', [
            'certificate' => $this->own($request, $certificate),
        ]);
    }

    /**
     * The same certificate as a PDF, drawn when it is asked for.
     */
    public function download(Request $request, int $certificate)
    {
        $own = $this->own($request, $certificate);
        $pdf = CertificatePdf::render($own);

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Length' => (string) strlen($pdf),
            'Content-Disposition' => 'attachment; filename="'.$own->filename().'"',
        ]);
    }

    /**
     * This student's certificate, or a 404 when the row is somebody else's.
     */
    private function own(Request $request, int $id): Certificate
    {
        $student = $request->user('student');
        $certificate = Certificate::with('course:id,name')->findOrFail($id);

        abort_unless((int) $certificate->student_id === (int) $student->getKey(), 404);

        return $certificate;
    }
}
