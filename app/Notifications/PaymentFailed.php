<?php

namespace App\Notifications;

use App\Models\Payment;
use Illuminate\Notifications\Messages\MailMessage;

/**
 * The gateway refused the money, or the attempt never completed.
 *
 * The student is the only reader: the academy has lost nothing, the place is
 * still there, and the attempt can be made again. What the student needs is to
 * know that nothing was taken, which is the one thing a failed card leaves
 * unclear.
 */
class PaymentFailed extends AcademyNotification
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
            ->subject(__('emails.subjects.payment_failed', ['course' => $this->courseName()]))
            ->view('emails.notifications.payment-failed', [
                'payment' => $this->payment,
                'courseName' => $this->courseName(),
                'readerName' => $this->payment->studentName(),
            ]);
    }

    public function toArray($notifiable): array
    {
        return [
            'kind' => 'payment_failed',
            ...$this->title('notifications.payment_failed.title', ['course' => $this->courseName()]),
            ...$this->body('notifications.payment_failed.body'),
            'url' => route('student.enrollments'),
        ];
    }

    private function courseName(): string
    {
        return $this->payment->courseName();
    }
}
