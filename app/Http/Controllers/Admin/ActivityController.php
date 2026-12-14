<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditEntry;
use App\Support\AuditDisplay;
use App\Support\ListFilters;
use App\Support\ListPage;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/**
 * The dashboard's record of what has been done in it.
 *
 * Read-only, and there is no second action on this controller: no route here
 * writes, changes or removes an entry, which is what makes the page an account
 * of what happened rather than another screen the record can be edited on.
 *
 * The filters are the four questions somebody actually asks of a log: who did
 * it, what kind of thing was it, when was it, and what does this one record's
 * history say. Each one is checked here before it reaches the query, so a value
 * the page does not offer is ignored instead of being passed through.
 */
class ActivityController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', AuditEntry::class);

        // Who. The names offered are the ones the log really holds, so the
        // filter can never offer an admin who has done nothing, and an admin
        // whose account was deleted is still readable by the name kept in the
        // entry.
        $admins = AuditEntry::query()
            ->whereNotNull('admin_id')
            ->select('admin_id', 'admin_name')
            ->distinct()
            ->orderBy('admin_name')
            ->get()
            ->pluck('admin_name', 'admin_id')
            ->all();

        $admin = ListFilters::value($request, 'admin', array_keys($admins));

        // What kind of change. Offered from the log itself, so a new action
        // appears in the filter the first time it is recorded.
        $actions = AuditEntry::query()->distinct()->orderBy('action')->pluck('action')->all();

        $action = ListFilters::value($request, 'action', $actions);

        // One subject: a student, a course, a category. Reached from a row on
        // the page, so the type is checked against the list the log groups by
        // and the id has to be a real one.
        $subjectType = ListFilters::value($request, 'subject_type', AuditEntry::SUBJECT_TYPES);
        $subjectId = $this->id($request->query('subject_id'));

        if ($subjectId === null) {
            $subjectType = '';
        }

        // A period. Each end is optional, so "everything since the first of the
        // month" and "everything up to yesterday" are the same two inputs.
        $from = $this->day($request->query('from'));
        $to = $this->day($request->query('to'));

        $query = AuditEntry::query()->orderByDesc('created_at')->orderByDesc('id');

        $query = ListFilters::equals($query, 'admin_id', $admin);
        $query = ListFilters::equals($query, 'action', $action);

        if ($subjectType !== '' && $subjectId !== null) {
            $query->forSubject($subjectType, $subjectId);
        }

        if ($from !== null) {
            $query->where('created_at', '>=', $from->copy()->startOfDay());
        }

        if ($to !== null) {
            $query->where('created_at', '<=', $to->copy()->endOfDay());
        }

        $entries = $query->paginate(ListPage::SIZE)->withQueryString();

        return view('admin.activity.index', [
            'entries' => $entries,
            'filters' => [
                [
                    'name' => 'admin',
                'search' => route('admin.search.admins'),
                    'label' => __('admin.activity.who'),
                    'all' => __('admin.activity.any_admin'),
                    'value' => $admin,
                    'options' => $admins,
                ],
                [
                    'name' => 'action',
                    'label' => __('admin.activity.kind'),
                    'all' => __('admin.activity.any_kind'),
                    'value' => $action,
                    'options' => $this->actionOptions($actions),
                ],
            ],
            'from' => $from,
            'to' => $to,
            'subjectType' => $subjectType,
            'subjectId' => $subjectId,
            'subjectName' => $this->subjectName($subjectType, $subjectId, $entries->first()),
            'carried' => array_filter([
                'admin' => $admin,
                'action' => $action,
                'from' => $from === null ? null : $from->toDateString(),
                'to' => $to === null ? null : $to->toDateString(),
                'subject_type' => $subjectType,
                'subject_id' => $subjectId,
            ], fn ($value) => $value !== null && $value !== ''),
            'filtered' => $admin !== '' || $action !== '' || $from !== null || $to !== null || $subjectId !== null,
        ]);
    }

    /**
     * The action filter's answers, named.
     *
     * @param  array<int, string>  $actions
     * @return array<string, string>
     */
    private function actionOptions(array $actions): array
    {
        $options = [];

        foreach ($actions as $action) {
            $options[$action] = AuditDisplay::action($action);
        }

        return $options;
    }

    /**
     * What the subject filter is showing, in words, for the line that says
     * which record's history this is.
     *
     * The newest entry that matches carries the name as it was written, which
     * is the name the record had when the change happened.
     */
    private function subjectName(string $type, ?int $id, ?AuditEntry $entry): ?string
    {
        if ($type === '' || $id === null) {
            return null;
        }

        if ($entry !== null && $entry->subject_label !== null) {
            return $entry->subject_label;
        }

        return AuditDisplay::subject(new AuditEntry(['subject_type' => $type, 'subject_id' => $id]));
    }

    /**
     * A positive id from the address bar, or null.
     *
     * @param  mixed  $value
     */
    private function id($value): ?int
    {
        if (! is_string($value) || ! ctype_digit($value)) {
            return null;
        }

        $id = (int) $value;

        return $id > 0 ? $id : null;
    }

    /**
     * A day from the address bar, or null. Anything that is not a real
     * yyyy-mm-dd date is ignored rather than passed into the query.
     *
     * @param  mixed  $value
     */
    private function day($value): ?Carbon
    {
        if (! is_string($value) || ! preg_match('/^[0-9]{4}-[0-9]{2}-[0-9]{2}$/', $value)) {
            return null;
        }

        [$year, $month, $day] = array_map('intval', explode('-', $value));

        if (! checkdate($month, $day, $year)) {
            return null;
        }

        return Carbon::create($year, $month, $day)->startOfDay();
    }
}
