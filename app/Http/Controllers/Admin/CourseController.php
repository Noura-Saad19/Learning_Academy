<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Course;
use App\Models\Trainer;
use App\Support\ListSearch;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;

class CourseController extends Controller
{
    public function index(Request $request)
    {
        $search = ListSearch::term($request);
        $query = Course::select('id', 'name', 'price', 'img', 'category_id')->orderByDesc('id');
        $courses = ListSearch::apply($query, $search, ['name'])->get();

        return view('admin.courses.index', compact('courses', 'search'));
    }

    public function create()
    {
        $data['cats']=Category::select('id','name')->get();
        $data['trainers']=Trainer::select('id','name')->get();
        return view('admin.courses.create')->with($data);
    }

    public function store(Request $request)
    {
        $data= $request->validate([
            'name' => 'required|string|max:50',
            'price' => 'required|string|max:20',
            'small_desc' => 'required|string|max:191',
            'desc' => 'required|string',
            'category_id' => 'required|exists:categories,id',
            'trainer_id' => 'required|exists:trainers,id',
            'img' => 'required|image|mimes:jpg,jpeg,png',
        ], [], [
            'small_desc' => 'small description',
            'desc' => 'description',
            'category_id' => 'category',
            'trainer_id' => 'trainer',
            'img' => 'image',
        ]);


        if($request->hasfile('img'))
        {
            $file = $request->file('img');
            $extension = $file->getClientOriginalExtension();
            $filename = time().'.'.$extension;
            $file->move(public_path('uploads/Courses'), $filename);
            $data['img'] = $filename;
        }

        Course::create($data);

        return redirect(route('admin.courses.index'));
    }

    public function edit($id)
    {
        $data['cats']=Category::select('id','name')->get();
        $data['trainers']=Trainer::select('id','name')->get();
        $data['courses'] = Course::findOrFail($id);
        return view('admin.courses.edit')->with($data);

    }

    public function update(Request $request)
    {

        $data = $request->validate([
            'name' => 'required|string|max:50',
            'price' => 'required|string|max:20',
            'small_desc' => 'required|string|max:191',
            'desc' => 'required|string',
            'category_id' => 'required|exists:categories,id',
            'trainer_id' => 'required|exists:trainers,id',
            'img' => 'nullable|image|mimes:jpg,jpeg,png',

        ], [], [
            'small_desc' => 'small description',
            'desc' => 'description',
            'category_id' => 'category',
            'trainer_id' => 'trainer',
            'img' => 'image',
        ]);
        $record = Course::findOrFail($request->id);
        $old_Name = $record->img;

        if ($request->hasFile('img')) {
            // The photo to remove is the one on the record, not the upload.
            $this->deletePhoto($old_Name);

            $file = $request->file('img');
            $extension = $file->getClientOriginalExtension();
            $filename = time().'.'.$extension;
            $file->move(public_path('uploads/Courses'), $filename);
            $data['img'] = $filename;

        } else {
            $data['img'] = $old_Name;
        }
        Course::findOrFail($request->id)->update($data);

        return redirect(route('admin.courses.index'));
    }

    public function delete($id)
    {
        $record = Course::findOrFail($id);
        $this->deletePhoto($record->img);
        $record->delete();

        return back();
    }

    /**
     * Remove a photo from the public upload directory. A record can carry the
     * name of a file that is not there, so a missing file is not an error.
     */
    private function deletePhoto(?string $name): void
    {
        $path = public_path('uploads/Courses/'.$name);

        if ($name && File::exists($path)) {
            File::delete($path);
        }
    }
}
