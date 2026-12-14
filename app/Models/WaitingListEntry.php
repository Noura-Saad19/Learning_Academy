<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * One student's place in one course's queue.
 *
 * The row is the whole story of a place in the queue: when they joined (which
 * is the order), how they joined (the page they did it from), whether a place
 * is being held for them right now, and how it ended. App\Services\WaitingList\
 * WaitingList is the only class that writes it.
 */
class WaitingListEntry extends Model
{
    /** In the queue, no place offered yet. */
    public const WAITING = 'waiting';

    /** A place is held for them until offer_expires_at. */
    public const OFFERED = 'offered';

    /** They took the offer and the enrolment exists. */
    public const CLAIMED = 'claimed';

    /** The offer ran out before they took it. */
    public const LAPSED = 'lapsed';

    /** The student or the academy took the row off the queue. */
    public const LEFT = 'left';

    /** Joined from the course's own page. */
    public const SOURCE_COURSE_PAGE = 'course_page';

    /** Joined from the list of their own enrollments. */
    public const SOURCE_ENROLLMENTS = 'enrollments';

    /** The student was put in the queue by a code that covers the whole fee. */
    public const SOURCE_COUPON = 'coupon';

    /** The states that count as being in the queue, in order. */
    public const IN_QUEUE = [self::WAITING, self::OFFERED];

    protected $table = 'course_waiting_list';

    protected $guarded = ['id'];

    protected $casts = [
        'joined_at' => 'datetime',
        'offered_at' => 'datetime',
        'offer_expires_at' => 'datetime',
        'ended_at' => 'datetime',
    ];

    public function course()
    {
        return $this->belongsTo(Course::class);
    }

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    /**
     * Whether this row is still in the queue, waiting or holding an offer.
     */
    public function isInQueue(): bool
    {
        return in_array($this->status, self::IN_QUEUE, true);
    }

    /**
     * Whether the offer on this row is still good: offered, and not past its
     * deadline. A row whose deadline has passed is not an offer any more, even
     * before the sweep has written that down.
     */
    public function isLiveOffer(?Carbon $now = null): bool
    {
        return $this->status === self::OFFERED
            && $this->offer_expires_at !== null
            && $this->offer_expires_at->greaterThan($now ?: Carbon::now());
    }

    /**
     * Where this student stands in their queue: 1 for the person at the front.
     *
     * Both states count, because an offer is a place in the queue too: the
     * person holding one joined before everybody behind them.
     */
    public static function positionOf(self $entry): ?int
    {
        if (! $entry->isInQueue()) {
            return null;
        }

        return (int) static::query()
            ->where('course_id', $entry->course_id)
            ->whereIn('status', self::IN_QUEUE)
            ->where(function ($earlier) use ($entry) {
                $earlier->where('joined_at', '<', $entry->joined_at)
                    ->orWhere(function ($same) use ($entry) {
                        $same->where('joined_at', '=', $entry->joined_at)
                            ->where('id', '<=', $entry->id);
                    });
            })
            ->count();
    }
}
