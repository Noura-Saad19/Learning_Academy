<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Support\KpiReport;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/**
 * The one page the owner opens to see how the academy is doing.
 *
 * The page reads and nothing else. Every figure comes from
 * App\Support\KpiReport, which reads the records the site already keeps, and
 * the money comes from the revenue report itself, so this page and the revenue
 * page can never tell two different stories about the same period.
 */
class KpiController extends Controller
{
    public function index(Request $request)
    {
        // The page prints money, so it asks the same question the revenue page
        // asks: may this admin see it at all?
        $this->authorize('viewAny', Payment::class);

        $report = KpiReport::forRequest($request->query('from'), $request->query('to'));

        return view('admin.kpis.index', [
            'report' => $report,
            'moneyTotals' => $report->money(),
            'studentTotals' => $report->students(),
            'courses' => $report->courses(),
            'activity' => $report->activity(),
            // The shortcuts above the dates, worked out here so the view only
            // prints them. The same three periods the revenue page offers, so a
            // number here can be read against the report for the same period.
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
