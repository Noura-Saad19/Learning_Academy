<?php

namespace App\Support;

use App\Models\PaymentRefund;
use Mpdf\Mpdf;
use Mpdf\Output\Destination;

/**
 * The refund document, drawn when somebody asks for it.
 *
 * It states what the academy did: the money it took, the money it gave back,
 * how, when, who recorded it, and the payment it reverses. It carries the
 * academy's own name, address and contact details from the site's settings,
 * because a document that only says an amount is a note, not a record.
 *
 * No tax line is printed: the academy's tax registration is not one of its
 * settings, and a document must not invent a number. When it becomes a setting
 * the line is added here and nowhere else.
 *
 * Drawn on demand rather than stored, for the same reason a certificate is: the
 * row holds the facts, and a fix to the template fixes every document already
 * handed out.
 */
class RefundDocument
{
    /**
     * The document, as bytes.
     */
    public static function render(PaymentRefund $refund): string
    {
        $mpdf = new Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4',
            'tempDir' => self::workingDirectory(),
            'margin_left' => 16,
            'margin_right' => 16,
            'margin_top' => 18,
            'margin_bottom' => 18,
            'autoScriptToLang' => true,
            'autoLangToFont' => true,
        ]);

        $mpdf->SetDirectionality(app()->getLocale() === 'ar' ? 'rtl' : 'ltr');
        $mpdf->SetTitle(__('payments.refunds.document.title').' '.$refund->number);
        $mpdf->SetAuthor(Academy::name());
        $mpdf->SetCreator(Academy::name());

        $mpdf->WriteHTML(view('payments.refund-document', [
            'refund' => $refund,
            'academy' => Academy::settings(),
        ])->render());

        return $mpdf->Output('', Destination::STRING_RETURN);
    }

    /**
     * The file name a person sees when it is downloaded.
     */
    public static function fileName(PaymentRefund $refund): string
    {
        return 'refund-'.$refund->number.'.pdf';
    }

    /**
     * A directory mPDF may write its temporary files to. It needs one that
     * exists and is writable, and the project's own storage directory is the
     * one the application already owns.
     */
    private static function workingDirectory(): string
    {
        $path = storage_path('app/mpdf');

        if (! is_dir($path)) {
            mkdir($path, 0775, true);
        }

        return $path;
    }
}
