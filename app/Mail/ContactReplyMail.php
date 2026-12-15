<?php

namespace App\Mail;

use App\Models\Message;
use App\Models\MessageReply;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

/**
 * The academy's answer to a contact-form message.
 *
 * It goes to the address the visitor typed, because that is the only address
 * there is. The body is what the academy wrote, and the subject is theirs with
 * the message's own subject after it, so the visitor can see which message this
 * answers.
 */
class ContactReplyMail extends Mailable
{
    use Queueable, SerializesModels;

    public $message;

    public $reply;

    public function __construct(Message $message, MessageReply $reply)
    {
        $this->message = $message;
        $this->reply = $reply;
    }

    public function build()
    {
        return $this->subject('Re: '.($this->message->subject ?: __('admin.inbox.reply_subject')))
            ->view('emails.contact-reply', [
                'reply' => $this->reply,
                'original' => $this->message,
            ]);
    }
}
