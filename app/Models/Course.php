<?php

namespace App\Models;

use App\Models\Concerns\KeepsAPlainName;
use App\Support\Money;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Course extends Model
{
    use HasFactory;
    use KeepsAPlainName;

    /**
     * The languages a course can be taught in. A course is taught in one of
     * them, and its title and description are written in that language; the
     * site around it stays bilingual.
     */
    public const LANGUAGES = [
        'en' => 'English',
        'ar' => 'Arabic',
    ];

    /**
     * What a course reads as when it carries no language of its own: every
     * course that was in the table before the column existed.
     */
    public const DEFAULT_LANGUAGE = 'en';

    protected $guarded =['id'];

    /**
     * The most a course fee can be. Far above any real fee, and inside the
     * range of the integer column it is stored in.
     */
    public const PRICE_MAX = 1000000;

    /**
     * The most students one course can be told to take. Far above any real
     * class, and inside the range of the integer column it is stored in.
     */
    public const CAPACITY_MAX = 10000;

    /**
     * The course photo, as the form accepts it and as it is stored.
     *
     * A course card and the course page show one picture at a few hundred
     * pixels wide, so a photograph straight off a camera is a file nobody
     * needs: two megabytes and four thousand pixels on a side is the ceiling,
     * and anything larger than 1600 on its long side is shrunk to that when it
     * is stored. The limits are here rather than in the form so the admin form
     * and the trainer form cannot drift apart.
     */
    public const IMAGE_MAX_KB = 2048;
    public const IMAGE_MAX_EDGE = 3000;
    public const IMAGE_STORED_EDGE = 1600;

    /**
     * The fee is an integer column, so it is handed out as an integer whatever
     * the driver returns, and printed the same way everywhere.
     */
    protected $casts = [
        'price' => 'integer',
        'completion_threshold' => 'integer',
        'capacity' => 'integer',
        'archived_at' => 'datetime',
    ];

    /**
     * The fee as a page shows it: thousands separators and the currency the
     * site charges in, so a four figure fee reads as "4,299 EGP" and never as a
     * bare string or as somebody else's currency. App\Support\Money is the one
     * place that decides both.
     */
    /**
     * The price a student reads: one figure, the total, with the academy's share
     * already in it. The split between the trainer and the academy is on the
     * payment row and in the dashboard, never on a page a student opens.
     */
    public function getFormattedPriceAttribute(): string
    {
        return Money::minor(\App\Support\CourseFee::full($this));
    }

    /**
     * The name of the language the course is taught in, ready to show. A value
     * the list does not know falls back to the default instead of breaking the
     * page.
     */
    public function languageLabel(): string
    {
        return self::LANGUAGES[$this->language] ?? self::LANGUAGES[self::DEFAULT_LANGUAGE];
    }
    public function Category(){
        return $this->belongsTo('App\Models\Category');
    }
    public function trainer(){
        return $this->belongsTo('App\Models\Trainer');
    }
    public function students(){
     return   $this->belongsToMany('App\Models\Student');
    }

    /**
     * Whether one more student can enter the roster.
     *
     * Read this only while holding the course row's lock, in the same
     * transaction that writes the enrolment: the counts below and the write
     * that follows them have to be one step, or two approvals can both find the
     * last place free and both take it.
     *
     * A place is taken by an approved student, by a request that is still
     * holding one while it waits to be paid for, and by an offer made to the
     * front of the waiting list, so all three are counted. The request being
     * approved right now is left out: it already holds the place it is asking
     * for, and counting it twice would refuse its own approval.
     */
    public function hasRoomForAnotherStudent(?int $exceptEnrollmentId = null, ?int $exceptOfferEntryId = null): bool
    {
        if ($this->capacity === null) {
            return true;
        }

        return $this->approvedStudentCount()
            + $this->heldPlaceCount($exceptEnrollmentId)
            + $this->offeredWaitingPlaceCount($exceptOfferEntryId) < $this->capacity;
    }

    /**
     * Whether the course is full: no place for one more student, counting the
     * requests holding one and the offers made to the waiting list.
     *
     * A full course is the only course that has a waiting list to join, so the
     * page that offers the queue asks this rather than comparing the roster
     * with the capacity itself.
     */
    public function isFull(): bool
    {
        return ! $this->hasRoomForAnotherStudent();
    }

    /**
     * What every place on these courses is spoken for by, in three queries.
     *
     * The one definition of a place, used by everything that has to say how
     * full a course is: the course page, the dashboard's own lists and the KPI
     * report. They used to count for themselves, and they disagreed the moment
     * a place could be held by something other than a student.
     *
     * A place is taken by a student on the roster, by a request holding it while
     * the money is arranged, and by an offer made to the front of the waiting
     * list.
     *
     * @param  array<int, int|string>  $courseIds
     * @return array<int, array{approved: int, held: int, offered: int}>
     */
    public static function placeCounts(array $courseIds): array
    {
        $ids = array_values(array_unique(array_map('intval', $courseIds)));

        if ($ids === []) {
            return [];
        }

        $counts = [];

        foreach ($ids as $id) {
            $counts[$id] = ['approved' => 0, 'held' => 0, 'offered' => 0];
        }

        $approved = DB::table('course_student')
            ->whereIn('course_id', $ids)
            ->where('status', 'approve')
            ->groupBy('course_id')
            ->selectRaw('course_id, count(*) as entry_count')
            ->pluck('entry_count', 'course_id')
            ->all();

        // A request holding a place: unpaid and inside its payment window, or
        // settled with nothing to charge, which is what a code that covers the
        // whole fee leaves while the academy has not answered yet.
        $held = DB::table('course_student')
            ->join('payments', 'payments.course_student_id', '=', 'course_student.id')
            ->whereIn('course_student.course_id', $ids)
            ->where('course_student.status', 'pending')
            ->where(function ($holding) {
                $holding->where(function ($open) {
                    $open->where('payments.status', 'unpaid')
                        ->whereNull('payments.expired_at')
                        ->whereNotNull('payments.hold_expires_at')
                        ->where('payments.hold_expires_at', '>', now());
                })->orWhere(function ($covered) {
                    $covered->where('payments.status', 'paid')
                        ->where('payments.amount', 0);
                });
            })
            ->groupBy('course_student.course_id')
            ->selectRaw('course_student.course_id as course_id, count(*) as entry_count')
            ->pluck('entry_count', 'course_id')
            ->all();

        // An offer to the front of the waiting list holds its place until it
        // runs out, even before the sweep has closed it.
        $offered = DB::table('course_waiting_list')
            ->whereIn('course_id', $ids)
            ->where('status', 'offered')
            ->whereNotNull('offer_expires_at')
            ->where('offer_expires_at', '>', now())
            ->groupBy('course_id')
            ->selectRaw('course_id, count(*) as entry_count')
            ->pluck('entry_count', 'course_id')
            ->all();

        foreach ($ids as $id) {
            $counts[$id] = [
                'approved' => (int) ($approved[$id] ?? 0),
                'held' => (int) ($held[$id] ?? 0),
                'offered' => (int) ($offered[$id] ?? 0),
            ];
        }

        return $counts;
    }

    /**
     * How many places a page can honestly say are free.
     *
     * The capacity, less the students on the roster, the requests holding a
     * place until they are paid for, and the offers made to the waiting list.
     * A page that counted only the roster would say "one place left" beside a
     * sentence saying the course is full, which is what the waiting list made
     * possible: an offer holds a place without being a student yet.
     *
     * Null for a course with no capacity, which takes everyone.
     */
    public function placesLeft(): ?int
    {
        if ($this->capacity === null) {
            return null;
        }

        return max(0, $this->capacity
            - $this->approvedStudentCount()
            - $this->heldPlaceCount()
            - $this->offeredWaitingPlaceCount());
    }

    /**
     * The places held by offers to the front of the waiting list.
     *
     * An offer is a promise: while it lasts, the place belongs to the person
     * who was offered it, and nobody else may take it. An offer whose deadline
     * has passed holds nothing, even before the sweep has closed it, so a
     * queue that stopped being swept cannot block a course for ever.
     */
    public function offeredWaitingPlaceCount(?int $exceptEntryId = null): int
    {
        if ($exceptEntryId === null) {
            return self::placeCounts([$this->id])[$this->id]['offered'];
        }

        return DB::table('course_waiting_list')
            ->where('course_id', $this->id)
            ->where('status', 'offered')
            ->whereNotNull('offer_expires_at')
            ->where('offer_expires_at', '>', now())
            ->when($exceptEntryId !== null, fn ($query) => $query->where('id', '!=', $exceptEntryId))
            ->count();
    }

    /**
     * The places kept for requests that are waiting and still inside their
     * payment window.
     *
     * A request with no payment row, or one whose hold has run out, or one the
     * academy has already answered, keeps nothing: those rows are what this
     * table looked like before payments existed, and they must go on working
     * the way they did.
     */
    public function heldPlaceCount(?int $exceptEnrollmentId = null): int
    {
        if ($exceptEnrollmentId === null) {
            return self::placeCounts([$this->id])[$this->id]['held'];
        }

        $query = DB::table('course_student')
            ->join('payments', 'payments.course_student_id', '=', 'course_student.id')
            ->where('course_student.course_id', $this->id)
            ->where('course_student.status', 'pending')
            ->where(function ($holding) {
                // Unpaid, inside its window.
                $holding->where(function ($open) {
                    $open->where('payments.status', 'unpaid')
                        ->whereNull('payments.expired_at')
                        ->whereNotNull('payments.hold_expires_at')
                        ->where('payments.hold_expires_at', '>', now());
                })
                // Or settled with nothing to charge, which is what a coupon
                // that covered the whole fee leaves: the money question is
                // closed and the request still waits for the academy's answer,
                // so its place is still spoken for.
                ->orWhere(function ($covered) {
                    $covered->where('payments.status', 'paid')
                        ->where('payments.amount', 0);
                });
            });

        if ($exceptEnrollmentId !== null) {
            $query->where('course_student.id', '!=', $exceptEnrollmentId);
        }

        return $query->count();
    }

    /**
     * The students who are actually on the course. A request that is still
     * waiting, or one that was rejected, holds no place and is not counted.
     */
    public function approvedStudentCount(): int
    {
        return self::placeCounts([$this->id])[$this->id]['approved'];
    }

    /**
     * A course that is still on the public site and still takes enrolments.
     * Archiving is the reversible alternative to deleting a course that
     * already has enrolments, so every public listing starts here.
     */
    public function scopeActive($query)
    {
        // On the public site means two things: the academy has approved it, and
        // nobody has archived it since. A course a trainer has written and an
        // admin has not read yet is neither.
        return $query->whereNull('archived_at')->whereNotNull('approved_at');
    }

    /**
     * A course that was taken off the public site but is still on record in
     * the admin and in the reports.
     */
    public function scopeArchived($query)
    {
        return $query->whereNotNull('archived_at');
    }

    public function isArchived(): bool
    {
        return $this->archived_at !== null;
    }

    /**
     * A course the academy has not approved yet: off the catalogue and taking
     * no requests, whatever else is true of it.
     */
    public function isPending(): bool
    {
        return $this->approved_at === null;
    }

    /**
     * Let the course out of the door. Archiving is a separate decision and this
     * never clears it: a pending course that was archived stays archived until
     * somebody unarchives it.
     */
    public function approve(): void
    {
        if ($this->approved_at === null) {
            $this->approved_at = now();
        }
    }

    public function archive(): void
    {
        if (! $this->isArchived()) {
            $this->archived_at = now();
            $this->save();
        }
    }

    public function unarchive(): void
    {
        if ($this->isArchived()) {
            $this->archived_at = null;
            $this->save();
        }
    }

    /**
     * The lessons this course is made of, in the order the trainer arranged
     * them. Everything a student opens hangs off this relation.
     */
    public function lessons()
    {
        return $this->hasMany(Lesson::class);
    }

    /**
     * The lessons a student on the course sees: the published ones and the
     * previews. A draft is the trainer's own copy and is not one of them.
     */
    public function visibleLessons()
    {
        return $this->lessons()->visibleToStudents()->ordered();
    }

    public function reviews(){
        return $this->hasMany('App\Models\Review');
    }

    /**
     * The reviews the academy has published. Everything else stays off the
     * course page and out of the averages.
     */
    public function publishedReviews(){
        return $this->hasMany('App\Models\Review')->published();
    }

    /**
     * The picture the card draws for this course: its own, the academy's
     * default, or the one the project ships. One place decides, so an empty
     * name and a name whose file was deleted end up the same way.
     */
    public function imageUrl(): string
    {
        return \App\Support\DefaultImages::course($this->img);
    }

    /**
     * The name to print: the Arabic one on an Arabic page, the plain one
     * everywhere else, and the plain one as the fallback when the Arabic name
     * was never written.
     */
    public function displayName(): string
    {
        $arabic = trim((string) $this->name_ar);

        return app()->getLocale() === 'ar' && $arabic !== '' ? $arabic : (string) $this->name;
    }
}
