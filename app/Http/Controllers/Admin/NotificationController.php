<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\ShowsNotifications;
use App\Http\Controllers\Controller;

/**
 * The notifications page of the Admin area. The list, the marking and the
 * clearing are the shared ShowsNotifications behaviour; this class only says
 * where this area's reader comes from and what wraps the page.
 */
class NotificationController extends Controller
{
    use ShowsNotifications;

    protected function notificationGuard(): string
    {
        return 'admin';
    }

    protected function notificationsView(): string
    {
        return 'admin.notifications.index';
    }

    protected function notificationsRoute(): string
    {
        return 'admin.notifications.index';
    }

    /**
     * What the bell asks for while it waits: this reader's newest notices, the
     * number they have not opened, and the list rendered the way the page draws
     * it. Scoped to the reader the guard signed in, so the endpoint cannot be
     * asked about anybody else.
     */
    public function feed()
    {
        $reader = auth('admin')->user();

        abort_if($reader === null, 401);

        return response()
            ->json(\App\Support\NotificationFeed::for($reader))
            ->header('Cache-Control', 'no-store, private');
    }
}
