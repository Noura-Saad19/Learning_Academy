<?php

namespace App\Http\Controllers\Trainer;

use App\Http\Controllers\Controller;
use App\Models\Coupon;
use App\Models\Course;
use App\Models\Trainer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * A trainer's own coupons.
 *
 * A trainer may offer a discount on their own courses, and the academy decides
 * whether it goes out: a trainer's coupon spends the trainer's share, and until
 * an admin approves it the code does nothing. Once approved it works on that
 * trainer's courses only - the rule itself lives in App\Services\Payments\ApplyCoupon,
 * which is the one place a code is checked.
 *
 * A coupon that has been approved cannot be edited. It may already have been
 * used, and a code whose terms change under a student who already paid it is not
 * a discount, it is a surprise. A trainer who wants different terms writes a new
 * coupon.
 */
class CouponController extends Controller
{
    public function index(Request $request)
    {
        $trainer = $request->user('trainer');

        return view('trainer.coupons.index', [
            'coupons' => Coupon::where('trainer_id', $trainer->id)
                // The uses that still count: a payment that was abandoned gives
                // its use back, so the trainer's count is the live one.
                ->withCount(['redemptions as live_uses_count' => function ($redemptions) {
                    $redemptions->live();
                }])
                ->orderByDesc('id')
                ->get(),
        ]);
    }

    public function create(Request $request)
    {
        return view('trainer.coupons.form', [
            'courses' => $this->courses($request->user('trainer')),
        ]);
    }

    public function store(Request $request)
    {
        $trainer = $request->user('trainer');
        $courses = $this->courses($trainer);

        $data = $request->validate([
            'code' => ['required', 'string', 'max:60', Rule::unique('coupons', 'code')],
            'type' => ['required', Rule::in(Coupon::TYPES)],
            'value' => ['required', 'integer', 'min:1', 'max:1000000'],
            'course_id' => ['nullable', 'integer', Rule::in($courses->pluck('id')->all())],
            'max_uses' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'expires_at' => ['nullable', 'date', 'after:today'],
        ], [
            'code.unique' => __('trainer.coupons.errors.code_taken'),
            'course_id.in' => __('trainer.coupons.errors.not_your_course'),
            'expires_at.after' => __('trainer.coupons.errors.expiry_past'),
        ]);

        // A percentage cannot exceed the fee itself. A code worth more than the
        // course is not a discount, it is the academy paying the student.
        if ($data['type'] === Coupon::TYPE_PERCENT && (int) $data['value'] > Coupon::MAX_PERCENT) {
            return back()->withInput()->withErrors([
                'value' => __('trainer.coupons.errors.percent_limit', ['max' => Coupon::MAX_PERCENT]),
            ]);
        }

        // A coupon for one of the trainer's courses must belong to the trainer:
        // checked again here, because the list the form offered is not the
        // authority on what was posted.
        if (! empty($data['course_id'])) {
            $course = Course::find($data['course_id']);

            if ($course === null || (int) $course->trainer_id !== (int) $trainer->id) {
                return back()->withErrors(['course_id' => __('trainer.coupons.errors.not_your_course')]);
            }
        }

        Coupon::create([
            'code' => Coupon::normalise($data['code']),
            'type' => $data['type'],
            'value' => (int) $data['value'],
            'course_id' => $data['course_id'] ?? null,
            'max_uses' => $data['max_uses'] ?? null,
            'expires_at' => $data['expires_at'] ?? null,
            'starts_at' => now(),
            'is_active' => true,
            'trainer_id' => $trainer->id,
            'approved_at' => null,
        ]);

        return redirect(route('trainer.coupons.index'))
            ->with('status', __('trainer.coupons.flash.created'));
    }

    /**
     * The courses this trainer may write a coupon for.
     */
    private function courses(Trainer $trainer)
    {
        return Course::where('trainer_id', $trainer->id)
            ->whereNull('archived_at')
            ->orderBy('name')
            ->get(['id', 'name']);
    }
}
