<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Review extends Model
{
    use HasFactory;

    /**
     * A review starts here: written by the student, read by nobody else until
     * an admin has published it.
     */
    public const PENDING = 'pending';

    public const PUBLISHED = 'published';

    public const REJECTED = 'rejected';

    /**
     * Every status a review can hold, in the order the admin queue shows them.
     *
     * @var array<int, string>
     */
    public const STATUSES = [self::PENDING, self::PUBLISHED, self::REJECTED];

    protected $guarded = ['id'];

    protected $casts = [
        'rating' => 'integer',
    ];

    public function student()
    {
        return $this->belongsTo('App\Models\Student');
    }

    public function course()
    {
        return $this->belongsTo('App\Models\Course');
    }

    /**
     * The reviews that may be shown to the public: nothing else counts.
     */
    public function scopePublished($query)
    {
        return $query->where('status', self::PUBLISHED);
    }

    public function scopePending($query)
    {
        return $query->where('status', self::PENDING);
    }

    /**
     * Filled and empty stars for a rating, five in all.
     *
     * @param  int|float|null  $rating
     */
    public static function starsFor($rating): string
    {
        $filled = (int) round((float) $rating);
        $filled = max(0, min(5, $filled));

        return str_repeat('★', $filled).str_repeat('☆', 5 - $filled);
    }

    /**
     * The stars of this review, ready for a view.
     */
    public function getStarsAttribute(): string
    {
        return self::starsFor($this->rating);
    }

    /**
     * Average and count of the published reviews of each course, keyed by
     * course id, in one query.
     *
     * @param  array<int, int>  $courseIds
     * @return array<int, array{average: float, count: int}>
     */
    public static function summaryByCourse(array $courseIds): array
    {
        if ($courseIds === []) {
            return [];
        }

        $rows = static::published()
            ->whereIn('course_id', $courseIds)
            ->selectRaw('course_id as group_id, count(*) as review_count, avg(rating) as average_rating')
            ->groupBy('course_id')
            ->get();

        return static::keyedSummary($rows);
    }

    /**
     * A trainer's average is taken across every course they teach, from the
     * published reviews only.
     *
     * @param  array<int, int>  $trainerIds
     * @return array<int, array{average: float, count: int}>
     */
    public static function summaryByTrainer(array $trainerIds): array
    {
        if ($trainerIds === []) {
            return [];
        }

        $rows = static::published()
            ->join('courses', 'courses.id', '=', 'reviews.course_id')
            ->whereIn('courses.trainer_id', $trainerIds)
            ->selectRaw('courses.trainer_id as group_id, count(*) as review_count, avg(rating) as average_rating')
            ->groupBy('courses.trainer_id')
            ->get();

        return static::keyedSummary($rows);
    }

    /**
     * @param  \Illuminate\Support\Collection<int, object>  $rows
     * @return array<int, array{average: float, count: int}>
     */
    protected static function keyedSummary($rows): array
    {
        $summary = [];

        foreach ($rows as $row) {
            $summary[(int) $row->group_id] = [
                'average' => round((float) $row->average_rating, 1),
                'count' => (int) $row->review_count,
            ];
        }

        return $summary;
    }
}
