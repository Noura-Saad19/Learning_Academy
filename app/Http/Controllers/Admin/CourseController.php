<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Course;
use App\Models\Trainer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class CourseController extends Controller
{
    public function index()
    {
        // the row links to the public course page, which needs the category it
        // sits in, so the list has to select it as well. Archived courses stay
        // in this list, marked as such, because archiving is not deleting.
        $data['courses'] = Course::select('id', 'name', 'price', 'img', 'category_id', 'archived_at')
            ->orderBy('id', 'DESC')->get();
        return view('admin.courses.index')->with($data);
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
        $course = Course::findOrFail($id);

        // The enrolment rows are the history of who asked for this course and
        // what they were told, so the foreign key refuses the delete and the
        // page says why instead of showing the database error. Archiving is the
        // way to take a course like this off the site.
        $students = DB::table('course_student')->where('course_id', $course->id)->count();

        if ($students > 0) {
            return back()->with('error', sprintf(
                '%s has %d %s enrolled or waiting for an answer, so the course cannot be deleted. '
                .'Archive it instead: it leaves the public site and keeps its enrolment history.',
                $course->name,
                $students,
                Str::plural('student', $students)
            ));
        }

        $this->deletePhoto($course->img);
        $course->delete();

        return back()->with('status', 'Course deleted.');
    }

    /**
     * Take a course off the public site. Everything about it stays on record,
     * and unarchive puts it back, so this is the answer for a course that
     * cannot be deleted because it has enrolments.
     */
    public function archive($id)
    {
        $course = Course::findOrFail($id);
        $course->archive();

        return back()->with('status', $course->name.' is archived. It is off the public site and no longer takes new requests; its history is still here.');
    }

    public function unarchive($id)
    {
        $course = Course::findOrFail($id);
        $course->unarchive();

        return back()->with('status', $course->name.' is back on the public site.');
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
