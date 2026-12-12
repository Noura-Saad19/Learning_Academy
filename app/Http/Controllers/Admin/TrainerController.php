<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Trainer;
use App\Support\ListFilters;
use App\Support\ListSearch;
use App\Support\PhotoUpload;
use App\Support\ListPage;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class TrainerController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', Trainer::class);

        $search = ListSearch::term($request);

        // The specialities the table really holds, so the filter offers answers
        // that exist.
        $specialities = ListFilters::distinct('trainers', 'speciality');
        $speciality = ListFilters::value($request, 'speciality', array_keys($specialities));

        $query = Trainer::select('id', 'name', 'phone', 'speciality', 'img')->orderByDesc('id');
        $query = ListFilters::equals($query, 'speciality', $speciality);
        $trainers = ListSearch::apply($query, $search, ['name', 'phone', 'speciality'])
            ->paginate(ListPage::SIZE)->withQueryString();

        $filters = [
            [
                'name' => 'speciality',
                'label' => __('admin.trainers.speciality'),
                'all' => __('common.filter.all_specialities'),
                'value' => $speciality,
                'options' => $specialities,
            ],
        ];

        return view('admin.trainers.index', compact('trainers', 'search', 'filters'));
    }

    public function create()
    {
        $this->authorize('create', Trainer::class);

        return view('admin.trainers.create');
    }

    public function store(Request $request)
    {
        $this->authorize('create', Trainer::class);

        $data = $request->validate([
            'name' => 'required|string|max:50',
            'phone' => 'nullable|string|max:20',
            'speciality' => 'required|string|max:50',
            'img' => 'required|image|mimes:jpg,jpeg,png',
        ]);

        $photo = null;

        if ($request->hasFile('img')) {
            $photo = PhotoUpload::store($request->file('img'), 'trainers');
            $data['img'] = $photo;
        }

        try {
            Trainer::create($data);
        } catch (\Throwable $exception) {
            PhotoUpload::delete($photo, 'trainers');

            throw $exception;
        }

        return redirect(route('admin.trainers.index'))->with('status', 'Trainer created.');
    }

    public function edit($id)
    {
        $data['trainers'] = Trainer::findOrFail($id);
        $this->authorize('update', $data['trainers']);

        return view('admin.trainers.edit')->with($data);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:50',
            'phone' => 'nullable|string|max:20',
            'speciality' => 'required|string|max:50',
            'img' => 'nullable|image|mimes:jpg,jpeg,png',

        ]);

        $record = Trainer::findOrFail($request->id);
        $this->authorize('update', $record);

        $oldPhoto = $record->img;
        $newPhoto = null;

        if ($request->hasFile('img')) {
            $newPhoto = PhotoUpload::store($request->file('img'), 'trainers');
            $data['img'] = $newPhoto;
        } else {
            $data['img'] = $oldPhoto;
        }

        try {
            $record->update($data);
        } catch (\Throwable $exception) {
            PhotoUpload::delete($newPhoto, 'trainers');

            throw $exception;
        }

        // The photo the record used to point at goes only after the record has
        // stopped pointing at it.
        if ($newPhoto !== null) {
            PhotoUpload::delete($oldPhoto, 'trainers');
        }

        return redirect(route('admin.trainers.index'))->with('status', 'Trainer updated.');
    }

    public function delete($id)
    {
        $record = Trainer::findOrFail($id);
        $this->authorize('delete', $record);

        // Their courses belong to someone; the foreign key refuses the delete
        // and the page says how many are in the way instead of showing SQL.
        $courses = $record->courses()->count();

        if ($courses > 0) {
            return back()->with('error', sprintf(
                '%s still teaches %d %s. Move %s to another trainer first, then delete the trainer.',
                $record->name,
                $courses,
                Str::plural('course', $courses),
                $courses === 1 ? 'it' : 'them'
            ));
        }

        $record->delete();
        PhotoUpload::delete($record->img, 'trainers');

        return back()->with('status', 'Trainer deleted.');
    }
}
