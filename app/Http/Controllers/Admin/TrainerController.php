<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Trainer;
use App\Support\ListSearch;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;

class TrainerController extends Controller
{
    public function index(Request $request)
    {
        $search = ListSearch::term($request);
        $query = Trainer::select('id', 'name', 'phone', 'speciality', 'img')->orderByDesc('id');
        $trainers = ListSearch::apply($query, $search, ['name', 'phone', 'speciality'])->get();

        return view('admin.trainers.index', compact('trainers', 'search'));
    }

    public function create()
    {
        return view('admin.trainers.create');
    }

    public function store(Request $request)
    {
       $data = $request->validate([
            'name' => 'required|string|max:50',
            'phone' => 'nullable|string|max:20',
            'speciality' => 'required|string|max:50',
            'img' => 'required|image|mimes:jpg,jpeg,png',
        ], [], [
            'img' => 'image',
        ]);

        if($request->hasfile('img'))
        {
            $file = $request->file('img');
            $extension = $file->getClientOriginalExtension();
            $filename = time().'.'.$extension;
            $file->move(public_path('uploads/trainers'), $filename);
            $data['img'] = $filename;
        }

        Trainer::create($data);
        return redirect(route('admin.trainers.index'));
    }

    public function edit($id)
    {

        $data['trainers'] = Trainer::findOrFail($id);
        return view('admin.trainers.edit')->with($data);

    }

    public function update(Request $request)
    {

        $data = $request->validate([
            'name' => 'required|string|max:50',
            'phone' => 'nullable|string|max:20',
            'speciality' => 'required|string|max:50',
            'img' => 'nullable|image|mimes:jpg,jpeg,png',

        ], [], [
            'img' => 'image',
        ]);

        $record = Trainer::findOrFail($request->id);
        $old_Name = $record->img;

        if ($request->hasFile('img')) {
            // The photo to remove is the one on the record, not the upload.
            $this->deletePhoto($old_Name);

            $file = $request->file('img');
            $extension = $file->getClientOriginalExtension();
            $filename = time().'.'.$extension;
            $file->move(public_path('uploads/trainers'), $filename);
            $data['img'] = $filename;

        } else {
            $data['img'] = $old_Name;
        }


        Trainer::findOrFail($request->id)->update($data);

        return  redirect(route('admin.trainers.index'));
    }

    public function delete($id)
    {
        $record = Trainer::findOrFail($id);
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
        $path = public_path('uploads/trainers/'.$name);

        if ($name && File::exists($path)) {
            File::delete($path);
        }
    }
}
