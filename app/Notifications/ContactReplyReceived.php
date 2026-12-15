<?php

namespace App\Notifications;

use App\Models\Message;
use App\Models\MessageReply;
use Illuminate\Notifications\Messages\MailMessage;

/**
 * The academy answered a message from the contact form, and the address belongs
 * to a registered student.
 *
 * The reply itself goes to the address the sender typed, because that is the
 * only address the academy has. This notice is the extra copy: a student who is
 * signed in sees that the answer arrived, without having to find the email.
 */
class ContactReplyReceived extends AcademyNotification
{
    public $message;

    public $reply;

    public function __construct(Message $message, MessageReply $reply)
    {
        $this->message = $message;
        $this->reply = $reply;
    }

    public function via($notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail($notifiable): MailMessage
    {
        return $this->mail()
            ->subject(__('emails.subjects.contact_reply'))
            ->line(__('notifications.contact_reply.mail_line'))
            ->line((string) $this->reply->body);
    }

    public function toArray($notifiable): array
    {
        return [
            'kind' => 'contact_reply',
            ...$this->title('notifications.contact_reply.title'),
            'url' => route('student.notifications.index'),
        ];
    }
}
