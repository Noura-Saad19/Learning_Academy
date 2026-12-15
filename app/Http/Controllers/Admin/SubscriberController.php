<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Newsletter;
use App\Support\Csv;
use App\Support\ListPage;
use Illuminate\Http\Request;

/**
 * The people who asked to hear from the academy, and nothing else.
 *
 * The box on the public site writes one row per address; until now there was no
 * screen that showed them and no way to get the list out. This is that screen:
 * the addresses, when each one asked, a search, the count, one button to take an
 * address off, and the export.
 *
 * What it does not do is send. Nothing in the application writes to this list,
 * and this screen does not either: it shows the list and hands it out. Saying so
 * on the page is on purpose, so nobody presses a button here expecting a
 * newsletter to go out.
 */
class SubscriberController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->query('q', ''));

        $query = Newsletter::query()->orderByDesc('id');

        $scope = clone $query;

        if ($search !== '') {
            $query->where('email', 'like', '%'.$search.'%');
        }

        return view('admin.subscribers.index', [
            'subscribers' => $query->paginate(ListPage::SIZE)->withQueryString(),
            'search' => $search,
            // The number in the head of the page is the whole list; the number
            // beside the search is how much of it the search kept.
            'total' => Newsletter::count(),
            'matched' => $search === '' ? null : (clone $query)->count(),
            'scopeCount' => $scope->count(),
        ]);
    }

    /**
     * The list as a file, with the search still applied.
     */
    public function export(Request $request)
    {
        $search = trim((string) $request->query('q', ''));

        $query = Newsletter::query()->orderByDesc('id');

        if ($search !== '') {
            $query->where('email', 'like', '%'.$search.'%');
        }

        $rows = (function () use ($query) {
            foreach ($query->cursor() as $row) {
                yield [$row->email, Csv::date($row->created_at)];
            }
        })();

        return Csv::download('newsletter-subscribers', [
            __('admin.subscribers.th_email'),
            __('admin.subscribers.th_subscribed_at'),
        ], $rows);
    }

    /**
     * Take one address off the list.
     *
     * A removal is a real delete: the row is the whole of what the academy knows
     * about that subscription, and keeping it with a flag would mean the address
     * still sat in the table after somebody asked to be left alone.
     */
    public function destroy(int $id)
    {
        $subscriber = Newsletter::findOrFail($id);
        $email = $subscriber->email;

        $subscriber->delete();

        return redirect()
            ->route('admin.subscribers.index')
            ->with('status', __('admin.subscribers.removed', ['email' => $email]));
    }
}
