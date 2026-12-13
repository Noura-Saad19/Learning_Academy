<?php

namespace App\Notifications;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * What every notice in this academy shares.
 *
 * Three things are true of all of them, so they are written once here:
 *
 * 1. Each one is queued. Nothing is sent while a person waits for a page, and
 *    a mail server that is slow or down cannot turn a saved decision into an
 *    error page. The row that feeds the bell and the email are two separate
 *    jobs, which is what keeps the row safe when the email fails.
 * 2. Each one writes its row first. Laravel runs the channels a notification
 *    names in the order it names them, so `via()` lists `database` before
 *    `mail`: the notice exists in the reader's bell even if the mail never
 *    leaves.
 * 3. Each one is written in the reader's own language, set at dispatch with
 *    locale(). The application is bilingual and a notification arrives for one
 *    person, so the reader's choice is the one that counts.
 *
 * A class that extends this declares its own channels, its own mail shape and
 * its own row shape; nothing here decides those for it.
 */
abstract class AcademyNotification extends Notification implements ShouldQueue
{
    /**
     * Where the queued send goes: the application's default connection and
     * queue, because nothing here needs its own. The three properties are
     * declared rather than left to chance: the framework reads them on every
     * queued notification, and an undeclared one is a warning on PHP 8.2 and an
     * error the day a reader reaches for it.
     *
     * @var string|null
     */
    public $connection;

    public $queue;

    public $delay;

    /**
     * How many times the worker tries a failed send before it gives up and
     * writes the job to the failed_jobs table. Three is enough for a mail
     * server that is restarting, and short enough that a permanently broken
     * address does not sit in the queue for a day.
     *
     * @var int
     */
    public $tries = 3;

    /**
     * The message every mail from here leaves on, with the same fallbacks the
     * rest of the application's mail uses so a fresh clone can still send.
     */
    protected function mail(): MailMessage
    {
        return (new MailMessage)->from(
            config('mail.from.address') ?: 'no-reply@learningacademy.test',
            config('mail.from.name') ?: 'Learning Academy'
        );
    }

    /**
     * A student the academy has closed keeps their history but is not written
     * to again. The row stays in the bell for them to read if they sign in; the
     * email is dropped, and the decision is taken when the job runs rather than
     * when it was queued, so an account closed in between is respected.
     *
     * @param  mixed  $notifiable
     * @param  string  $channel
     * @return bool
     */
    public function shouldSend($notifiable, $channel)
    {
        if ($channel === 'mail' && method_exists($notifiable, 'isArchived') && $notifiable->isArchived()) {
            return false;
        }

        return true;
    }
}
