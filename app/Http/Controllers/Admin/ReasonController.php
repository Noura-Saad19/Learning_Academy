<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ReasonRequest;
use App\Models\RejectionReason;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * The reasons an enrolment request can be refused for.
 *
 * They are rows rather than strings in the code, in both languages and in the
 * order the academy wants them offered. Deleting one soft-deletes it: it stops
 * being offered, and every decision that already points at it still resolves.
 * Changing or deleting one never changes what a student was told, because the
 * enrolment keeps its own snapshot of the words used that day.
 */
class ReasonController extends Controller
{
    public function index()
    {
        $data['reasons'] = RejectionReason::ordered()->get();
        $data['deleted'] = RejectionReason::onlyTrashed()->orderByDesc('deleted_at')->get();

        return view('admin.reasons.index')->with($data);
    }

    public function store(ReasonRequest $request)
    {
        $data = $request->validated();

        RejectionReason::create([
            'text_en' => $data['text_en'],
            'text_ar' => $data['text_ar'],
            'position' => RejectionReason::nextPosition(),
        ]);

        return redirect(route('admin.reasons.index'))->with('status', __('admin.reasons.created'));
    }

    public function edit($id)
    {
        $data['reason'] = RejectionReason::findOrFail($id);

        return view('admin.reasons.edit')->with($data);
    }

    public function update(ReasonRequest $request, $id)
    {
        $reason = RejectionReason::findOrFail($id);
        $reason->update($request->validated());

        return redirect(route('admin.reasons.index'))->with('status', __('admin.reasons.updated'));
    }

    /**
     * Taking a reason out of the list. A row an enrolment already points at is
     * kept, marked deleted, so nothing that was recorded loses its reference.
     */
    public function delete($id)
    {
        $reason = RejectionReason::findOrFail($id);
        $reason->delete();

        return redirect(route('admin.reasons.index'))->with('status', __('admin.reasons.deleted'));
    }

    /**
     * One step up or down the list. Only the two rows that swap change, so the
     * rest of the order is left exactly as the admin set it.
     */
    public function move(Request $request, $id)
    {
        $direction = $request->validate(['direction' => ['required', 'in:up,down']])['direction'];

        DB::transaction(function () use ($id, $direction) {
            $reasons = RejectionReason::ordered()->lockForUpdate()->get();
            $index = $reasons->search(fn ($reason) => (string) $reason->id === (string) $id);
            abort_if($index === false, 404);
            $neighbor = $index + ($direction === 'up' ? -1 : 1);
            if (! $reasons->has($neighbor)) {
                return;
            }

            // Reassign positions from the ordered list, including any ties
            // left by simultaneous additions.
            $ordered = $reasons->all();
            [$ordered[$index], $ordered[$neighbor]] = [$ordered[$neighbor], $ordered[$index]];
            foreach ($ordered as $position => $reason) {
                $reason->position = $position + 1;
                if ($reason->isDirty('position')) {
                    $reason->save();
                }
            }
        }, 3);

        return redirect(route('admin.reasons.index'));
    }
}
