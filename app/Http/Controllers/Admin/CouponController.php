<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CouponRequest;
use App\Models\Coupon;
use App\Support\ListSort;
use App\Models\Course;
use App\Support\ListFilters;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/**
 * The codes the academy gives off a fee.
 *
 * A coupon is written here and nowhere else: what it takes off, which course it
 * is good for, how many times it may be used and in which window. A code that
 * has been used is stopped rather than deleted, so the money it took off stays
 * readable in the report beside the payments it discounted.
 */
class CouponController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', Coupon::class);

        $search = trim((string) $request->query('q', ''));
        $status = ListFilters::value($request, 'status', ['on', 'stopped']);

        // The columns an admin can put the list in order by. The state column
        // is not one: it is a label worked out from the window and the switch,
        // not something the table stores and can order by.
        $sortColumns = [
            'code' => 'coupons.code',
            'value' => 'coupons.value',
            'course' => Course::select('name')->whereColumn('courses.id', 'coupons.course_id'),
            'uses' => 'live_uses_count',
            'expires' => 'coupons.expires_at',
        ];

        $sort = ListSort::key($request, $sortColumns);
        $dir = ListSort::direction($request, $sort);

        $query = Coupon::query()
            // The course name and the uses that still count come with the page
            // rather than one query per row.
            ->with(['course:id,name', 'trainer:id,name'])
            ->withCount(['redemptions as live_uses_count' => function ($redemptions) {
                $redemptions->live();
            }]);

        // The newest code first is the list's own order; a column the admin
        // asked for replaces it, with the id keeping the pages steady.
        if ($sort !== '') {
            $query = ListSort::apply($query, $sortColumns, $sort, $dir);
            $query->orderBy('coupons.id');
        } else {
            $query->orderByDesc('id');
        }

        if ($search !== '') {
            $query->where('code', 'like', '%'.Coupon::normalise($search).'%');
        }

        if ($status === 'on') {
            $query->where('is_active', true);
        }

        if ($status === 'stopped') {
            $query->where('is_active', false);
        }

        return view('admin.coupons.index', [
            'coupons' => $query->paginate(20)->withQueryString(),
            // A trainer's code waits here until an admin reads it: it spends the
            // academy's money on the trainer's terms, so it is the academy's
            // answer to give.
            'pending' => Coupon::whereNotNull('trainer_id')
                ->whereNull('approved_at')
                ->whereNull('refusal_reason')
                ->with(['trainer:id,name', 'course:id,name'])
                ->orderBy('id')
                ->get(),
            'search' => $search,
            'status' => $status,
            'sort' => $sort,
            'dir' => $dir,
            'sortColumns' => [
                'code' => __('admin.coupons.th_code'),
                'value' => __('admin.coupons.th_value'),
                'course' => __('admin.coupons.th_course'),
                'uses' => __('admin.coupons.th_uses'),
                'expires' => __('admin.coupons.th_window'),
            ],
            'filters' => [
                [
                    'name' => 'status',
                    'label' => __('admin.coupons.th_state'),
                    'all' => __('admin.coupons.all_states'),
                    'value' => $status,
                    'options' => [
                        'on' => __('admin.coupons.states.live'),
                        'stopped' => __('admin.coupons.states.stopped'),
                    ],
                ],
            ],
        ]);
    }

    public function create()
    {
        $this->authorize('create', Coupon::class);

        return view('admin.coupons.create', [
            'courses' => Course::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(CouponRequest $request)
    {
        $this->authorize('create', Coupon::class);

        $data = $request->validated();

        Coupon::create([
            'code' => $data['code'],
            'type' => $data['type'],
            'value' => (int) $data['value'],
            'course_id' => $data['course_id'] ?? null,
            'max_uses' => $data['max_uses'] ?? null,
            // A window is written as a date, and a date is a whole day: a code
            // that ends on the 20th works until the end of the 20th, and one
            // that starts on the 20th works from its first minute.
            'starts_at' => $this->dayStart($data['starts_at'] ?? null),
            'expires_at' => $this->dayEnd($data['expires_at'] ?? null),
            'is_active' => (bool) $data['is_active'],
            'created_by' => optional(auth('admin')->user())->id,
        ]);

        return redirect(route('admin.coupons.index'))
            ->with('status', __('admin.coupons.saved', ['code' => $data['code']]));
    }

    /**
     * Let a trainer's code out. It works on that trainer's own courses from the
     * moment this is pressed, and it can no longer be edited: a code whose terms
     * change under a student who already used it is not a discount.
     */
    public function approve($id)
    {
        $coupon = $this->trainerCoupon($id);

        $coupon->approved_at = Carbon::now();
        $coupon->refusal_reason = null;
        $coupon->save();

        return back()->with('status', __('admin.coupons.approved', ['code' => $coupon->code]));
    }

    /**
     * Say no to a trainer's code, and say why. The reason is required and the
     * trainer reads it on their own list, so a refusal is an answer rather than
     * a code that never worked.
     */
    public function refuse(Request $request, $id)
    {
        $coupon = $this->trainerCoupon($id);

        if ($coupon->approved_at !== null) {
            return back()->withErrors([
                'coupon' => __('admin.coupons.approved_cannot_refuse', ['code' => $coupon->code]),
            ]);
        }

        $request->validate([
            'reason' => ['required', 'string', 'max:500'],
        ], [
            'reason.required' => __('admin.coupons.reason_required'),
        ]);

        $coupon->refusal_reason = $request->input('reason');
        $coupon->save();

        return back()->with('status', __('admin.coupons.refused', ['code' => $coupon->code]));
    }

    /**
     * A trainer's coupon by id, for the two answers above. The academy's own
     * codes are not approved or refused: there is nobody to ask.
     */
    private function trainerCoupon($id): Coupon
    {
        $coupon = Coupon::find($id);

        if ($coupon === null || ! $coupon->isTrainerOwned()) {
            abort(404);
        }

        $this->authorize('update', $coupon);

        return $coupon;
    }

    /**
     * Stop a code, or start it again. Stopping is what a used code gets instead
     * of deletion, so its uses and the money they took off stay readable.
     */
    public function toggle($id)
    {
        $coupon = Coupon::find($id);

        if ($coupon === null) {
            abort(404);
        }

        $this->authorize('update', $coupon);

        $coupon->is_active = ! $coupon->is_active;
        $coupon->save();

        return back()->with('status', $coupon->is_active
            ? __('admin.coupons.started', ['code' => $coupon->code])
            : __('admin.coupons.stopped', ['code' => $coupon->code]));
    }

    /**
     * Delete a code nobody used. A code with uses on it is stopped instead:
     * deleting it would take the discount off payments that were already
     * settled, and the report would stop adding up.
     */
    public function delete($id)
    {
        $coupon = Coupon::find($id);

        if ($coupon === null) {
            abort(404);
        }

        $this->authorize('delete', $coupon);

        if ($coupon->redemptions()->exists()) {
            return back()->withErrors([
                'coupon' => __('admin.coupons.in_use', ['code' => $coupon->code]),
            ]);
        }

        $coupon->delete();

        return back()->with('status', __('admin.coupons.deleted', ['code' => $coupon->code]));
    }

    private function dayStart(?string $date): ?Carbon
    {
        return $date === null || $date === '' ? null : Carbon::parse($date)->startOfDay();
    }

    private function dayEnd(?string $date): ?Carbon
    {
        return $date === null || $date === '' ? null : Carbon::parse($date)->endOfDay();
    }
}
