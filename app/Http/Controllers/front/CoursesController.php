<?php

namespace App\Http\Controllers\front;

use App\Http\Controllers\Controller;
use App\Http\Requests\Front\CourseFilterRequest;
use App\Models\Category;
use App\Models\Course;
use App\Models\Review;
use App\Models\Setting;
use App\Models\Trainer;
use App\Models\WaitingListEntry;
use Illuminate\Support\Facades\DB;

class CoursesController extends Controller
{
    public function category($id, CourseFilterRequest $request)
    {
        $filters = $request->validated();

        // Picking another category in the filter is the same listing under a
        // different URL, so send the browser there and keep the other filters.
        if (isset($filters['category_id']) && (int) $filters['category_id'] !== (int) $id) {
            return redirect()->route('front.courses.category', array_filter([
                'id' => (int) $filters['category_id'],
                'q' => $filters['q'] ?? null,
                'trainer_id' => $filters['trainer_id'] ?? null,
                'language' => $filters['language'] ?? null,
            ], fn ($value) => $value !== null && $value !== ''));
        }

        $search = isset($filters['q']) ? trim(preg_replace('/\s+/', ' ', $filters['q'])) : '';
        $trainerId = $filters['trainer_id'] ?? null;
        $language = $filters['language'] ?? null;

        $data['Categories'] = Category::findOrFail($id);
        // Archived courses are off the public site, so the listing and its
        // search only ever look at the live ones.
        $data['Courses'] = Course::active()->where('category_id', $id)
            ->when($search !== '', function ($query) use ($search) {
                // The search text is plain text: % and _ are escaped with ! so
                // they cannot turn into wildcards. The ESCAPE clause is spelled
                // out because SQLite has no default escape character.
                $escaped = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $search);

                // Either name: an Arabic reader searches in Arabic, and a
                // course written in Arabic alone has its Arabic name in the
                // plain column as well.
                $query->where(function ($matches) use ($escaped) {
                    $matches->whereRaw("name like ? escape '!'", ['%'.$escaped.'%'])
                        ->orWhereRaw("name_ar like ? escape '!'", ['%'.$escaped.'%']);
                });
            })
            ->when($trainerId, function ($query) use ($trainerId) {
                $query->where('trainer_id', $trainerId);
            })
            ->when($language, function ($query) use ($language) {
                $query->where('language', $language);
            })
            // The card prints the category and the trainer on every course, so
            // both come with the list instead of one query per course.
            ->with(['Category:id,name', 'Trainer:id,name,img'])
            ->get();

        // Each course card carries its own rating, and the trainer line its
        // average across every course they teach. Two queries for the page.
        $data['courseRatings'] = Review::summaryByCourse($data['Courses']->pluck('id')->all());
        $data['trainerRatings'] = Review::summaryByTrainer(
            $data['Courses']->pluck('trainer_id')->unique()->values()->all()
        );
        $data['Trainers'] = Trainer::select('id', 'name')->orderBy('name')->get();
        $data['q'] = $search;
        $data['trainer_id'] = $trainerId;
        $data['language'] = $language;
        $data['languages'] = Course::LANGUAGES;
        $data['Category'] = Category::select('id', 'name')
            ->get();
        $data['setting'] = Setting::select('logo', 'favicon')
            ->first();
        $data['set'] = Setting::first();
        return view('front.courses.cat')->with($data);
    }


    public function show($id,$c_id)
    {
        // An archived course has left the public site, so a link to it is not
        // found here either, and there is no enrolment form to post from.
        $course = Course::active()
            ->withCount(['students as approved_count' => fn ($students) => $students->where('course_student.status', 'approve')])
            ->findOrFail($c_id);

        // The address names the category as well as the course, and nothing
        // made the two agree: the same course answered under every category,
        // which is several addresses for one page. Send the visitor to the
        // address that matches, so links and search engines keep one.
        if ((int) $course->category_id !== (int) $id) {
            return redirect()->route('front.show', [$course->category_id, $course->id], 301);
        }

        $data['course'] = $course;

        // What the course covers, and nothing a student paid for. The count is
        // of the lessons a student on the course would see, and the only titles
        // named here are the ones the trainer marked as a taster: the content
        // itself never leaves the private disk without an approved enrolment.
        $visibleLessons = $course->lessons()->visibleToStudents()->ordered()->get(['id', 'title', 'visibility']);
        $data['lessonCount'] = $visibleLessons->count();
        $data['previewLessons'] = $visibleLessons
            ->where('visibility', \App\Models\Lesson::VISIBILITY_PREVIEW)
            ->pluck('title');

        // What this visitor's own account already holds for this course, so the
        // page offers the request once and then says where it stands. A visitor
        // without an account is sent to register instead.
        $viewer = auth()->guard('student')->user();
        $data['myRequest'] = $viewer === null ? null : DB::table('course_student')
            ->where('student_id', $viewer->id)
            ->where('course_id', $course->id)
            ->value('status');

        // A full course takes nobody new, so the page offers the waiting list
        // instead of a request. "Full" here is the same question the server asks
        // before it takes a place, so the page and the answer cannot disagree.
        $data['full'] = $course->isFull();

        // Where this visitor stands in that queue, if they are in it. Only their
        // own row is read, and only to show them their own place.
        $data['queueEntry'] = $viewer === null ? null : WaitingListEntry::where('course_id', $course->id)
            ->where('student_id', $viewer->id)
            ->first();
        $data['queuePosition'] = $data['queueEntry'] === null ? null : WaitingListEntry::positionOf($data['queueEntry']);

        // Only published reviews are read here, and the averages are taken from
        // those same reviews: a review waiting for the academy changes nothing.
        $data['reviews'] = $course->publishedReviews()
            ->with('student:id,name')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();
        $data['courseRatings'] = Review::summaryByCourse([$course->id]);
        $data['trainerRatings'] = Review::summaryByTrainer([$course->trainer_id]);
//        $data['Courses'] = Course::where('category_id', $id)->get();
        $data['Category'] = Category::select('id', 'name')
            ->get();
        $data['setting'] = Setting::select('logo', 'favicon')
            ->first();
        $data['set'] = Setting::first();
        return view('front.courses.show')->with($data);
    }
}
