<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\ContactReplyMail;
use App\Models\Admin;
use App\Models\Message;
use App\Models\MessageReply;
use App\Models\Student;
use App\Notifications\ContactReplyReceived;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

/**
 * The messages the contact form brought in, and the academy's answer to each.
 *
 * A visitor writes; the message lands here; the academy answers and the answer
 * goes by email to the address the visitor typed, which is the only address
 * there is. Every reply is kept with the message, so the whole exchange can be
 * read later, and a send that failed stays on the row with its reason instead of
 * looking like an answer nobody wrote.
 *
 * The thread is the address: a visitor who writes twice writes into the same
 * conversation, because the academy answers a person, not a form submission.
 */
class ContactInboxController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', Message::class);

        $search = trim((string) $request->query('q', ''));
        $filter = $request->query('filter') === 'unanswered' ? 'unanswered' : '';

        $query = Message::query()
            ->withCount('replies')
            ->with('lastReply')
            ->orderByDesc('id');

        if ($search !== '') {
            $query->where(function ($inner) use ($search) {
                $inner->where('email', 'like', '%'.$search.'%')
                    ->orWhere('name', 'like', '%'.$search.'%')
                    ->orWhere('subject', 'like', '%'.$search.'%')
                    ->orWhere('message', 'like', '%'.$search.'%');
            });
        }

        if ($filter === 'unanswered') {
            $query->whereDoesntHave('replies', function ($replies) {
                $replies->whereNotNull('sent_at');
            });
        }

        return view('admin.inbox.index', [
            'messages' => $query->paginate(20)->withQueryString(),
            'search' => $search,
            'filter' => $filter,
        ]);
    }

    public function show(int $id)
    {
        $this->authorize('viewAny', Message::class);

        $message = Message::findOrFail($id);

        return view('admin.inbox.show', [
            'message' => $message,
            'thread' => $message->thread()->with('replies.admin:id,name')->get(),
            'student' => Student::where('email', $message->email)->first(),
        ]);
    }

    public function reply(Request $request, int $id)
    {
        $this->authorize('viewAny', Message::class);

        $message = Message::findOrFail($id);

        $data = $request->validate([
            'body' => ['required', 'string', 'min:2', 'max:4000'],
        ], [
            'body.required' => __('admin.inbox.errors.body_required'),
        ]);

        $reply = MessageReply::create([
            'message_id' => $message->id,
            'admin_id' => optional($request->user('admin'))->getKey(),
            'sent_to' => (string) $message->email,
            'body' => $data['body'],
        ]);

        try {
            // The reply is the email: what the academy writes is what the
            // visitor reads, and there is no template to drift away from it.
            Mail::to((string) $message->email)->send(new ContactReplyMail($message, $reply));

            $reply->forceFill(['sent_at' => now(), 'failed_at' => null, 'error' => null])->save();
        } catch (\Throwable $e) {
            // A send that failed is a fact the academy has to see. The row stays,
            // marked, with the reason on it.
            $reply->forceFill([
                'sent_at' => null,
                'failed_at' => now(),
                'error' => mb_substr($e->getMessage(), 0, 500),
            ])->save();

            return back()->withErrors(['reply' => __('admin.inbox.errors.send_failed', ['reason' => mb_substr($e->getMessage(), 0, 200)])]);
        }

        // A registered student gets the extra copy inside the application; a
        // visitor with no account gets the email and nothing else, which is all
        // there is to give them.
        $student = Student::where('email', $message->email)->first();

        if ($student !== null) {
            $student->notify(
                (new ContactReplyReceived($message, $reply))->locale($student->locale ?: config('app.locale'))
            );
        }

        return back()->with('status', __('admin.inbox.flash.replied', ['email' => $message->email]));
    }
}
