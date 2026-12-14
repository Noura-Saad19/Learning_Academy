<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Services\AuditLog;
use Illuminate\Http\Request;

/**
 * The courses a trainer has written and the academy has not read yet.
 *
 * A course a trainer writes is not on the site and takes no requests until an
 * admin approves it, and approving it is also where the price is set: the
 * trainer writes the course, the academy decides what it costs.
 *
 * A course that was archived while it was waiting is shown as such and cannot be
 * approved. Approving it would put on the catalogue something the academy has
 * already taken off, so the way forward is unarchiving it first, and the queue
 * says that instead of refusing silently.
 */
class CourseApprovalController extends Controller
{
    public function index()
    {
        $this->authorize('viewAny', Course::class);

        return view('admin.courses.pending')->with([
            'courses' => Course::query()
                ->whereNull('approved_at')
                ->with(['trainer:id,name', 'Category:id,name,name_ar'])
                ->orderBy('created_at')
                ->paginate(\App\Support\ListPage::SIZE),
        ]);
    }

    public function approve(Request $request, $id)
    {
        $course = Course::findOrFail($id);
        $this->authorize('update', $course);

        $data = $request->validate([
            'price' => ['required', 'integer', 'min:0', 'max:'.Course::PRICE_MAX],
        ]);

        if ($course->isArchived()) {
            return back()->withErrors(['price' => __('admin.courses.approve_archived')]);
        }

        if (! $course->isPending()) {
            return back()->with('status', __('admin.courses.approve_already'));
        }

        $course->price = (int) $data['price'];
        $course->approve();
        $course->save();

        app(AuditLog::class)->record(
            'course_approved',
            Course::class,
            $course->id,
            $course->name,
            ['price' => $course->price]
        );

        return back()->with('status', __('admin.courses.approved', ['name' => $course->name]));
    }
}
