<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Support\RevenueReport;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/**
 * What the academy earned.
 *
 * The page reads and nothing else: the numbers come from App\Support\RevenueReport,
 * which reads the payments table, so the report and a student's pay page can
 * never tell two different stories about the same money.
 */
class RevenueController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', Payment::class);

        $report = RevenueReport::forRequest($request->query('from'), $request->query('to'));

        return view('admin.revenue.index', [
            'report' => $report,
            'totals' => $report->totals(),
            'courses' => $report->byCourse(),
            'trainers' => $report->byTrainer(),
            // The shortcuts above the dates, worked out here so the view only
            // prints them.
            'presets' => $this->presets(),
        ]);
    }

    /**
     * The periods an admin asks for most: this month, last month, this year.
     *
     * @return array<int, array{key: string, label: string, from: string, to: string}>
     */
    private function presets(): array
    {
        $now = Carbon::now();

        return [
            [
                'key' => 'this_month',
                'label' => __('admin.revenue.this_month'),
                'from' => $now->copy()->startOfMonth()->format('Y-m-d'),
                'to' => $now->copy()->endOfMonth()->format('Y-m-d'),
            ],
            [
                'key' => 'last_month',
                'label' => __('admin.revenue.last_month'),
                'from' => $now->copy()->subMonthNoOverflow()->startOfMonth()->format('Y-m-d'),
                'to' => $now->copy()->subMonthNoOverflow()->endOfMonth()->format('Y-m-d'),
            ],
            [
                'key' => 'this_year',
                'label' => __('admin.revenue.this_year'),
                'from' => $now->copy()->startOfYear()->format('Y-m-d'),
                'to' => $now->copy()->endOfYear()->format('Y-m-d'),
            ],
        ];
    }
}
