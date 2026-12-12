<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Support\ListFilters;
use App\Support\ListSearch;
use App\Support\ListPage;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CatController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', Category::class);

        $search = ListSearch::term($request);

        // Whether the category has courses on it. A category with none is the
        // one that can be deleted, so this is how an admin finds it.
        $courses = ListFilters::value($request, 'courses', ['with', 'without']);

        $query = Category::select('id', 'name')->withCount('courses')->orderByDesc('id');

        if ($courses === 'with') {
            $query->has('courses');
        } elseif ($courses === 'without') {
            $query->doesntHave('courses');
        }

        $cats = ListSearch::apply($query, $search, ['name'])->paginate(ListPage::SIZE)->withQueryString();

        $filters = [
            [
                'name' => 'courses',
                'label' => __('admin.cats.filter_courses'),
                'all' => __('common.filter.all_categories'),
                'value' => $courses,
                'options' => [
                    'with' => __('common.filter.with_courses'),
                    'without' => __('common.filter.without_courses'),
                ],
            ],
        ];

        return view('admin.cats.index', compact('cats', 'search', 'filters'));
    }

    public function create(){
        $this->authorize('create', Category::class);

        return view('admin.cats.create');
    }

    public function store(Request $request){
        $this->authorize('create', Category::class);

        $data = $request->validate([
            'name' => 'required|string|max:20',

        ]);
        Category::create($data);
        return redirect(route('admin.cats.index'))->with('status', 'Category created.');
    }
    public function edit($id){

        $data['cat']= Category::findOrFail($id);
        $this->authorize('update', $data['cat']);

        return view('admin.cats.edit')->with($data);

    }

    public function update(Request $request){

        $data = $request->validate([
            'name' => 'required|string|max:20',

        ]);
        $category = Category::findOrFail($request->id);
        $this->authorize('update', $category);

        $category->update($data);

        return redirect(route('admin.cats.index'))->with('status', 'Category updated.');
    }

    public function delete($id){

        $category = Category::findOrFail($id);
        $this->authorize('delete', $category);

        // The courses in a category point at it with a foreign key, so the
        // database refuses the delete. Counting them first turns that into a
        // sentence the admin can act on instead of a SQL error page.
        $courses = $category->courses()->count();

        if ($courses > 0) {
            return back()->with('error', sprintf(
                '%s still has %d %s. Move %s to another category first, then delete the category.',
                $category->name,
                $courses,
                Str::plural('course', $courses),
                $courses === 1 ? 'it' : 'them'
            ));
        }

        $category->delete();

        return back()->with('status', 'Category deleted.');
    }
}
