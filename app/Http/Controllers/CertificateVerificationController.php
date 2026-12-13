<?php

namespace App\Http\Controllers;

use App\Models\Certificate;
use App\Support\Certificates;
use Illuminate\Http\Request;

/**
 * Checking a certificate, for anybody, with no account and no session.
 *
 * This is the page an employer opens from the line printed at the bottom of the
 * paper, and the page a stranger reaches by typing a code. It is the one place
 * on the site that answers without knowing who is asking, so it is built to
 * say three things and nothing more: whether the code exists, what it certifies,
 * and whether it still stands.
 *
 * It never says who else exists. A wrong code is a plain "no certificate with
 * this code" and the same page, so trying codes one after another learns nothing
 * except that the last one was wrong; the route is counted per connection on top
 * of that.
 */
class CertificateVerificationController extends Controller
{
    /**
     * The form, and the door a typed code comes in through.
     */
    public function form(Request $request)
    {
        $code = Certificate::normalise((string) $request->query('code', ''));

        // A code typed into the form goes to its own address, so the answer can
        // be linked to, bookmarked and printed on the paper.
        if ($code !== '') {
            return redirect()->route('certificates.verify.code', Certificate::format($code));
        }

        return view('certificates.verify', [
            'certificate' => null,
            'code' => null,
            'searched' => false,
        ]);
    }

    /**
     * What one code answers.
     */
    public function show(string $code)
    {
        $certificate = Certificates::find($code);

        return response()->view('certificates.verify', [
            'certificate' => $certificate,
            'code' => Certificate::format(Certificate::normalise($code)),
            'searched' => true,
        ], $certificate === null ? 404 : 200);
    }
}
