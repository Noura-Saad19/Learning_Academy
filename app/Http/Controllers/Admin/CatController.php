<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CategoryRequest;
use App\Models\Category;
use App\Support\ListFilters;
use App\Support\ListSearch;
use App\Support\ListPage;
use Illuminate\Http\Request;

class CatController extends Controller
{
    /**
     * The list, and the two forms that used to be pages of their own.
     *
     * A category is one word, so creating or renaming one does not deserve a
     * screen: the list carries a modal for each, and the create and edit
     * addresses open this same page with the right one already up. That keeps
     * a bookmark or a link from an old screen working while the list stays the
     * one place a category is written.
     */
    public function index(Request $request)
    {
        return view('admin.cats.index', $this->listing($request));
    }

    /**
     * The data the list needs, whether it is being shown on its own or with a
     * form open over it.
     *
     * @return array<string, mixed>
     */
    private function listing(Request $request): array
    {
        $this->authorize('viewAny', Category::class);

        $search = ListSearch::term($request);

        // Whether the category has courses on it. A category with none is the
        // one that can be deleted, so this is how an admin finds it.
        $courses = ListFilters::value($request, 'courses', ['with', 'without']);

        $query = Category::select('id', 'name', 'name_ar')->withCount('courses')->orderByDesc('id');

        if ($courses === 'with') {
            $query->has('courses');
        } elseif ($courses === 'without') {
            $query->doesntHave('courses');
        }

        $cats = ListSearch::apply($query, $search, ['name', 'name_ar'])->paginate(ListPage::SIZE)->withQueryString();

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

        return compact('cats', 'search', 'filters');
    }

    public function create(Request $request)
    {
        $this->authorize('create', Category::class);

        return view('admin.cats.index', $this->listing($request) + ['openModal' => 'create']);
    }

    public function store(CategoryRequest $request){
        $this->authorize('create', Category::class);

        Category::create($request->validated());
        return redirect(route('admin.cats.index'))->with('status', __('admin.flash.cats.created'));
    }
    public function edit(Request $request, $id)
    {
        $cat = Category::findOrFail($id);
        $this->authorize('update', $cat);

        return view('admin.cats.index', $this->listing($request) + [
            'openModal' => 'edit',
            'editing' => $cat,
        ]);
    }

    public function update(CategoryRequest $request){

        $category = Category::findOrFail($request->id);
        $this->authorize('update', $category);

        $category->update($request->validated());

        return redirect(route('admin.cats.index'))->with('status', __('admin.flash.cats.updated'));
    }

    public function delete($id){

        $category = Category::findOrFail($id);
        $this->authorize('delete', $category);

        // The courses in a category point at it with a foreign key, so the
        // database refuses the delete. Counting them first turns that into a
        // sentence the admin can act on instead of a SQL error page.
        $courses = $category->courses()->count();

        if ($courses > 0) {
            return back()->with('error', trans_choice('admin.flash.cats.delete_blocked', $courses, [
                'name' => $category->name,
                'count' => $courses,
            ]));
        }

        $category->delete();

        return back()->with('status', __('admin.flash.cats.deleted'));
    }
}
