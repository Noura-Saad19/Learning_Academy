<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Certificate;
use App\Support\Csv;
use App\Support\ListFilters;
use App\Support\ListPage;
use Illuminate\Http\Request;

/**
 * Every certificate the academy has issued, in one list.
 *
 * Nothing is issued from here and nothing is withdrawn from here: a certificate
 * exists because a student finished a course, and it is written by the student's
 * own progress (App\Support\Certificates). This screen reads the roll, so an
 * admin can answer "who has one, for what, and when" without opening students
 * one at a time, and can take the roll away as a file.
 *
 * The withdrawn and superseded rows are here too, on purpose: a code that was
 * printed once must still answer honestly, and the list is where that answer is
 * checked.
 */
class CertificateController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', \App\Models\Student::class);

        $search = trim((string) $request->query('q', ''));
        $state = ListFilters::value($request, 'state', ['valid', 'withdrawn', 'superseded']);

        $query = $this->query($search, $state);

        return view('admin.certificates.index', [
            'certificates' => $query->paginate(ListPage::SIZE)->withQueryString(),
            'search' => $search,
            'state' => $state,
            'total' => Certificate::count(),
        ]);
    }

    public function export(Request $request)
    {
        $this->authorize('viewAny', \App\Models\Student::class);

        $search = trim((string) $request->query('q', ''));
        $state = ListFilters::value($request, 'state', ['valid', 'withdrawn', 'superseded']);

        $query = $this->query($search, $state);

        $rows = (function () use ($query) {
            foreach ($query->cursor() as $certificate) {
                yield [
                    $certificate->student_name,
                    $certificate->course_name,
                    $certificate->lessons_count,
                    $certificate->serial,
                    Csv::date($certificate->issued_at),
                    __('admin.certificates.state_'.$certificate->state()),
                ];
            }
        })();

        return Csv::download('certificates', [
            __('admin.exports.th_student'),
            __('admin.exports.th_course'),
            __('admin.exports.th_lessons'),
            __('admin.certificates.th_serial'),
            __('admin.exports.th_issued_at'),
            __('common.status_label'),
        ], $rows);
    }

    /**
     * The list and the file are the same rows, so they are asked for once.
     */
    private function query(string $search, string $state)
    {
        $query = Certificate::query()->orderByDesc('issued_at')->orderByDesc('id');

        if ($search !== '') {
            $query->where(function ($inner) use ($search) {
                $inner->where('student_name', 'like', '%'.$search.'%')
                    ->orWhere('course_name', 'like', '%'.$search.'%')
                    ->orWhere('serial', 'like', '%'.Certificate::normalise($search).'%');
            });
        }

        if ($state === Certificate::STATE_VALID) {
            $query->whereNull('withdrawn_at')->whereNull('superseded_at');
        } elseif ($state === Certificate::STATE_WITHDRAWN) {
            $query->whereNotNull('withdrawn_at');
        } elseif ($state === Certificate::STATE_SUPERSEDED) {
            $query->whereNotNull('superseded_at');
        }

        return $query;
    }
}
