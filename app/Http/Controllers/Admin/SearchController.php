<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\AuditEntry;
use App\Models\Category;
use App\Models\Course;
use App\Models\RejectionReason;
use App\Models\Student;
use App\Models\Trainer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * The lists the searchable selects ask for as somebody types.
 *
 * One endpoint per kind of thing, so each can be narrowed by the same scope and
 * the same permission as the page that shows it. A search box is not a way round
 * a policy: every endpoint here authorizes the ability its page requires and
 * answers with an id and a label only, so a select can never be used to read a
 * record the reader could not open.
 *
 * The answers are short on purpose. A person is choosing one row, and the page
 * already holds the row that is currently chosen.
 */
class SearchController extends Controller
{
    /**
     * How many rows one answer carries: enough to choose from, small enough
     * that typing stays quick on a phone.
     */
    private const LIMIT = 30;

    /**
     * Courses that can still be enrolled on or assigned, the same scope the
     * course list and the assign form read.
     */
    public function courses(Request $request)
    {
        $this->authorize('viewAny', Course::class);

        $term = $this->term($request);

        $courses = Course::query()
            ->active()
            ->when($term !== '', function ($query) use ($term) {
                // Either name: a course written in Arabic is found by typing
                // its Arabic name, and one with both is found by either.
                $query->where(function ($matches) use ($term) {
                    $matches->where('name', 'like', '%'.$term.'%')
                        ->orWhere('name_ar', 'like', '%'.$term.'%');
                });
            })
            ->orderBy('name')
            ->limit(self::LIMIT)
            ->get(['id', 'name', 'name_ar']);

        return $this->answer($courses->map(function ($course) {
            return ['value' => (string) $course->id, 'label' => $course->displayName()];
        }));
    }

    /**
     * The categories a course can be filed under.
     */
    public function categories(Request $request)
    {
        $this->authorize('viewAny', Category::class);

        $term = $this->term($request);

        $categories = Category::query()
            ->when($term !== '', function ($query) use ($term) {
                $query->where(function ($matches) use ($term) {
                    $matches->where('name', 'like', '%'.$term.'%')
                        ->orWhere('name_ar', 'like', '%'.$term.'%');
                });
            })
            ->orderBy('name')
            ->limit(self::LIMIT)
            ->get(['id', 'name', 'name_ar']);

        return $this->answer($categories->map(function ($category) {
            return ['value' => (string) $category->id, 'label' => $category->displayName()];
        }));
    }

    /**
     * The trainers a course can be given to.
     */
    public function trainers(Request $request)
    {
        $this->authorize('viewAny', Trainer::class);

        $term = $this->term($request);

        $trainers = Trainer::query()
            ->when($term !== '', function ($query) use ($term) {
                $query->where('name', 'like', '%'.$term.'%');
            })
            ->orderBy('name')
            ->limit(self::LIMIT)
            ->get(['id', 'name']);

        return $this->answer($trainers->map(function ($trainer) {
            return ['value' => (string) $trainer->id, 'label' => (string) $trainer->name];
        }));
    }

    /**
     * The specialities that exist on the students or on the trainers, which is
     * what those two lists are filtered by. Not a table of its own: the answer
     * is whatever the records themselves say.
     */
    public function specialities(Request $request)
    {
        $this->authorize('viewAny', Student::class);

        $from = $request->query('from') === 'trainers' ? 'trainers' : 'students';
        $term = $this->term($request);

        $values = DB::table($from)
            ->whereNotNull('speciality')
            ->where('speciality', '!=', '')
            ->when($term !== '', function ($query) use ($term) {
                $query->where('speciality', 'like', '%'.$term.'%');
            })
            ->distinct()
            ->orderBy('speciality')
            ->limit(self::LIMIT)
            ->pluck('speciality');

        return $this->answer($values->map(function ($speciality) {
            return ['value' => (string) $speciality, 'label' => (string) $speciality];
        }));
    }

    /**
     * The admins, for the activity log's own filter. Guarded by the ability the
     * activity page itself requires, because that is the page it serves.
     */
    public function admins(Request $request)
    {
        $this->authorize('viewAny', AuditEntry::class);

        $term = $this->term($request);

        $admins = Admin::query()
            ->when($term !== '', function ($query) use ($term) {
                $query->where('username', 'like', '%'.$term.'%');
            })
            ->orderBy('username')
            ->limit(self::LIMIT)
            ->get(['id', 'username']);

        return $this->answer($admins->map(function ($admin) {
            return ['value' => (string) $admin->id, 'label' => (string) $admin->username];
        }));
    }

    /**
     * The academy's rejection reasons, in the reader's language.
     */
    public function reasons(Request $request)
    {
        $this->authorize('viewAny', Student::class);

        $term = $this->term($request);

        $reasons = RejectionReason::query()
            ->when($term !== '', function ($query) use ($term) {
                $like = '%'.$term.'%';

                $query->where(function ($matches) use ($like) {
                    $matches->where('text_en', 'like', $like)
                        ->orWhere('text_ar', 'like', $like);
                });
            })
            ->orderBy('position')
            ->limit(self::LIMIT)
            ->get();

        return $this->answer($reasons->map(function ($reason) {
            return [
                'value' => (string) $reason->id,
                'label' => (string) RejectionReason::labelFor($reason->text_en, $reason->text_ar, $reason->text),
            ];
        }));
    }

    /**
     * What was typed, trimmed. Everything here searches a name, so an empty term
     * is the first page rather than nothing at all.
     */
    private function term(Request $request): string
    {
        return trim((string) $request->query('q', ''));
    }

    /**
     * One shape for every answer, so the component reads them all the same way.
     */
    private function answer($rows)
    {
        return response()->json(['results' => $rows->values()]);
    }
}
