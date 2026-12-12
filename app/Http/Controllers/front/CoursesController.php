<?php

namespace App\Http\Controllers\front;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Course;
use App\Models\Setting;
use App\Models\Trainer;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CoursesController extends Controller
{
    public function category($id, Request $request)
    {
        $filters = $request->validate([
            'q' => 'nullable|string|max:100',
            'category_id' => 'nullable|integer|exists:categories,id',
            'trainer_id' => 'nullable|integer|exists:trainers,id',
            'language' => ['nullable', Rule::in(array_keys(Course::LANGUAGES))],
        ]);

        // Picking another category in the filter is the same listing under a
        // different URL, so send the browser there and keep the other filters.
        if (isset($filters['category_id']) && (int) $filters['category_id'] !== (int) $id) {
            return redirect()->route('front.category', array_filter([
                'id' => (int) $filters['category_id'],
                'q' => $filters['q'] ?? null,
                'trainer_id' => $filters['trainer_id'] ?? null,
                'language' => $filters['language'] ?? null,
            ]));
        }

        $search = isset($filters['q']) ? trim(preg_replace('/\s+/', ' ', $filters['q'])) : '';
        $trainerId = $filters['trainer_id'] ?? null;
        $language = $filters['language'] ?? null;

        $data['Categories'] = Category::findOrFail($id);
        $data['Courses'] = Course::where('category_id', $id)
            ->when($search !== '', function ($query) use ($search) {
                // The search text is plain text: % and _ are escaped with ! so
                // they cannot turn into wildcards. The ESCAPE clause is spelled
                // out because SQLite has no default escape character.
                $escaped = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $search);

                $query->whereRaw("name like ? escape '!'", ['%'.$escaped.'%']);
            })
            ->when($trainerId, function ($query) use ($trainerId) {
                $query->where('trainer_id', $trainerId);
            })
            ->when($language, function ($query) use ($language) {
                $query->where('language', $language);
            })
            ->get();
//        paginate(3);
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
        $data['course'] = Course::findOrFail($c_id);
//        $data['Courses'] = Course::where('category_id', $id)->get();
        $data['Category'] = Category::select('id', 'name')
            ->get();
        $data['setting'] = Setting::select('logo', 'favicon')
            ->first();
        $data['set'] = Setting::first();
        return view('front.courses.show')->with($data);
    }
}
