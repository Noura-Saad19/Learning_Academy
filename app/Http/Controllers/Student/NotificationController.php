<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Concerns\ShowsNotifications;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Setting;

/**
 * The notifications page of the Student area. The list, the marking and the
 * clearing are the shared ShowsNotifications behaviour; this class only says
 * where this area's reader comes from and what wraps the page.
 */
class NotificationController extends Controller
{
    use ShowsNotifications;

    protected function notificationGuard(): string
    {
        return 'student';
    }

    protected function notificationsView(): string
    {
        return 'student.notifications.index';
    }

    protected function notificationsRoute(): string
    {
        return 'student.notifications.index';
    }

    /**
     * The public layout draws the academy's logo, its contact details and the
     * course menu, and reads all three from here.
     */
    protected function notificationsViewData(): array
    {
        return [
            'Category' => Category::select('id', 'name')->get(),
            'set' => Setting::first(),
        ];
    }
}
