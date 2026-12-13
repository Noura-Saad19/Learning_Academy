<?php

namespace App\Http\Controllers\Concerns;

use App\Support\ListPage;

/**
 * The bell's page, in each of the three signed-in areas.
 *
 * Every area shows the same thing: the reader's own notifications, newest
 * first, and opening the page marks what it shows as read. That is one piece of
 * behaviour, so it is written once and each area supplies only where its reader
 * signs in, which view wraps the list, and which route names its page.
 *
 * What a reader can never see is somebody else's rows: the list is read from
 * the signed-in account's own notifications() relation, never from the table.
 */
trait ShowsNotifications
{
    /**
     * The guard the area signs its readers in with: "admin", "student" or
     * "trainer".
     */
    abstract protected function notificationGuard(): string;

    /**
     * The view that wraps the shared list in this area's layout.
     */
    abstract protected function notificationsView(): string;

    /**
     * The route name of this area's notifications page.
     */
    abstract protected function notificationsRoute(): string;

    /**
     * Whatever else this area's layout needs to draw itself: the site settings
     * the public header and footer read, or the trainer the workspace's nav
     * reads. The list itself never needs any of it.
     */
    protected function notificationsViewData(): array
    {
        return [];
    }

    /**
     * The route that clears everything. Every area names it the same way, so it
     * is derived from the page's own name instead of being declared a fourth
     * time.
     */
    protected function notificationsReadAllRoute(): string
    {
        return str_replace('.index', '.readAll', $this->notificationsRoute());
    }

    public function index()
    {
        $reader = auth($this->notificationGuard())->user();

        $notifications = $reader->notifications()->paginate(ListPage::SIZE);

        // The rows on this page that were still unread when it was opened. They
        // are marked read now, in one statement, and the page still marks which
        // ones were new: the bell empties because the reader has seen them, not
        // because the list forgot them.
        $newIds = $notifications->getCollection()
            ->filter(function ($notification) {
                return $notification->read_at === null;
            })
            ->pluck('id')
            ->all();

        if ($newIds !== []) {
            $reader->unreadNotifications()->whereIn('id', $newIds)->update(['read_at' => now()]);
        }

        return view($this->notificationsView(), array_merge([
            'notifications' => $notifications,
            'newIds' => $newIds,
            // What is left unread on the pages this one did not show, so the
            // page can offer to clear the rest.
            'stillUnread' => $reader->unreadNotifications()->count(),
            'readAllRoute' => $this->notificationsReadAllRoute(),
        ], $this->notificationsViewData()));
    }

    /**
     * Clear everything, including the rows on the pages the reader has not
     * opened. Without it an unread row older than the first page could never be
     * cleared, and the bell would keep a number the reader cannot account for.
     */
    public function readAll()
    {
        $reader = auth($this->notificationGuard())->user();

        $reader->unreadNotifications()->update(['read_at' => now()]);

        return redirect()->to(route($this->notificationsRoute()))
            ->with('status', __('notifications.page.all_read'));
    }
}
