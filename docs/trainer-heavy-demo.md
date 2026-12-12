# The heavy trainer demo

Fills the trainer workspace with a real workload: hundreds of courses, thousands of requests and a slice of reviews, so the queue, the filters and the roster can be looked at with something behind them. It is not an Artisan command or a tracked file. You save the script below, run it by hand against a database you are happy to lose, and delete it afterwards.

**Use a fresh, disposable SQLite database.** The script writes to the database in `.env` using Laravel's current configuration; it does not check that you selected SQLite. Complete the local setup through `php artisan migrate --seed` with `APP_ENV=local` first. Stop if that database contains anything you need to keep.

Expand the code below and save it as `trainer-heavy-demo-seed.php` in the **repository root**, next to `artisan`. Do not commit the local file. From that directory, run one of these:

| Mode | Command | Courses for the demo trainer | Requests for that trainer (pending / approved / rejected) | New sample students | Reviews |
| --- | --- | ---: | ---: | ---: | ---: |
| Regular | `php trainer-heavy-demo-seed.php` | 41 | 202 (63 / 109 / 30) | 175 | 108 |
| Stress | `php trainer-heavy-demo-seed.php --stress` | 400 | 2,002 (621 / 1,081 / 300) | 2,000 | 1,080 |

Request totals include the two rows from `DemoTrainerSeeder`; the script adds 200 or 2,000 rows respectively. The script prints the counts when it finishes. It can take longer in stress mode because it hashes a password for every sample student. The generated, verified student accounts use `student0001@example.test` through `student0175@example.test` (regular) or `student2000@example.test` (stress), with password `password`. They sign in at `/student/login` and open `/student/enrollments`. These are fictional accounts for this disposable database only.

Sign in as the demo trainer at `/trainer/login` after the run. A second run stops if the trainer already has more than 20 courses. To try the other mode, use a separate freshly seeded SQLite file. When finished, remove your local `trainer-heavy-demo-seed.php` file and switch `.env` back to your normal development database.

<details>
<summary>Show the local trainer demo script</summary>

```php
<?php

/**
 * Loads a heavy, realistic dataset onto the demo trainer, for looking at the
 * trainer dashboard with a real workload behind it.
 *
 * Not a checked-in seeder: run it by hand, from the repository root, after
 * `php artisan migrate --seed`:
 *
 *     php trainer-heavy-demo-seed.php            # 40 courses, 200 requests
 *     php trainer-heavy-demo-seed.php --stress   # 400 courses, 2000 requests
 *
 * It writes to whatever database the app is configured for, so point it at a
 * local sqlite file or a throwaway database. Running it twice does nothing:
 * the second run sees the courses and stops.
 */

require __DIR__.'/vendor/autoload.php';

$app = require __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Category;
use App\Models\Course;
use App\Models\Review;
use App\Models\Student;
use App\Models\Trainer;
use App\Support\LocalTrainerDemo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

$stress = in_array('--stress', $argv, true);

$trainer = Trainer::where('email', LocalTrainerDemo::EMAIL)->first();

if (! $trainer) {
    fwrite(STDERR, "No demo trainer. Run `php artisan migrate --seed` with APP_ENV=local first.\n");
    exit(1);
}

if ($trainer->courses()->count() > 20) {
    echo "The demo trainer already has {$trainer->courses()->count()} courses; nothing to do.\n";
    exit(0);
}

mt_srand(20261212);

$category = Category::firstOrCreate(['name' => 'Programming']);
$images = glob(__DIR__.'/public/uploads/Courses/*.png') ?: [__DIR__.'/public/uploads/Courses/11.png'];
$img = fn () => basename($images[array_rand($images)]);

$courseNames = [
    'Laravel Fundamentals', 'Advanced JavaScript', 'React for Beginners', 'UI/UX Design Essentials',
    'Digital Marketing Bootcamp', 'Data Analysis with Excel', 'Python for Data Science', 'SQL and Databases',
    'Node.js API Development', 'Flutter Mobile Apps', 'Photoshop for Designers', 'Figma Prototyping',
    'Business English', 'IELTS Preparation', 'Project Management Basics', 'Agile and Scrum',
    'Cybersecurity Essentials', 'Cloud Computing with AWS', 'Docker and Containers', 'Git and Version Control',
    'HTML and CSS from Scratch', 'Vue.js in Practice', 'PHP Unit Testing', 'REST API Design',
    'Content Writing for the Web', 'Social Media Management', 'SEO Foundations', 'Google Analytics',
    'Video Editing with Premiere', 'Motion Graphics with After Effects', 'Public Speaking', 'Technical Interview Prep',
    'TypeScript Deep Dive', 'Accessibility for the Web', 'Performance Optimisation', 'Graphic Design Principles',
    'Mobile UI Patterns', 'Product Management Intro', 'Freelancing and Client Work', 'Portfolio Building',
];

$firstAr = ['أحمد','محمود','مصطفى','سارة','نور','ياسمين','كريم','عمر','هبة','منى','خالد','يوسف','دعاء','إيمان','طارق','رنا','أمير','سلمى','حسام','ليلى','زياد','مريم','أيمن','نهى','شريف','فاطمة','بلال','جنى','رامي','هدى','سيف','ملك','عمرو','أمنية','حسن','روان','مازن','بسمة','علاء','شيماء'];
$lastAr = ['حسن','إبراهيم','السيد','عبد الله','فؤاد','مصطفى','الشريف','عبد الرحمن','كمال','سعيد','النادي','شعبان','عزت','حجازي','منصور','فهمي','الديب','غنيم','صابر','خليل','الطحاوي','بدوي','سالم','قنديل','الزيات','مرسي','عبد العال','حمدي','رشدي','الحلواني'];

$reviewBodies = [
    'الشرح واضح جدًا والمشاريع بتخلي الواحد يفهم عملي.',
    'استفدت من الكورس، بس كنت عايز وقت أكتر للأسئلة.',
    'أفضل كورس أخدته لحد الآن، المدرب بيفصل كل نقطة.',
    'المحتوى كويس لكن الوتيرة سريعة شوية للمبتدئين.',
    'التطبيق العملي في آخر كل جلسة هو اللي فرق معايا.',
    'Great pace and the assignments actually build on each other.',
    'The trainer answers every question, even after the session.',
    'Good content, but I wish the slides were shared before each class.',
];

$courseTarget = $stress ? 400 : 40;
$requestTarget = $stress ? 2000 : 200;
$studentTarget = $stress ? 2000 : 175;

$now = Carbon::now();

DB::transaction(function () use ($trainer, $category, $img, $courseNames, $firstAr, $lastAr, $reviewBodies, $courseTarget, $requestTarget, $studentTarget, $now) {
    $existing = $trainer->courses()->pluck('name')->all();

    foreach ($courseNames as $name) {
        if (in_array($name, $existing, true)) {
            continue;
        }
        $trainer->courses()->create([
            'category_id' => $category->id,
            'name' => $name,
            'language' => Course::DEFAULT_LANGUAGE,
            'small_desc' => 'A practical course for students who want to build real projects.',
            'desc' => 'Weekly sessions, a project every two weeks, and a final portfolio piece reviewed by the trainer.',
            'price' => mt_rand(8, 60) * 100,
            'img' => $img(),
            'created_at' => $now->copy()->subDays(mt_rand(20, 400)),
            'updated_at' => $now->copy()->subDays(mt_rand(1, 19)),
        ]);
    }

    // Pad the catalogue up to the target with numbered courses.
    for ($i = $trainer->courses()->count(); $i < $courseTarget; $i++) {
        $trainer->courses()->create([
            'category_id' => $category->id,
            'name' => sprintf('Course %03d', $i),
            'language' => Course::DEFAULT_LANGUAGE,
            'small_desc' => 'A course in the catalogue, used to fill out a large list.',
            'desc' => 'A course in the catalogue.',
            'price' => mt_rand(8, 60) * 100,
            'img' => $img(),
        ]);
    }
    $courses = $trainer->courses()->get();

    $students = [];
    for ($i = 1; $i <= $studentTarget; $i++) {
        $email = 'student'.str_pad((string) $i, 4, '0', STR_PAD_LEFT).'@example.test';
        if (Student::where('email', $email)->exists()) {
            continue;
        }
        $students[] = Student::create([
            'name' => $firstAr[array_rand($firstAr)].' '.$lastAr[array_rand($lastAr)],
            'email' => $email,
            'password' => bcrypt('password'),
            'email_verified_at' => $now->copy()->subDays(mt_rand(1, 300)),
        ]);
    }

    // Popular courses get more requests, so the list is not evenly spread.
    $weights = [];
    foreach ($courses as $course) {
        $weights[] = mt_rand(1, 8);
    }
    $totalWeight = array_sum($weights);

    // Two thirds approved, one third still waiting, a tenth refused.
    $statuses = array_merge(
        array_fill(0, (int) round($requestTarget * 0.31), 'pending'),
        array_fill(0, (int) round($requestTarget * 0.54), 'approve'),
        array_fill(0, (int) round($requestTarget * 0.15), 'reject')
    );
    for ($i = count($statuses) - 1; $i > 0; $i--) {
        $j = mt_rand(0, $i);
        [$statuses[$i], $statuses[$j]] = [$statuses[$j], $statuses[$i]];
    }

    $rows = [];
    $used = [];
    $index = 0;
    while ($index < count($statuses)) {
        $roll = mt_rand(1, $totalWeight);
        $running = 0;
        $pick = 0;
        foreach ($weights as $at => $weight) {
            $running += $weight;
            if ($roll <= $running) {
                $pick = $at;
                break;
            }
        }

        $course = $courses[$pick];
        $student = $students[array_rand($students)];
        $key = $course->id.'-'.$student->id;
        if (isset($used[$key])) {
            continue;
        }
        $used[$key] = true;

        $status = $statuses[$index];
        // Waiting requests skew recent, but a few are months old and still waiting.
        $days = $status === 'pending' ? mt_rand(0, 95) : mt_rand(20, 150);
        $at = $now->copy()->subDays($days)->subMinutes(mt_rand(0, 1439));
        $rows[] = [
            'course_id' => $course->id,
            'student_id' => $student->id,
            'status' => $status,
            'created_at' => $at,
            'updated_at' => $at->copy()->addHours($status === 'pending' ? 0 : mt_rand(1, 48)),
        ];
        $index++;
    }

    foreach (array_chunk($rows, 400) as $chunk) {
        DB::table('course_student')->insert($chunk);
    }

    // Reviews on a slice of the approved enrolments.
    $approved = array_values(array_filter($rows, fn ($row) => $row['status'] === 'approve'));
    shuffle($approved);
    $reviewStatuses = array_merge(
        array_fill(0, (int) round(count($approved) * 0.6), Review::PUBLISHED),
        array_fill(0, (int) round(count($approved) * 0.25), Review::PENDING),
        array_fill(0, (int) round(count($approved) * 0.15), Review::REJECTED)
    );

    foreach (array_slice($approved, 0, count($reviewStatuses)) as $at => $row) {
        Review::create([
            'student_id' => $row['student_id'],
            'course_id' => $row['course_id'],
            'rating' => mt_rand(3, 5),
            'body' => $reviewBodies[array_rand($reviewBodies)],
            'status' => $reviewStatuses[$at],
            'created_at' => $row['updated_at']->copy()->addDays(mt_rand(1, 20)),
            'updated_at' => $row['updated_at']->copy()->addDays(mt_rand(21, 40)),
        ]);
    }
}, 3);

$counts = DB::table('course_student')
    ->join('courses', 'courses.id', '=', 'course_student.course_id')
    ->where('courses.trainer_id', $trainer->id)
    ->select('course_student.status', DB::raw('count(*) as total'))
    ->groupBy('course_student.status')
    ->pluck('total', 'status');

echo 'Demo trainer '.$trainer->email.': '
    .$trainer->courses()->count().' courses, '
    .'requests '.json_encode($counts, JSON_UNESCAPED_UNICODE)
    .', reviews '.Review::count().PHP_EOL;
```

</details>

