<?php

namespace App\Support;

use App\Models\Invoice;
use Mpdf\Mpdf;
use Mpdf\Output\Destination;

/**
 * The invoice as a PDF.
 *
 * Unlike a certificate, the invoice is not a live view of anything: every word
 * on the paper was copied onto the row when it was issued, so the file drawn
 * today says exactly what the file drawn next year says. The template reads the
 * row and nothing else.
 *
 * mPDF for the same reasons the certificate uses it: pure PHP on the machine the
 * academy already has, and it sets Arabic properly without a font file in the
 * repository.
 */
class InvoicePdf
{
    /**
     * The paper, as bytes.
     */
    public static function render(Invoice $invoice): string
    {
        $mpdf = new Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4',
            'tempDir' => self::workingDirectory(),
            'margin_left' => 14,
            'margin_right' => 14,
            'margin_top' => 14,
            'margin_bottom' => 16,
            'autoScriptToLang' => true,
            'autoLangToFont' => true,
        ]);

        $mpdf->SetDirectionality(app()->getLocale() === 'ar' ? 'rtl' : 'ltr');
        $mpdf->SetTitle(__('invoices.document.title').' '.$invoice->number);
        $mpdf->SetAuthor($invoice->academy_name);
        $mpdf->SetCreator($invoice->academy_name);

        $mpdf->WriteHTML(view('invoices.document', [
            'invoice' => $invoice,
            'logoSrc' => self::logoPath(),
        ])->render());

        return $mpdf->Output('', Destination::STRING_RETURN);
    }

    /**
     * The file name the admin's browser saves it under.
     */
    public static function filename(Invoice $invoice): string
    {
        return 'invoice-'.$invoice->number.'.pdf';
    }

    private static function logoPath(): ?string
    {
        $settings = Academy::settings();

        if (! $settings->hasOwnLogo()) {
            return null;
        }

        $path = public_path('uploads/settings/'.$settings->logo);

        return is_file($path) ? $path : null;
    }

    private static function workingDirectory(): string
    {
        $directory = storage_path('app/invoices');

        if (! is_dir($directory)) {
            mkdir($directory, 0775, true);
        }

        return $directory;
    }
}
