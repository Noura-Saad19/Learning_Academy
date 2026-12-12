<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Review;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * The moderation queue for student reviews.
 *
 * Nothing a student writes reaches the course page until it has been published
 * here, so this is the only door between the two.
 */
class ReviewController extends Controller
{
    public function index(Request $request)
    {
        $status = (string) $request->query('status', Review::PENDING);

        if ($status !== 'all' && ! in_array($status, Review::STATUSES, true)) {
            $status = Review::PENDING;
        }

        $search = trim((string) $request->query('q', ''));

        $query = DB::table('reviews')
            ->join('students', 'students.id', '=', 'reviews.student_id')
            ->join('courses', 'courses.id', '=', 'reviews.course_id')
            ->select(
                'reviews.id',
                'reviews.rating',
                'reviews.body',
                'reviews.status',
                'reviews.created_at',
                'reviews.student_id',
                'reviews.course_id',
                'students.name as student_name',
                'students.email as student_email',
                'courses.name as course_name',
                'courses.category_id'
            );

        if ($status !== 'all') {
            $query->where('reviews.status', $status);
        }

        // The queue is worked from the top, so the review that has been waiting
        // longest comes first. A decided list shows the newest decision first.
        if ($status === Review::PENDING) {
            $query->orderBy('reviews.created_at')->orderBy('reviews.id');
        } else {
            $query->orderByDesc('reviews.created_at')->orderByDesc('reviews.id');
        }

        if ($search !== '') {
            $like = '%'.$search.'%';

            $query->where(function ($matches) use ($like) {
                $matches->where('students.name', 'like', $like)
                    ->orWhere('students.email', 'like', $like)
                    ->orWhere('courses.name', 'like', $like);
            });
        }

        $data['reviews'] = $query->paginate(15)->withQueryString();
        $data['status'] = $status;
        $data['search'] = $search;

        $data['counts'] = [
            Review::PENDING => DB::table('reviews')->where('status', Review::PENDING)->count(),
            Review::PUBLISHED => DB::table('reviews')->where('status', Review::PUBLISHED)->count(),
            Review::REJECTED => DB::table('reviews')->where('status', Review::REJECTED)->count(),
        ];
        $data['counts']['all'] = $data['counts'][Review::PENDING]
            + $data['counts'][Review::PUBLISHED]
            + $data['counts'][Review::REJECTED];

        return view('admin.reviews.index')->with($data);
    }

    public function approve($id)
    {
        return $this->decide($id, Review::PUBLISHED, __('reviews.published_notice'));
    }

    public function reject($id)
    {
        return $this->decide($id, Review::REJECTED, __('reviews.rejected_notice'));
    }

    /**
     * Publishing and rejecting are the same decision with a different answer,
     * and either one can be taken back by the other.
     */
    private function decide($id, $status, $message)
    {
        $review = Review::findOrFail($id);

        if ($review->status !== $status) {
            $review->status = $status;
            $review->save();
        }

        return back()->with('status', $message);
    }
}
