<?php

namespace App\Support;

use App\Models\Admin;
use App\Models\Student;
use App\Models\Trainer;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * The optional second layer: a real push when somebody is looking at the site.
 *
 * Nothing here runs unless the four values are in the environment - app id, key,
 * secret and cluster - so a site that has never heard of Pusher behaves exactly
 * as it did: the bell keeps its own timer and no request leaves the machine.
 *
 * Pusher is talked to over its HTTP API rather than through its SDK, because the
 * SDK is a dependency to install for a feature that may never be switched on,
 * and the four values are all a signed POST needs. A failed push is reported and
 * never surfaces: the notice is already in the database and the timer will find
 * it.
 */
class PushNotifications
{
    /**
     * Whether the academy has configured push at all.
     */
    public static function enabled(): bool
    {
        foreach (['app_id', 'key', 'secret', 'cluster'] as $setting) {
            if (trim((string) config('services.pusher.'.$setting)) === '') {
                return false;
            }
        }

        return true;
    }

    /**
     * The channel one reader listens on. Named for the guard as well as the id,
     * because a student and a trainer can share a number.
     */
    public static function channelFor($reader): ?string
    {
        $guard = self::guardOf($reader);

        if ($guard === null || ! $reader) {
            return null;
        }

        return 'private-notifications.'.$guard.'.'.$reader->getKey();
    }

    /**
     * Tell the reader's open tabs that something arrived.
     *
     * The payload carries nothing but the fact and the count: what the notice
     * says is read from the reader's own endpoint, which is the one place that
     * knows what this reader may see.
     */
    public static function notify($reader, int $unread): void
    {
        if (! self::enabled()) {
            return;
        }

        $channel = self::channelFor($reader);

        if ($channel === null) {
            return;
        }

        self::publish($channel, 'notification.arrived', ['unread' => $unread]);
    }

    /**
     * The signed POST Pusher expects.
     */
    public static function publish(string $channel, string $event, array $payload): void
    {
        if (! self::enabled()) {
            return;
        }

        $appId = (string) config('services.pusher.app_id');
        $key = (string) config('services.pusher.key');
        $secret = (string) config('services.pusher.secret');
        $cluster = (string) config('services.pusher.cluster');

        $body = json_encode(['name' => $event, 'channel' => $channel, 'data' => json_encode($payload)]);

        $params = [
            'auth_key' => $key,
            'auth_timestamp' => (string) time(),
            'auth_version' => '1.0',
            'body_md5' => md5($body),
        ];

        ksort($params);

        $signature = hash_hmac('sha256', "POST\n/apps/{$appId}/events\n".http_build_query($params), $secret);

        try {
            Http::withBody($body, 'application/json')->post(
                "https://api-{$cluster}.pusher.com/apps/{$appId}/events?".http_build_query($params).'&auth_signature='.$signature
            );
        } catch (Throwable $exception) {
            // A push that did not go out costs the reader nothing: the row is
            // already written, and the timer is the layer that always works.
            report($exception);
        }
    }

    /**
     * The answer Pusher's authorisation endpoint gives for a private channel.
     *
     * A private channel is subscribed through the app's own endpoint, never
     * straight from the page: the browser asks here with the socket id, this
     * answers with the key and a signature over the socket and the channel name,
     * and Pusher checks that signature with the same secret. The result is that a
     * reader can only subscribe to the one channel this app would push to for
     * them, and the secret never leaves the server.
     */
    public static function authFor(string $socketId, string $channel): string
    {
        $key = (string) config('services.pusher.key');
        $secret = (string) config('services.pusher.secret');

        return $key.':'.hash_hmac('sha256', $socketId.':'.$channel, $secret);
    }

    /**
     * Which area a reader belongs to.
     */
    private static function guardOf($reader): ?string
    {
        if ($reader instanceof Student) {
            return 'student';
        }

        if ($reader instanceof Trainer) {
            return 'trainer';
        }

        if ($reader instanceof Admin) {
            return 'admin';
        }

        return null;
    }
}
