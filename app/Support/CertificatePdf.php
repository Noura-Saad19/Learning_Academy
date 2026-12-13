<?php

namespace App\Support;

use App\Models\Certificate;
use Mpdf\Mpdf;
use Mpdf\Output\Destination;

/**
 * The certificate as a PDF, drawn when somebody asks for it rather than kept on
 * disk.
 *
 * Nothing is stored because there is nothing to store: the row holds the three
 * facts the paper states, and the page is a template. A certificate that was
 * generated a year ago would be a copy that could drift from the row (a fixed
 * typo, a withdrawn certificate, a new address for verification), and it would
 * be a file to back up, to clean up and to serve with the right headers. Drawn
 * on demand, every download is the current truth and a fix to the template
 * fixes every certificate ever handed out.
 *
 * mPDF rather than a headless browser because it is pure PHP and runs on the
 * machine the academy already has (XAMPP, no extra binary), and because it sets
 * Arabic properly: it ships an Arabic face and picks it by script, so the sheet
 * reads right in Arabic without a font file in the repository.
 */
class CertificatePdf
{
    /**
     * The paper, as bytes.
     */
    public static function render(Certificate $certificate): string
    {
        $mpdf = new Mpdf([
            'mode' => 'utf-8',
            // A certificate is a landscape sheet: a name and a course title read
            // better across the page than down it.
            'format' => 'A4-L',
            'tempDir' => self::workingDirectory(),
            // The sheet draws its own border, so the page keeps only the margin
            // that holds that border away from the paper's edge.
            'margin_left' => 8,
            'margin_right' => 8,
            'margin_top' => 8,
            'margin_bottom' => 8,
            // Arabic is written right to left, and the sheet has to start on the
            // right when the page is in Arabic.
            'autoScriptToLang' => true,
            'autoLangToFont' => true,
        ]);

        $mpdf->SetDirectionality(app()->getLocale() === 'ar' ? 'rtl' : 'ltr');
        $mpdf->SetTitle(__('certificates.document.title').' · '.$certificate->code());
        $mpdf->SetAuthor(Academy::name());
        $mpdf->SetCreator(Academy::name());

        $mpdf->WriteHTML(view('certificates.document', [
            'certificate' => $certificate,
            'logoSrc' => self::logoPath(),
            'verifyUrl' => route('certificates.verify.code', $certificate->code()),
        ])->render());

        return $mpdf->Output('', Destination::STRING_RETURN);
    }

    /**
     * The academy's own mark, as a path on this machine, or null when it has not
     * uploaded one and the name stands as the mark instead.
     */
    private static function logoPath(): ?string
    {
        $settings = Academy::settings();

        if (! $settings->hasOwnLogo()) {
            return null;
        }

        $path = public_path('uploads/settings/'.$settings->logo);

        return is_file($path) ? $path : null;
    }

    /**
     * Where mPDF may write its temporary files. It needs a directory it can
     * write to, and on a fresh checkout storage/app may not have one yet.
     */
    private static function workingDirectory(): string
    {
        $directory = storage_path('app/certificates');

        if (! is_dir($directory)) {
            mkdir($directory, 0775, true);
        }

        return $directory;
    }
}
