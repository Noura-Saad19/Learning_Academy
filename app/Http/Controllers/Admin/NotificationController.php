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
}
