<?php

namespace App\Support;

use Illuminate\Notifications\DatabaseNotification;

/**
 * The words of one notice, in the language of the page reading it.
 *
 * A notice is written once and read later, in whatever language the reader has
 * chosen by then. Its title is stored as a key and the values that go in it, so
 * the bell and the notifications page can print it in the language of the page
 * in front of them rather than the one the reader had the day it was written.
 *
 * Rows written before the key was stored carry only the rendered sentence. They
 * still print it: a notice in the language it was sent in is better than an
 * empty line.
 */
class NotificationTitle
{
    public static function of(DatabaseNotification $notification): string
    {
        $data = $notification->data ?? [];

        $key = $data['title_key'] ?? null;

        if (is_string($key) && $key !== '') {
            return (string) __($key, (array) ($data['title_params'] ?? []));
        }

        return (string) ($data['title'] ?? '');
    }

    public static function bodyOf(DatabaseNotification $notification): string
    {
        $data = $notification->data ?? [];

        $key = $data['body_key'] ?? null;

        if (is_string($key) && $key !== '') {
            return (string) __($key, (array) ($data['body_params'] ?? []));
        }

        return (string) ($data['body'] ?? '');
    }
}
