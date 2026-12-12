<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Support\ListSearch;
use Illuminate\Http\Request;

class CatController extends Controller
{
    public function index(Request $request)
    {
        $search = ListSearch::term($request);
        $query = Category::select('id', 'name')->orderByDesc('id');
        $cats = ListSearch::apply($query, $search, ['name'])->get();

        return view('admin.cats.index', compact('cats', 'search'));
    }

    public function create(){
        return view('admin.cats.create');
    }

    public function store(Request $request){
        $data = $request->validate([
            'name' => 'required|string|max:20',

        ]);
        Category::create($data);
        return redirect(route('admin.cats.index'));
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

        return redirect(route('admin.cats.index'));
    }

    public function delete($id){

        Category::findOrFail($id)->delete();

        return back();
    }
}
