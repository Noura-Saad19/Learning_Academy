<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Services\AuditLog;
use Illuminate\Http\Request;

/**
 * What the academy takes from a course, and what a price may be.
 *
 * The rate lives on the category, because that is how the academy thinks about
 * it: web development is worth one rate, design another. The range lives there
 * too, and it is the answer to a trainer setting their own price - a price below
 * the floor would leave the academy with nothing and a price above the ceiling
 * would sell places the academy cannot deliver.
 *
 * Nothing here touches an existing payment: the rate and the split were written
 * on the payment row when the request was made, so a change here reaches only
 * the requests made after it.
 */
class CommissionController extends Controller
{
    public function update($id, Request $request)
    {
        $this->authorize('viewAny', Category::class);

        $category = Category::findOrFail($id);

        $data = $request->validate([
            'commission_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'min_price' => ['nullable', 'integer', 'min:0', 'max:'.\App\Models\Course::PRICE_MAX],
            'max_price' => ['nullable', 'integer', 'min:0', 'max:'.\App\Models\Course::PRICE_MAX],
        ], [
            'commission_rate.required' => __('admin.commission.rate_invalid'),
            'commission_rate.numeric' => __('admin.commission.rate_invalid'),
            'commission_rate.max' => __('admin.commission.rate_invalid'),
            'min_price.integer' => __('admin.commission.range_invalid'),
            'max_price.integer' => __('admin.commission.range_invalid'),
        ]);

        // A range the wrong way round would refuse every price, so it is refused
        // here instead of being saved and discovered later by a trainer.
        if ($data['min_price'] !== null && $data['max_price'] !== null
            && (int) $data['min_price'] > (int) $data['max_price']) {
            return back()->withErrors(['max_price' => __('admin.commission.range_reversed')]);
        }

        $old = [
            'commission_rate' => (float) $category->commission_rate,
            'min_price' => $category->min_price,
            'max_price' => $category->max_price,
        ];

        $category->forceFill([
            'commission_rate' => round((float) $data['commission_rate'], 2),
            'min_price' => $data['min_price'] === null ? null : (int) $data['min_price'],
            'max_price' => $data['max_price'] === null ? null : (int) $data['max_price'],
        ])->save();

        app(AuditLog::class)->record('commission_updated', 'category', $category->getKey(), $category->name, [
            'commission_rate' => ['old' => $old['commission_rate'].'%', 'new' => $category->commission_rate.'%'],
            'min_price' => ['old' => $old['min_price'], 'new' => $category->min_price],
            'max_price' => ['old' => $old['max_price'], 'new' => $category->max_price],
        ]);

        return back()->with('status', __('admin.commission.saved', ['name' => $category->name]));
    }
}
