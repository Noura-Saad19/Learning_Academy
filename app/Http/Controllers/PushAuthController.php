<?php

namespace App\Http\Controllers;

use App\Support\PushNotifications;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The endpoint the browser signs a private channel through.
 *
 * Pusher will not deliver a private channel to a client that has not been
 * authorised for it, and the authorisation has to come from the server that holds
 * the secret. This answers that question and nothing else: it takes the socket id
 * and the channel name Pusher's client sends, checks that the channel is exactly
 * the one this app would push to for the reader who is signed in, and signs it.
 *
 * Which reader that is depends on the area: a student, a trainer and an admin
 * sign in through three different guards, and the channel name carries the guard
 * as well as the id, because a student and a trainer can share a number. So the
 * guards are asked in turn, and a channel is authorised only when one of them
 * names the reader who asked for it.
 */
class PushAuthController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        // A site with no Pusher values has no private channels to authorise, and
        // says so the way a missing route would.
        abort_unless(PushNotifications::enabled(), 404);

        $data = $request->validate([
            'socket_id' => ['required', 'string', 'regex:/^\d+\.\d+$/'],
            'channel_name' => ['required', 'string', 'max:120'],
        ]);

        foreach (array_keys((array) config('auth.guards')) as $guard) {
            $reader = auth($guard)->user();

            if ($reader === null) {
                continue;
            }

            $channel = PushNotifications::channelFor($reader);

            if ($channel !== null && hash_equals($channel, $data['channel_name'])) {
                return response()->json([
                    'auth' => PushNotifications::authFor($data['socket_id'], $channel),
                ]);
            }
        }

        abort(403);
    }
}
