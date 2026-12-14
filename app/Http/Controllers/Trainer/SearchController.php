<?php

namespace App\Http\Controllers\Trainer;

use App\Http\Controllers\Controller;
use App\Models\Course;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * The lists the trainer's own searchable selects ask for.
 *
 * A trainer searches only their own courses: the scope here is the trainer the
 * session belongs to, never a value from the form or the address bar, so the
 * box in the filter bar cannot be used to read another trainer's catalogue.
 */
class SearchController extends Controller
{
    /**
     * How many rows one answer carries.
     */
    private const LIMIT = 30;

    public function courses(Request $request)
    {
        $trainer = Auth::guard('trainer')->user();

        $term = trim((string) $request->query('q', ''));

        $courses = Course::query()
            ->where('trainer_id', $trainer ? $trainer->getKey() : 0)
            ->when($term !== '', function ($query) use ($term) {
                $query->where(function ($matches) use ($term) {
                    $matches->where('name', 'like', '%'.$term.'%')
                        ->orWhere('name_ar', 'like', '%'.$term.'%');
                });
            })
            ->orderBy('name')
            ->limit(self::LIMIT)
            ->get(['id', 'name', 'name_ar']);

        return response()->json([
            'results' => $courses->map(function ($course) {
                return ['value' => (string) $course->id, 'label' => $course->displayName()];
            })->values(),
        ]);
    }
}
