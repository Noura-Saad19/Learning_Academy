<?php

namespace App\Services\WaitingList;

use App\Models\Course;
use App\Models\Student;
use App\Models\WaitingListEntry;
use App\Notifications\PlaceOffered;
use App\Notifications\WaitingListEnded;
use App\Services\DecideEnrollment;
use App\Support\WaitingListRules;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * The queue in front of a full course.
 *
 * A course that is full turns nobody away: the student asks to be told when a
 * place opens, and their name goes to the back of that course's queue. When a
 * place does open it is held for the person who has waited longest, for a fixed
 * number of hours, and only then does it go to the next person. That is the
 * whole promise, and every rule below is one part of it.
 *
 * Three things make the promise true rather than approximate:
 *
 * 1. An offer is a taken place while it lasts. Course::hasRoomForAnotherStudent
 *    counts live offers beside approved students and paid-for holds, so nobody
 *    can take the place out from under the person holding it - not another
 *    student asking, and not an admin approving a request that arrived when the
 *    course was full.
 * 2. The queue is read and written under the course row's lock, so two places
 *    opening at once cannot both go to the same person, and two people cannot
 *    both be told they are first.
 * 3. An offer that runs out is closed and the place moves on in the same sweep
 *    that closes it, so a queue never stalls on somebody who stopped answering.
 *
 * What frees a place calls offerNextPlaces() at the moment it happens: an
 * enrolment removed, a request withdrawn, a payment that expired, a rejection of
 * a request that was holding a place, and a capacity raised. The scheduled
 * command academy:offer-waiting-places is the net underneath those calls: it
 * lapses offers that have run out and offers every free place to the front of
 * each queue, so a path that forgets to ask still ends with the right person
 * hearing first.
 */
class WaitingList
{
    /** The student is now in the queue. */
    public const JOINED = 'joined';

    /** The course still has a place, so the place itself is asked for. */
    public const NOT_FULL = 'not_full';

    /** The course is off the public site, so it has no queue to join. */
    public const CLOSED = 'closed';

    /** The student already has a request for this course. */
    public const HAS_REQUEST = 'has_request';

    /** The account is closed, so it asks for nothing new. */
    public const ARCHIVED = 'archived';

    /** They took the place that was being held for them. */
    public const CLAIMED = 'claimed';

    /** There was no offer to take. */
    public const NO_OFFER = 'no_offer';

    /** The offer ran out before they took it. */
    public const OFFER_ENDED = 'offer_ended';

    /**
     * Put a student at the back of a course's queue.
     *
     * Only a full course has a queue to join. With a place free the student
     * asks for the place itself, which is the path that already exists and ends
     * with the academy answering them; queueing for a course that has room
     * would mean waiting for nothing.
     *
     * A student who already asked for this course is in the academy's own
     * request queue, so they are told that instead of being written down in a
     * second queue for the same thing.
     */
    public function join(Course $course, Student $student, string $source = WaitingListEntry::SOURCE_COURSE_PAGE): string
    {
        return DB::transaction(function () use ($course, $student, $source) {
            $locked = Course::whereKey($course->id)->lockForUpdate()->first();

            if ($locked === null || $locked->isArchived()) {
                return self::CLOSED;
            }

            if ($student->isArchived()) {
                return self::ARCHIVED;
            }

            $alreadyAsked = DB::table('course_student')
                ->where('course_id', $locked->id)
                ->where('student_id', $student->id)
                ->exists();

            if ($alreadyAsked) {
                return self::HAS_REQUEST;
            }

            if (! $locked->isFull()) {
                return self::NOT_FULL;
            }

            $entry = WaitingListEntry::where('course_id', $locked->id)
                ->where('student_id', $student->id)
                ->lockForUpdate()
                ->first();

            // One row per student per course, reused rather than duplicated.
            // Joining again after leaving, or after an offer ran out, puts them
            // behind everybody who joined while they were out of the queue.
            if ($entry !== null) {
                if ($entry->isInQueue()) {
                    return self::JOINED;
                }

                $entry->forceFill([
                    'status' => WaitingListEntry::WAITING,
                    'source' => $source,
                    'joined_at' => now(),
                    'offered_at' => null,
                    'offer_expires_at' => null,
                    'ended_at' => null,
                ])->save();

                return self::JOINED;
            }

            WaitingListEntry::create([
                'course_id' => $locked->id,
                'student_id' => $student->id,
                'status' => WaitingListEntry::WAITING,
                'source' => $source,
                'joined_at' => now(),
            ]);

            return self::JOINED;
        }, 3);
    }

    /**
     * Take a student off the queue themselves.
     *
     * Leaving an offer gives the place back at once, so the next person in the
     * queue hears about it now instead of at the next sweep.
     */
    public function leave(Course $course, Student $student): bool
    {
        $entry = WaitingListEntry::where('course_id', $course->id)
            ->where('student_id', $student->id)
            ->first();

        if ($entry === null || ! $entry->isInQueue()) {
            return false;
        }

        $wasOffered = $entry->status === WaitingListEntry::OFFERED;

        $entry->forceFill([
            'status' => WaitingListEntry::LEFT,
            'ended_at' => now(),
        ])->save();

        if ($wasOffered) {
            $this->offerNextPlaces($course);
        }

        return true;
    }

    /**
     * Take the place that is being held for this student.
     *
     * The request and the offer are one unit: the request is written while the
     * offer is still open, so the place the offer holds is the place the request
     * takes, and there is no moment in between where it counts for neither. The
     * request is written by DecideEnrollment, the class every other request goes
     * through, so the payment row, the student's copy with the pay link, the
     * trainer's notice and the admins' notice are the ones any other request
     * produces, and nothing here becomes a second way onto a course. The notices
     * themselves wait for this transaction to commit.
     *
     * The room is asked with this offer left out of the count, because the offer
     * is holding the place being taken. If somebody else took that place in the
     * meantime, the answer is no room, and the student is told the offer is over
     * rather than being written a request that holds nothing.
     *
     * @return array{outcome: string, payment: ?\App\Models\Payment}
     */
    public function claim(Course $course, Student $student): array
    {
        return DB::transaction(function () use ($course, $student) {
            $locked = Course::whereKey($course->id)->lockForUpdate()->first();

            if ($locked === null || $locked->isArchived()) {
                return ['outcome' => self::NO_OFFER, 'payment' => null];
            }

            $entry = WaitingListEntry::where('course_id', $locked->id)
                ->where('student_id', $student->id)
                ->lockForUpdate()
                ->first();

            if ($entry === null || $entry->status !== WaitingListEntry::OFFERED) {
                return ['outcome' => self::NO_OFFER, 'payment' => null];
            }

            if (! $entry->isLiveOffer()) {
                return ['outcome' => self::OFFER_ENDED, 'payment' => null];
            }

            // The place this offer holds is gone: somebody was approved into it,
            // or another offer is now holding the only one left. Close the offer
            // and say so, rather than writing a request that holds nothing.
            if (! $locked->hasRoomForAnotherStudent(null, (int) $entry->id)) {
                $entry->forceFill([
                    'status' => WaitingListEntry::LAPSED,
                    'ended_at' => now(),
                ])->save();

                return ['outcome' => self::OFFER_ENDED, 'payment' => null];
            }

            $request = app(DecideEnrollment::class)->request(
                (int) $locked->id,
                (int) $student->getKey(),
                null,
                (int) $entry->id
            );

            // They were put on the course by somebody else between the offer and
            // this moment: the offer has done its job, and there is nothing to
            // pay.
            if ($request['outcome'] === DecideEnrollment::ALREADY) {
                $entry->forceFill([
                    'status' => WaitingListEntry::CLAIMED,
                    'ended_at' => now(),
                ])->save();

                return ['outcome' => self::CLAIMED, 'payment' => null];
            }

            if ($request['outcome'] !== DecideEnrollment::REQUESTED) {
                return ['outcome' => $request['outcome'], 'payment' => null];
            }

            $entry->forceFill([
                'status' => WaitingListEntry::CLAIMED,
                'ended_at' => now(),
            ])->save();

            return ['outcome' => self::CLAIMED, 'payment' => $request['payment'] ?? null];
        }, 3);
    }

    /**
     * Offer every free place on this course to the front of its queue.
     *
     * One place at a time, and the room is asked again after each offer,
     * because an offer takes a place of its own while it lasts: a course with
     * two free places offers them to the first two people, never twice to the
     * first one.
     *
     * A closed account at the front is taken off the queue rather than offered
     * a place it cannot use, which would hold the place for hours and then let
     * it go. That is the only way a row leaves the queue without its student
     * asking, and it happens silently: the account is not written to.
     *
     * @return int How many offers were made.
     */
    public function offerNextPlaces(Course $course): int
    {
        $offers = DB::transaction(function () use ($course) {
            $locked = Course::whereKey($course->id)->lockForUpdate()->first();

            if ($locked === null || $locked->isArchived()) {
                return [];
            }

            $offers = [];

            while ($locked->hasRoomForAnotherStudent()) {
                $next = WaitingListEntry::where('course_id', $locked->id)
                    ->where('status', WaitingListEntry::WAITING)
                    ->orderBy('joined_at')
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->first();

                if ($next === null) {
                    break;
                }

                $student = $next->student;

                if ($student === null || $student->isArchived()) {
                    $next->forceFill([
                        'status' => WaitingListEntry::LEFT,
                        'ended_at' => now(),
                    ])->save();

                    continue;
                }

                $next->forceFill([
                    'status' => WaitingListEntry::OFFERED,
                    'offered_at' => now(),
                    'offer_expires_at' => now()->addHours(WaitingListRules::offerHours()),
                ])->save();

                $offers[] = $next;
            }

            return $offers;
        }, 3);

        foreach ($offers as $entry) {
            $this->tellOffered($entry);
        }

        return count($offers);
    }

    /**
     * Close every offer whose deadline has passed, and move each place on.
     *
     * The student hears that the offer ended, so a message that never reached
     * them is not the only thing they are left with: the bell says it too, and
     * says they can join the queue again. The place then goes to the next
     * person in that course's queue.
     *
     * @return int How many offers were closed.
     */
    public function lapseExpired(?Carbon $now = null): int
    {
        $now = $now ?: now();

        $expired = WaitingListEntry::where('status', WaitingListEntry::OFFERED)
            ->whereNotNull('offer_expires_at')
            ->where('offer_expires_at', '<=', $now)
            ->get();

        $courseIds = [];

        foreach ($expired as $entry) {
            $entry->forceFill([
                'status' => WaitingListEntry::LAPSED,
                'ended_at' => $now,
            ])->save();

            $this->tellEnded($entry, WaitingListEnded::LAPSED);

            $courseIds[$entry->course_id] = true;
        }

        foreach (array_keys($courseIds) as $courseId) {
            $course = Course::find($courseId);

            if ($course !== null) {
                $this->offerNextPlaces($course);
            }
        }

        return $expired->count();
    }

    /**
     * Take one row off the queue on the academy's decision.
     *
     * The student is told, because a place they were promised that quietly
     * disappears is worse than a place they were told they lost. An offer being
     * held is given back and offered to the next person.
     */
    public function remove(WaitingListEntry $entry): bool
    {
        if (! $entry->isInQueue()) {
            return false;
        }

        $wasOffered = $entry->status === WaitingListEntry::OFFERED;

        $entry->forceFill([
            'status' => WaitingListEntry::LEFT,
            'ended_at' => now(),
        ])->save();

        $this->tellEnded($entry, WaitingListEnded::REMOVED);

        if ($wasOffered && $entry->course !== null) {
            $this->offerNextPlaces($entry->course);
        }

        return true;
    }

    /**
     * Tell the student a place is being held for them.
     */
    private function tellOffered(WaitingListEntry $entry): void
    {
        $student = $entry->student;
        $course = $entry->course;

        if ($student === null || $course === null || $entry->offer_expires_at === null) {
            return;
        }

        try {
            $student->notify(
                (new PlaceOffered($student, $course, $entry->offer_expires_at))
                    ->locale($student->locale ?: config('app.locale'))
            );
        } catch (Throwable $exception) {
            // The offer stands whether or not the message leaves: it is already
            // written down, and the student's own page shows it.
            report($exception);
        }
    }

    /**
     * Tell the student an offer ended, or that the academy took them off the
     * queue.
     */
    private function tellEnded(WaitingListEntry $entry, string $reason): void
    {
        $student = $entry->student;
        $course = $entry->course;

        if ($student === null || $course === null) {
            return;
        }

        try {
            $student->notify(
                (new WaitingListEnded($student, $course, $reason))
                    ->locale($student->locale ?: config('app.locale'))
            );
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}
