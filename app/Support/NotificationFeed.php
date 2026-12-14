<?php

namespace App\Support;

/**
 * What the bell shows, and what it asks for as it waits.
 *
 * One reader's newest notices, the number they have not opened, and the same
 * list the page was drawn with - rendered here rather than in the browser, so
 * the words, the language and the dates are the ones the server already knows
 * how to write. The endpoint that serves this is the only thing that decides
 * what a reader may see: it reads the reader's own relation and nothing else.
 */
class NotificationFeed
{
    /**
     * How many notices the panel holds. The page pages through the rest.
     */
    public const PANEL_SIZE = 6;

    /**
     * @return array{unread: int, count: int, html: string, empty: bool}
     */
    public static function for($reader): array
    {
        if ($reader === null) {
            return ['unread' => 0, 'count' => 0, 'html' => '', 'empty' => true];
        }

        $recent = $reader->notifications()->latest()->limit(self::PANEL_SIZE)->get();
        $unread = $reader->unreadNotifications()->count();

        return [
            'unread' => $unread,
            'count' => $recent->count(),
            'html' => view('partials.notification-panel-items', ['recent' => $recent, 'unread' => $unread])->render(),
            'empty' => $recent->isEmpty(),
        ];
    }
}
