<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\TrainerRequest;
use App\Models\Trainer;
use App\Models\TrainerPermission;
use App\Services\AuditLog;
use App\Support\ListFilters;
use App\Support\ListSearch;
use App\Support\ListSort;
use App\Support\PhotoUpload;
use App\Support\ListPage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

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

        $sortColumns = [
            'name' => 'trainers.name',
            'phone' => 'trainers.phone',
            'speciality' => 'trainers.speciality',
        ];

        $sort = ListSort::key($request, $sortColumns);
        $dir = ListSort::direction($request, $sort);

        $query = Trainer::select('id', 'name', 'phone', 'speciality', 'img');

        if ($sort !== '') {
            $query = ListSort::apply($query, $sortColumns, $sort, $dir);
            $query->orderBy('trainers.id');
        } else {
            $query->orderByDesc('id');
        }
        $query = ListFilters::equals($query, 'speciality', $speciality);
        $trainers = ListSearch::apply($query, $search, ['name', 'phone', 'speciality'])
            ->paginate(ListPage::SIZE)->withQueryString();

        $filters = [
            [
                'name' => 'speciality',
                'search' => route('admin.search.specialities'),
                'search_params' => 'from=trainers',
                'label' => __('admin.trainers.speciality'),
                'all' => __('common.filter.all_specialities'),
                'value' => $speciality,
                'options' => $specialities,
            ],
        ];

        $sortColumnsForView = [
            'name' => __('admin.trainers.name'),
            'phone' => __('admin.trainers.phone'),
            'speciality' => __('admin.trainers.speciality'),
        ];

        return view('admin.trainers.index', compact('trainers', 'search', 'filters', 'sort', 'dir'))
            ->with('sortColumns', $sortColumnsForView);
    }

    public function create()
    {
        $this->authorize('create', Trainer::class);

        return view('admin.trainers.create');
    }

    public function store(TrainerRequest $request)
    {
        $this->authorize('create', Trainer::class);

        $data = $request->validated();
        $canRemoveStudents = $this->canRemoveStudents($request);
        unset($data['can_remove_students']);

        $photo = null;

        if ($request->hasFile('img')) {
            $photo = PhotoUpload::store($request->file('img'), 'trainers');
            $data['img'] = $photo;
        }

        try {
            // The trainer and their one capability are saved together: a
            // trainer the form said may remove students is never left without
            // the grant because the second write failed.
            DB::transaction(function () use ($data, $canRemoveStudents) {
                $this->saveRemoveStudentAbility(Trainer::create($data), $canRemoveStudents);
            });
        } catch (\Throwable $exception) {
            PhotoUpload::delete($photo, 'trainers');

            throw $exception;
        }

        return redirect(route('admin.trainers.index'))->with('status', __('admin.flash.trainers.created'));
    }

    public function edit($id)
    {
        $data['trainers'] = Trainer::findOrFail($id);
        $this->authorize('update', $data['trainers']);

        // What the form's checkbox shows: the grant as it stands today.
        $data['canRemoveStudents'] = $data['trainers']->hasAbility(TrainerPermission::REMOVE_STUDENT);

        return view('admin.trainers.edit')->with($data);
    }

    public function update(TrainerRequest $request)
    {
        $data = $request->validated();
        $canRemoveStudents = $this->canRemoveStudents($request);
        unset($data['can_remove_students']);

        $record = Trainer::findOrFail($request->id);
        $this->authorize('update', $record);

        $oldPhoto = $record->img;
        $newPhoto = null;
        $cleared = false;

        if ($request->hasFile('img')) {
            // A new photo wins over the remove box: the admin chose a file,
            // which is the more specific thing to have done, and refusing it
            // after the browser has already sent it would be a puzzle.
            $newPhoto = PhotoUpload::store($request->file('img'), 'trainers');
            $data['img'] = $newPhoto;
        } elseif ($request->boolean('remove_img')) {
            $data['img'] = '';
            $cleared = true;
        } else {
            $data['img'] = $oldPhoto;
        }

        try {
            DB::transaction(function () use ($record, $data, $canRemoveStudents) {
                $record->update($data);
                $this->saveRemoveStudentAbility($record, $canRemoveStudents);
            });
        } catch (\Throwable $exception) {
            PhotoUpload::delete($newPhoto, 'trainers');

            throw $exception;
        }

        // The photo the record used to point at goes only after the record has
        // stopped pointing at it: replaced, or removed on request. Either way
        // the file goes with the column.
        if ($newPhoto !== null || $cleared) {
            PhotoUpload::delete($oldPhoto, 'trainers');
        }

        return redirect(route('admin.trainers.index'))->with('status', __('admin.flash.trainers.updated'));
    }

    public function delete($id)
    {
        $record = Trainer::findOrFail($id);
        $this->authorize('delete', $record);

        // Their courses belong to someone; the foreign key refuses the delete
        // and the page says how many are in the way instead of showing SQL.
        $courses = $record->courses()->count();

        if ($courses > 0) {
            return back()->with('error', trans_choice('admin.flash.trainers.delete_blocked', $courses, [
                'name' => $record->name,
                'count' => $courses,
            ]));
        }

        $record->delete();
        PhotoUpload::delete($record->img, 'trainers');

        return back()->with('status', __('admin.flash.trainers.deleted'));
    }

    /**
     * The checkbox on the trainer form. The form always posts it, with the
     * hidden field in front so an unticked box arrives as a plain "no" rather
     * than not arriving at all.
     */
    private function canRemoveStudents(Request $request): bool
    {
        return $request->boolean('can_remove_students');
    }

    /**
     * Save the one capability the trainer form carries: whether this trainer
     * may take a student off their own roster.
     *
     * The table behind it holds any ability by name, so the next capability
     * gets a checkbox and a line here instead of a new column and a migration.
     */
    private function saveRemoveStudentAbility(Trainer $trainer, bool $granted): void
    {
        $held = $trainer->hasAbility(TrainerPermission::REMOVE_STUDENT);

        if ($granted) {
            $trainer->grantAbility(TrainerPermission::REMOVE_STUDENT);
        } else {
            $trainer->revokeAbility(TrainerPermission::REMOVE_STUDENT);
        }

        // A capability is a row of its own, written and removed through the
        // relation, and the audit observer does not watch that model: the line
        // for it is written here, where the grant is made, and only when the
        // grant really changed.
        if ($held === $granted) {
            return;
        }

        app(AuditLog::class)->record(
            $granted ? 'permission_granted' : 'permission_revoked',
            'trainer',
            $trainer->getKey(),
            $trainer->name,
            ['remove_students' => ['old' => $held, 'new' => $granted]]
        );
    }
}
