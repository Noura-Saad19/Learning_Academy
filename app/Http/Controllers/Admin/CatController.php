<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CatController extends Controller
{
    public function index(){
        $data['cats']=Category::select('id','name')->orderBy('id','DESC')->get();
        return view('admin.cats.index')->with($data);
    }

    public function create(){
        return view('admin.cats.create');
    }

    public function store(Request $request){
        $data = $request->validate([
            'name' => 'required|string|max:20',

        ]);
        Category::create($data);
        return redirect(route('admin.cats.index'))->with('status', 'Category created.');
    }
    public function edit($id){

        $data['cat']= Category::findOrFail($id);
        return view('admin.cats.edit')->with($data);

    }

    public function update(Request $request){

        $data = $request->validate([
            'name' => 'required|string|max:20',

        ]);
        Category::findOrFail($request->id)->update($data);

        return redirect(route('admin.cats.index'))->with('status', 'Category updated.');
    }

    public function delete($id){

        $category = Category::findOrFail($id);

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
