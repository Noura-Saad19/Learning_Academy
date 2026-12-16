<?php

namespace Database\Seeders;

use App\Models\Course;
use App\Models\Review;
use Illuminate\Database\Seeder;

/**
 * The reviews the seeded courses start with.
 *
 * A course page with no reviews shows an empty section, and the admin's review
 * queue is empty too. This writes a few reviews per course, each from a student
 * who is actually enrolled in that course, published, with a rating and a body
 * that talks about the course it is attached to.
 *
 * Two things keep the rows consistent with the rest of the seed: the student is
 * taken from the course's own enrolments, so no review belongs to someone who
 * never signed up, and the pair is unique in the database, so a review cannot
 * appear twice for the same student and course. The body is written in the
 * course's own language.
 *
 * A course that already has a review is left alone, so reviews written on the
 * demo survive a reset.
 */
class ReviewSeeder extends Seeder
{
    /**
     * How many reviews a seeded course gets, at most.
     */
    public const REVIEWS_PER_COURSE = 3;

    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        // Two reviews are left waiting for the admin, so the moderation queue is
        // not empty on a fresh demo either. They are written from an enrolled
        // student of the same course, like the published ones.
        $pending = 2;

        foreach (Course::with(['category', 'students'])->get() as $course) {
            if ($course->reviews()->exists()) {
                continue;
            }

            $category = $course->category ? $course->category->name : 'Programming';
            $bodies = $this->bodies($category, $course->language);

            // Approved enrolments first: a review from someone whose request
            // was never accepted would read as a mistake on the page.
            $students = $course->students
                ->sortByDesc(function ($student) {
                    return $student->pivot->status === 'approve' ? 1 : 0;
                })
                ->values();

            $published = $students->take(count($bodies));

            foreach ($published->values() as $index => $student) {
                Review::create([
                    'student_id' => $student->id,
                    'course_id' => $course->id,
                    'rating' => $bodies[$index]['rating'],
                    'body' => $bodies[$index]['body'],
                    'status' => Review::PUBLISHED,
                    'created_at' => now()->subDays(($index + 1) * 6),
                    'updated_at' => now()->subDays(($index + 1) * 6),
                ]);
            }

            $waiting = $students->slice($published->count())->first();

            if ($pending > 0 && $waiting) {
                Review::create([
                    'student_id' => $waiting->id,
                    'course_id' => $course->id,
                    'rating' => 5,
                    'body' => $course->language === 'ar'
                        ? 'خلصت الكورس الأسبوع اللي فات وحبيت أقول إن التمارين هي اللي فرقت معايا. شكرًا.'
                        : 'I finished the course last week. The exercises are what made it stick for me, more than the reading. Thank you.',
                    'status' => Review::PENDING,
                    'created_at' => now()->subDays(2),
                    'updated_at' => now()->subDays(2),
                ]);

                $pending--;
            }
        }
    }

    /**
     * Review bodies for one category, in the course's language.
     *
     * @param  string  $category
     * @param  string|null  $language
     * @return array<int, array<string, mixed>>
     */
    private function bodies($category, $language)
    {
        if ($language === 'ar') {
            return [
                ['rating' => 5, 'body' => 'الشرح مرتب من أول درس، وكل درس يبني على اللي قبله. أنصح بالكورس لأي حد بيبدأ من الصفر.'],
                ['rating' => 4, 'body' => 'المحتوى مفيد والتمارين بتثبت اللي اتعلمته. كنت عايز وقت أكتر للجزء العملي في آخر درس.'],
                ['rating' => 5, 'body' => 'أفضل حاجة فيه إن كل درس قصير وواضح، قدرت أذاكر نص ساعة كل يوم وأخلص.'],
            ];
        }

        switch ($category) {
            case 'Medical':
                return [
                    ['rating' => 5, 'body' => 'The lessons go in the order you actually need them. I came in knowing the vocabulary badly and the first lesson fixed that before anything else was asked of me.'],
                    ['rating' => 4, 'body' => 'The case study at the end is the part worth the fee. I would have liked one more worked case to compare my reasoning against.'],
                    ['rating' => 5, 'body' => 'Clear, calm and short. I could do one lesson in a lunch break and still remember it the next day.'],
                ];

            case 'English':
                return [
                    ['rating' => 5, 'body' => 'I have studied these tenses before and still got them wrong in speech. Hearing the difference explained this way, and then practising out loud, is what changed it for me.'],
                    ['rating' => 4, 'body' => 'The vocabulary lesson was the most useful for work. The speaking lesson needs a partner, which I did not have, so I did that one twice on my own.'],
                    ['rating' => 4, 'body' => 'Good pace and no wasted words. The exercises are short enough that I actually finished them.'],
                ];

            default:
                return [
                    ['rating' => 5, 'body' => 'The first lesson gets the setup out of the way properly, which is where I usually give up. By the third lesson I had written something that worked on its own.'],
                    ['rating' => 4, 'body' => 'Well ordered and practical. I would like the last lesson to point at what to build next, because I finished it wanting a second course.'],
                    ['rating' => 5, 'body' => 'Short lessons, real examples, and the exercises are checked against something rather than left open. Exactly what I needed to start again.'],
                ];
        }
    }
}
