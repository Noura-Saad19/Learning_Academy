<?php

namespace App\Notifications;

use App\Models\Admin;
use App\Models\Payment;
use Illuminate\Notifications\Messages\MailMessage;

/**
 * The money for a place arrived.
 *
 * Two people care and both are told: the student, whose payment went through,
 * and every admin, who has to see the fee beside the request before answering
 * it. One class covers both readers because it is one event; the row and the
 * mail are shaped for whoever is reading, and each reader's own language and
 * own landing page come from that reader.
 */
class PaymentReceived extends AcademyNotification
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
        $forAdmin = $notifiable instanceof Admin;

        return $this->mail()
            ->subject($forAdmin
                ? __('emails.subjects.payment_received_admin', ['course' => $this->courseName()])
                : __('emails.subjects.payment_received', ['course' => $this->courseName()]))
            ->view('emails.notifications.payment-received', [
                'payment' => $this->payment,
                'courseName' => $this->courseName(),
                'forAdmin' => $forAdmin,
                'readerName' => $forAdmin ? (string) $notifiable->username : $this->payment->studentName(),
            ]);
    }

    public function toArray($notifiable): array
    {
        $forAdmin = $notifiable instanceof Admin;

        return [
            'kind' => 'payment_received',
            ...$this->title(
                $forAdmin
                    ? 'notifications.payment_received.admin_title'
                    : 'notifications.payment_received.student_title',
                $forAdmin
                    ? ['course' => $this->courseName(), 'student' => $this->payment->studentName()]
                    : ['course' => $this->courseName()]
            ),
            ...$this->body(
                $forAdmin
                    ? 'notifications.payment_received.admin_body'
                    : 'notifications.payment_received.student_body',
                $forAdmin
                    ? [
                        'student' => $this->payment->studentName(),
                        'amount' => $this->payment->formattedAmount(),
                        'course' => $this->courseName(),
                    ]
                    : ['amount' => $this->payment->formattedAmount()]
            ),
            // The student reads the money on their own list of requests; an
            // admin reads it in the queue where the requests are answered.
            'url' => $forAdmin ? route('admin.requests.index') : route('student.enrollments'),
        ];
    }

    private function courseName(): string
    {
        return $this->payment->courseName();
    }
}
