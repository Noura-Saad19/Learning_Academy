<?php

namespace App\Notifications;

use App\Models\Payment;
use Illuminate\Notifications\Messages\MailMessage;

/**
 * The pay link we emailed has run out and the money is still owed.
 *
 * The link is a signed address with an expiry, so once it passes there is no
 * page left to open and no way for the student to find out from the site that
 * the message in their inbox has stopped working. This notice is that answer,
 * and it says what to do next: ask the academy for a new link.
 */
class PaymentLinkExpired extends AcademyNotification
{
    public $payment;

    public function __construct(Payment $payment)
    {
        $this->payment = $payment;
    }

    public function via($notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail($notifiable): MailMessage
    {
        return $this->mail()
            ->subject(__('emails.subjects.payment_link_expired', ['course' => $this->courseName()]))
            ->view('emails.notifications.payment-link-expired', [
                'payment' => $this->payment,
                'courseName' => $this->courseName(),
                'readerName' => $this->payment->studentName(),
            ]);
    }

    public function toArray($notifiable): array
    {
        return [
            'kind' => 'payment_link_expired',
            ...$this->title('notifications.payment_link_expired.title', ['course' => $this->courseName()]),
            ...$this->body('notifications.payment_link_expired.body'),
            'url' => route('student.enrollments'),
        ];
    }

    private function courseName(): string
    {
        return $this->payment->courseName();
    }
}
