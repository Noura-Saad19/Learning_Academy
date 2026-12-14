<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Review;
use App\Services\ModerateReview;
use App\Support\ListFilters;
use App\Support\ReviewQueue;
use App\Support\ListPage;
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
        $this->authorize('viewAny', Review::class);

        $status = (string) $request->query('status', Review::PENDING);

        if ($status !== 'all' && ! in_array($status, Review::STATUSES, true)) {
            $status = Review::PENDING;
        }

        $search = trim((string) $request->query('q', ''));

        // Rating and course, on top of the status tabs. The courses offered are
        // the ones that have a review, so the filter never leads to an empty
        // answer.
        $rating = ListFilters::value($request, 'rating', ['1', '2', '3', '4', '5']);
        $courses = DB::table('reviews')
            ->join('courses', 'courses.id', '=', 'reviews.course_id')
            ->distinct()
            ->orderBy('courses.name')
            ->pluck('courses.name', 'reviews.course_id')
            ->all();
        $course = ListFilters::value($request, 'course', array_keys($courses));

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

        $query = ListFilters::equals($query, 'reviews.rating', $rating);
        $query = ListFilters::equals($query, 'reviews.course_id', $course);

        $data['reviews'] = $query->paginate(ListPage::SIZE)->withQueryString();
        $data['status'] = $status;
        $data['search'] = $search;

        $data['filters'] = [
            [
                'name' => 'rating',
                'label' => __('reviews.column_rating'),
                'all' => __('common.filter.all_ratings'),
                'value' => $rating,
                'options' => [
                    '5' => __('common.filter.rating', ['rating' => 5]),
                    '4' => __('common.filter.rating', ['rating' => 4]),
                    '3' => __('common.filter.rating', ['rating' => 3]),
                    '2' => __('common.filter.rating', ['rating' => 2]),
                    '1' => __('common.filter.rating', ['rating' => 1]),
                ],
            ],
            [
                'name' => 'course',
                'search' => route('admin.search.courses'),
                'label' => __('reviews.column_course'),
                'all' => __('common.filter.all_courses'),
                'value' => $course,
                'options' => $courses,
            ],
        ];

        // The tabs and the Clear button carry the search and the filters, so
        // switching tab narrows the same list instead of starting over.
        $data['carried'] = array_filter(['q' => $search, 'rating' => $rating, 'course' => $course], fn ($value) => $value !== '');

        // The same numbers the sidebar badge shows, from one place.
        $data['counts'] = ReviewQueue::counts();

        return view('admin.reviews.index')->with($data);
    }

    public function approve($id, ModerateReview $moderations)
    {
        return $this->decide($id, Review::PUBLISHED, __('reviews.published_notice'), $moderations);
    }

    /**
     * Refuse a review, with the reason the student will read.
     *
     * The reason is required: a refusal the student cannot learn from is the
     * same as no answer, and the review is closed to editing once it is refused.
     * It is held to 500 characters, which is a sentence or two - enough to say
     * what was wrong with it, not enough to become a second review.
     */
    public function reject($id, Request $request, ModerateReview $moderations)
    {
        $data = $request->validate([
            'rejection_reason' => ['required', 'string', 'max:500'],
        ], [
            'rejection_reason.required' => __('reviews.reason_required'),
            'rejection_reason.max' => __('reviews.reason_too_long'),
        ]);

        return $this->decide($id, Review::REJECTED, __('reviews.rejected_notice'), $moderations, $data['rejection_reason']);
    }

    /**
     * Publishing and rejecting are the same decision with a different answer,
     * and either one can be taken back by the other.
     *
     * The decision itself belongs to ModerateReview, which the student's notice
     * follows from, so the answer reaches the student whoever asked for it.
     */
    private function decide($id, $status, $message, ModerateReview $moderations, ?string $reason = null)
    {
        $review = Review::findOrFail($id);
        $this->authorize('moderate', $review);

        $moderations->decide($review, $status, $reason);

        return back()->with('status', $message);
    }
}
