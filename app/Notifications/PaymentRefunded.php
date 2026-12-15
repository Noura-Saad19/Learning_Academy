<?php

namespace App\Notifications;

use App\Models\PaymentRefund;
use Illuminate\Notifications\Messages\MailMessage;

/**
 * The money came back.
 *
 * One reader: the student, who needs the amount, how it was returned, and the
 * number of the document that records it. The academy's own record is the audit
 * log and the refund row, so no admin is told about a refund they just recorded
 * themselves.
 */
class PaymentRefunded extends AcademyNotification
{
    public $refund;

    public function __construct(PaymentRefund $refund)
    {
        $this->refund = $refund;
    }

    public function via($notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail($notifiable): MailMessage
    {
        return $this->mail()
            ->subject(__('emails.subjects.payment_refunded', ['course' => (string) $this->refund->course_name]))
            ->view('emails.notifications.payment-refunded', [
                'refund' => $this->refund,
                'readerName' => (string) $this->refund->student_name,
            ]);
    }

    public function toArray($notifiable): array
    {
        return [
            'kind' => 'payment_refunded',
            ...$this->title('notifications.payment_refunded.title', [
                'course' => (string) $this->refund->course_name,
            ]),
            ...$this->body('notifications.payment_refunded.body', [
                'amount' => $this->refund->formattedAmount(),
                'method' => $this->refund->methodLabel(),
                'number' => $this->refund->number,
            ]),
            'url' => route('student.enrollments'),
        ];
    }
}
