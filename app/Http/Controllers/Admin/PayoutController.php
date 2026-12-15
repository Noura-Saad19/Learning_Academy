<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\Payout;
use App\Models\Trainer;
use App\Support\ListPage;
use App\Support\Money;
use App\Support\TrainerBalance;
use Illuminate\Http\Request;

/**
 * What the academy pays its trainers.
 *
 * The list is every trainer with what the academy owes them right now, worked
 * out from the payments and the payouts on each request. The trainer's own page
 * shows the pieces behind that number, the payments it came from, and the
 * history of what has already gone out.
 *
 * Recording a payout is the only thing this screen writes, and it writes one
 * row: the money that left. Paying more than the balance is allowed and warned
 * about, because the academy sometimes pays early or rounds up, and a form that
 * refuses would only push that payment outside the record. A balance that ends
 * up negative is the honest result, and it carries forward.
 */
class PayoutController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', Payment::class);

        $search = trim((string) $request->query('q', ''));

        $trainers = Trainer::query()
            ->select('id', 'name', 'speciality')
            ->when($search !== '', function ($query) use ($search) {
                $query->where('name', 'like', '%'.$search.'%');
            })
            ->orderBy('name')
            ->paginate(ListPage::SIZE)
            ->withQueryString();

        // The balance of the trainers on this page, asked for the way the
        // trainer's own page asks: from the rows, every time.
        $balances = [];

        foreach ($trainers as $trainer) {
            $balances[$trainer->id] = TrainerBalance::summary($trainer);
        }

        return view('admin.payouts.index', [
            'trainers' => $trainers,
            'balances' => $balances,
            'search' => $search,
        ]);
    }

    public function show(Trainer $trainer)
    {
        $this->authorize('viewAny', Payment::class);

        return view('admin.payouts.show', [
            'trainer' => $trainer,
            'summary' => TrainerBalance::summary($trainer),
            'payments' => TrainerBalance::payments($trainer),
            'payouts' => Payout::where('trainer_id', $trainer->id)->orderByDesc('paid_at')->orderByDesc('id')->get(),
            'methods' => Payout::METHODS,
        ]);
    }

    public function store(Request $request, Trainer $trainer)
    {
        $this->authorize('viewAny', Payment::class);

        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01'],
            'paid_at' => ['required', 'date'],
            'method' => ['required', 'in:'.implode(',', array_keys(Payout::METHODS))],
            'reference' => ['nullable', 'string', 'max:255'],
            'note' => ['nullable', 'string', 'max:2000'],
        ]);

        $amount = (int) round(((float) $data['amount']) * 100);

        $payout = Payout::create([
            'trainer_id' => $trainer->id,
            'amount' => $amount,
            'paid_at' => $data['paid_at'],
            'method' => $data['method'],
            'reference' => $data['reference'] ?? null,
            'note' => $data['note'] ?? null,
            'recorded_by' => optional(auth('admin')->user())->id,
        ]);

        $summary = TrainerBalance::summary($trainer);

        $message = __('admin.payouts.recorded', [
            'amount' => Money::minor($amount),
            'name' => $trainer->name,
            'balance' => Money::minor($summary['balance']),
        ]);

        if ($summary['balance'] < 0) {
            // Recorded, and said out loud: the balance is now negative and the
            // next payout carries it.
            return redirect()
                ->route('admin.payouts.show', $trainer->id)
                ->with('status', $message)
                ->with('warning', __('admin.payouts.over_balance', ['balance' => Money::minor(abs($summary['balance']))]));
        }

        return redirect()->route('admin.payouts.show', $trainer->id)->with('status', $message);
    }
}
