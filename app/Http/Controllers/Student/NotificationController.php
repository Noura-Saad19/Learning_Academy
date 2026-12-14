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

    /**
     * What the bell asks for while it waits: this reader's newest notices, the
     * number they have not opened, and the list rendered the way the page draws
     * it. Scoped to the reader the guard signed in, so the endpoint cannot be
     * asked about anybody else.
     */
    public function feed()
    {
        $reader = auth('student')->user();

        abort_if($reader === null, 401);

        return response()
            ->json(\App\Support\NotificationFeed::for($reader))
            ->header('Cache-Control', 'no-store, private');
    }
}
