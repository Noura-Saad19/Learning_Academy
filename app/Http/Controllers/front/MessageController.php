<?php

namespace App\Http\Controllers\front;

use App\Http\Controllers\Controller;
use App\Http\Requests\Front\ContactRequest;
use App\Http\Requests\Front\NewsletterRequest;
use App\Models\Message;
use App\Models\Newsletter;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * The two forms anyone can post to: the newsletter box and the contact form.
 *
 * The enrolment form used to be the third. It wrote a student row from a name
 * and an address a stranger typed, so a place could be asked for on somebody
 * else's behalf and the academy had no way of knowing who was asking. A place
 * is now asked for from inside the student's own account, which is why the
 * request lives in the student area and this class no longer carries it.
 */
class MessageController extends Controller
{
    public function newsletter(NewsletterRequest $request)
    {
        $data = $request->validated();

        // One row per address. The same address typed with a capital letter is
        // the same subscriber, so it is stored in lower case, and the unique
        // index on the column keeps a second box from adding it twice.
        $email = Str::lower(trim($data['email']));

        try {
            $subscription = Newsletter::firstOrCreate(['email' => $email]);
            $message = $subscription->wasRecentlyCreated
                ? __('messages.front.newsletter_thanks')
                : __('messages.front.newsletter_already');
        } catch (QueryException $e) {
            // Another box answered at the same moment: the unique index kept
            // one row, and this visitor is told the same thing as any repeat.
            $message = __('messages.front.newsletter_already');
        }

        // the footer asks for json, so the answer can be shown where the box is
        if ($request->wantsJson()) {
            return response()->json([
                'ok' => true,
                'message' => $message,
            ]);
        }

        return back()->with('front_status', $message);
    }

    public function contact(ContactRequest $request)
    {
        $data = $request->validated();

        Message::create($data);

        if ($request->wantsJson()) {
            return response()->json([
                'ok' => true,
                'message' => __('messages.front.contact_thanks'),
            ]);
        }

        return back();
    }
}
