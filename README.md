# Learning Academy

Learning Academy is a bilingual training-academy site. Visitors find courses and request enrolment. Students track their requests and review courses they were approved for. Trainers manage requests for their own courses. Admins maintain the catalogue, manage enrolments and moderate reviews.

**Live demo:** <https://project-demo.alwaysdata.net/learning-academy/>. Every page is open, and the [demo accounts](#demo-accounts) below sign in with one click from each sign-in page.

[Developer docs](docs/README.md) · [Route reference](docs/routes.md)

[Demo accounts](#demo-accounts) · [Local setup](#local-setup) · [Load demo data](#load-demo-data) · [What each area does](#what-each-area-does) · [Tests and maintenance](#tests-and-maintenance)

## What it looks like

![The homepage](docs/screenshots/home.png)

*The homepage of the live demo: what the academy teaches, and the way in for a
visitor who has never been here.*

![The course catalogue](docs/screenshots/catalogue.png)

*The catalogue: filter by name, category, trainer or language, and open a course
to read what it covers and who teaches it.*

## Demo accounts

Run the [local setup](#local-setup) with `APP_ENV=local` and `php artisan migrate --seed` first. The same accounts are seeded by the local setup, and the deployed demo signs in with one click from each sign-in page. All three use the same password, and it passes the site's own password policy (twelve characters, mixed case, a number and a symbol), so a demo account looks like one a visitor could have made on the form.

| Role | Email | Password | Sign in at | Default page after sign-in |
| --- | --- | --- | --- | --- |
| Admin | `admin@learningacademy.test` | `DemoAcademy-2026!` | [`/dashboard/login`](https://project-demo.alwaysdata.net/learning-academy/dashboard/login) | `/dashboard` |
| Student | `student@learningacademy.test` | `DemoAcademy-2026!` | [`/student/login`](https://project-demo.alwaysdata.net/learning-academy/student/login) | `/student/enrollments` |
| Trainer | `trainer@learningacademy.test` | `DemoAcademy-2026!` | [`/trainer/login`](https://project-demo.alwaysdata.net/learning-academy/trainer/login) | `/trainer` |

The student address is already verified and has one pending, one approved and one rejected request. The trainer owns **Trainer Demo Workshop**, with one pending request and one approved student. The five regular seeded trainers and the sample students have no login password. The trainer's two sample students, `trainer-demo-pending@learningacademy.test` and `trainer-demo-approve@learningacademy.test`, are also records without passwords.

If you already have a local database, run `php artisan migrate`, then `php artisan db:seed --class=DemoTrainerSeeder` to add the trainer fixture without wiping your data. `APP_ENV` must be `local`. Reseeding does not restore the trainer's original password or reset a decision you already made. The reserved trainer identity signs in on a laptop, and on a deployed demo when `DEMO_MODE` is on; nowhere else, even if its record exists in the database. See [the trainer demo guide](docs/trainer-demo.md).


### The deployed demo (DEMO_MODE)

With `DEMO_MODE=true` each of the three sign-in pages carries a button that signs you in as its seeded demo account with one click, no password to type: a student, a trainer or an admin. The form carries nothing - no address, no hidden field - and posts only the name of the area; the account comes from `config/demo.php`, so no input can choose an email and any other name answers 404. While the flag is on, those accounts can use the site: a visitor adds a course, writes a coupon, decides an enrolment request and changes the academy's settings, and the cleanup below takes the visitor's work back out. Two changes are refused, because the next visitor would be locked out until that cleanup runs: a demo account's own password, address or name, and another account's way in when the account named is a demo one (an admin deleting, archiving or re-addressing the demo student or trainer). The refusal is answered inside the area the visitor is in - the trainer's own workspace, the dashboard, the student area - with a way back to that workspace, and signing out is always open. `App\Http\Middleware\DemoWriteGuard` holds the list.

A demo is open to strangers, so the state it starts in is not the state it stays in. `php artisan demo:clean` keeps it: it deletes the rows that were not there when the demo was recorded, puts back the rows a visitor changed, and deletes the pictures and lesson files a visitor uploaded - the uploader names every file it writes with a UUID, so a name that matches that pattern is a visitor's, and the pictures this repository ships are left alone. The demo's own rows keep their ids and their dates, so a run changes nothing a visitor can see and signs nobody out. It refuses to run unless `DEMO_MODE` is on, and it refuses when no copy has been recorded, so it can never decide that a real installation is all visitor rows. With the flag on the scheduler runs it hourly; one `schedule:run` entry from cron covers it.

**What the cleanup needs from you is a copy of the demo.** `php artisan demo:baseline` records every row the demo is made of, with its id and its contents, in the `demo_baseline` table. Run it once after the demo has been seeded and looks the way it should.

**Content added by hand is deleted by the next cleanup unless you record it.** The copy is the definition of what the demo is: a course, a coupon, a testimonial or an account added to the live demo after the copy was taken is, as far as `demo:clean` can tell, something a visitor left behind. So the order matters - change the demo, then `php artisan demo:baseline --fresh`, then let the schedule carry on. The same warning applies to `--fresh` itself: it records whatever is in the database at that moment, so run it when the demo looks right and not after a week of visitors.

Nothing on a schedule rebuilds the demo, but there is a command that does: `php artisan demo:reset`. It empties every table a visitor can write to, seeds the sample content and the demo accounts again, deletes the files a visitor uploaded, and records the result as the new copy. That is the way back when the copy itself has gone wrong - a new seeder, a new column, a copy taken at the wrong moment - or when the demo has drifted past what the cleanup can repair. It is deliberately **not** on a schedule: it changes every id, signs every visitor out and rewrites the dates on the site, so it is run by hand, at a moment when nobody is using the demo. On a database you do not care about, `php artisan migrate:fresh --seed` followed by `demo:baseline` does the same thing from nothing.

Before a site is used for real, change the demo accounts' passwords and set `DEMO_MODE=false`. With the flag off the demo sign-in route answers 404, the demo buttons disappear from the login pages, and the demo trainer fixture is never created. The old `/demo` address is a plain forward to the student sign-in page, with the flag on or off.

## Local setup

### 1. Check PHP and install dependencies

Use PHP 8.3 and Composer 2. From a terminal with Git installed:

```sh
git clone https://github.com/Noura-Saad19/Learning_Academy.git
cd Learning_Academy
php -v
php -m
composer --version
composer install
composer check-platform-reqs
```

The Laravel stack needs PHP's standard extensions, including Ctype, Fileinfo, Filter, Hash, Mbstring, OpenSSL, PDO, Session and Tokenizer. Keep cURL enabled: the locked PHP dependencies include a cURL requirement. The locked test dependencies also need DOM, XML and XMLWriter. Enable **GD** for image handling and the image tests, **`pdo_mysql`** for MySQL/MariaDB, and **`pdo_sqlite`** for SQLite and the test suite. ZIP is useful for Composer downloads. Use `composer check-platform-reqs` to catch any missing extension in the PHP CLI Composer is actually using.

On Windows with XAMPP, add the XAMPP PHP directory, typically `C:\xampp\php`, to `PATH`, reopen your terminal and use `where.exe php` to confirm it. Edit the `php.ini` reported by `php --ini` if you need to enable an extension. Restart Apache after editing its PHP configuration if you are using Apache.

### 2. Create `.env` and an app key

PowerShell:

```powershell
Copy-Item .env.example .env
php artisan key:generate
```

macOS/Linux or Git Bash:

```sh
cp .env.example .env
php artisan key:generate
```

Keep `APP_ENV=local`, set `APP_URL=http://127.0.0.1:8000`, and leave `MAIL_MAILER=log` for demo work. Use the same host and port in the browser so signed links work. Don't check `.env` into Git or regenerate the key for an existing installation just to add demo data.

### 3. Choose a database

**MySQL/MariaDB with XAMPP:** Start MySQL from the XAMPP control panel. Start Apache if you want to use [phpMyAdmin](http://localhost/phpmyadmin) to create an empty database named `learning_academy`. Or run `CREATE DATABASE learning_academy CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;` in your MySQL client. Apache is not needed if you serve the app with Artisan. Set these in `.env`, adjusting the port and credentials to match your installation:

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=learning_academy
DB_USERNAME=root
DB_PASSWORD=
```

**SQLite:** No database server is required. Create a local file with `New-Item -ItemType File database/database.sqlite` in PowerShell or `touch database/database.sqlite` in macOS/Linux or Git Bash. Set these in `.env`:

```dotenv
DB_CONNECTION=sqlite
DB_DATABASE=/absolute/path/to/Learning_Academy/database/database.sqlite
```

On Windows use your real absolute path, for example `C:/projects/Learning_Academy/database/database.sqlite`. If you previously cached your environment settings, clear them before running the next step. The root `learning_academy.sql` is an older snapshot; don't import it as part of a fresh setup. Current schema and sample data come from migrations and seeders.

### 4. Link storage, migrate, seed and start the site

```sh
php artisan config:clear
php artisan storage:link
php artisan migrate --seed
php artisan serve --host=127.0.0.1 --port=8000
```

`storage:link` creates `public/storage` for Laravel's public disk. If it already exists and points to `storage/app/public`, leave it in place. Course and trainer photos use `public/uploads` directly and do not depend on the symlink. Keep `storage`, `bootstrap/cache` and the upload directories writable. Preserve the case of `public/uploads/Courses` on Linux. Use the [demo logins](#demo-accounts) or open the [public homepage](http://127.0.0.1:8000).

The styles and scripts the pages use are already checked in. Node is only needed if you work on the Laravel Mix sources (`npm install`, then `npm run dev`); editing a served file under `public/` doesn't require a rebuild.

### 5. Try an email flow locally

With `MAIL_MAILER=log`, open `storage/logs/laravel.log` after a registration or a password-reset request. The generated link is in the log. Use a throwaway address when experimenting with account changes. Use a sandbox SMTP provider only if you need actual mail transport; set `MAIL_MAILER=smtp` and its `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, and `MAIL_ENCRYPTION` settings as required. The fictional demo trainer address doesn't receive password-reset mail, even locally.

## Load demo data

| Goal | Command |
| --- | --- |
| Install pending migrations without loading demo data | `php artisan migrate` |
| Install schema and seed a new local copy | `php artisan migrate --seed` |
| Add the normal demo fixtures to a migrated local database | `php artisan db:seed` |
| Add only the local trainer fixture | `php artisan db:seed --class=DemoTrainerSeeder` |
| Start over on a disposable demo database | `php artisan migrate:fresh --seed` |

**`migrate:fresh --seed` drops all tables in the configured database.** Check the `.env` database name or path before running it. Do not use it on a database with data you need to keep. It does not reset uploaded files. A regular reseed isn't a reset either: `AdminSeeder` and `DemoTrainerSeeder` preserve an existing password, while `DemoStudentSeeder` resets its specific fixture to the published password and marks it verified. Existing decisions are not cleared by reseeding.

`DatabaseSeeder` runs the following classes in order. Seed rows are illustrative, not real student or trainer data.

| Seeder | What it creates on a fresh local database |
| --- | --- |
| `AdminSeeder` | The demo admin account |
| `SettingSeeder` | The academy's row: its name, logo, favicon, contact information, map and social links. Runs only when that row is missing, so a name edited on the dashboard survives a reseed |
| `CategorySeeder` | Programming, Medical and English |
| `TrainerSeeder` | Five catalogue trainers with photos and no sign-in credentials |
| `CourseSeeder` | Six English-language courses per category, with sample descriptions and prices |
| `StudentSeeder` | Forty sample student records with no passwords, with fixed names and addresses rather than generated ones, so a reset produces the same people every time |
| `CourseStudentSeeder` | Twenty pending requests using distinct student/course pairs |
| `DemoStudentSeeder` | The verified demo student and three requests with distinct statuses |
| `DemoTrainerSeeder` | A separate local-only trainer, one course, and two student records with one pending and one approved enrolment |
| `DemoActivitySeeder` | What the other seeders leave empty: four coupons in their four states, a payment and an invoice for every confirmed place, three waiting-list rows, three inbox enquiries with two replies, a question and its answer on a course, a finished course with its certificate, four rejection reasons and four activity entries |
| `TestmonialSeeder` | Three homepage testimonials |
| `SiteContentSeeder` | Homepage banner copy |

A fresh local seed has **19 courses, 6 trainer records, 43 student records and 25 enrolment rows** (22 pending, 2 approved, 1 rejected). It does not seed course reviews or removal history. To try a review, sign in as the demo student, write one for the approved course, then publish it as the admin.

### Try the trainer dashboard with many requests

This optional script generates the larger trainer demo. It is not an Artisan command or a standalone tracked file. **Use a fresh, disposable SQLite database.** The script writes to the database in `.env` using Laravel's current configuration; it does not check that you selected SQLite. Complete the local setup through `php artisan migrate --seed` with `APP_ENV=local` first. Stop if that database contains anything you need to keep.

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

## What each area does

| Area | Start here | What you can do |
| --- | --- | --- |
| Public catalogue | `/`, `/category/{id}`, `/category/{id}/course/{c_id}` | Browse active courses by category; filter by course name, trainer or teaching language; read the description, price and published ratings; request enrolment. The homepage also shows academy information and testimonials. |
| Contact and newsletter | `/contact` and the site footer | Send a contact message or subscribe. Messages are stored in `messages`; there is no inbox screen. A normalized subscription email is stored once. |
| Student account | `/student/register`, `/student/login`, `/student/enrollments`, `/student/profile` | Verify your address, track and filter your own requests, cancel pending requests, and write or edit a review for an approved course. Edit your name, email or speciality and change your password. A changed email must be verified again. Start password recovery at `/student/password/forgot`. |
| Trainer workspace | `/trainer/login`, `/trainer`, `/trainer/courses/{course}`, `/trainer/profile` | See assigned courses, view approved rosters, report concerns about pending requests on your own courses, and edit your own profile or password. You can't view another trainer's roster, decide a request or moderate reviews. |
| Admin dashboard | `/dashboard/login`, `/dashboard`, `/dashboard/cats`, `/dashboard/trainers`, `/dashboard/courses`, `/dashboard/students` | Manage catalogue records and students, use search and filters on the lists, view dashboard counts, archive courses or students, and manage your own profile at `/dashboard/profile`. A course in `/dashboard/courses` is in one of three states - active, waiting for approval, archived - and a course waiting for approval has no public page to open until an admin approves it. |
| Admin queues | `/dashboard/requests`, `/dashboard/reviews`, `/dashboard/waiting-list` | Answer enrolment requests and reverse answers when needed. Publish or reject student reviews. See who is waiting for a place on each full course, in order, and offer the next place or take somebody off a queue by hand. Search, narrow and page through the queues. |
| Academy settings | `/dashboard/settings/academy` | Edit the academy's name, logo, favicon, contact details, social links and the rules its payments follow. The name here is the only one the site uses. |
| Rejection reason settings | `/dashboard/settings/rejection-reasons` | Manage and order reasons in English and Arabic. |
| Paying for a place | `/pay/{payment}` (signed link, sent by email) | See the fee, apply a coupon, pay it through Paymob, and read what happened to it. See [Payments](#payments). |
| Revenue and coupons | `/dashboard/revenue`, `/dashboard/coupons` | Read what the academy earned over a period, per course and per trainer, what is still owed and what ran out; write the codes that take something off a fee. A code whose end date has already passed is refused when it is saved, because it would never work. See [Payments](#payments). |
| Activity log | `/dashboard/activity` | Read the record of what admins have done: who, what kind of change, when, and what moved field by field. Narrow it by who did it, by kind of action, by period, or to one record. Entries are append-only: nothing in the dashboard can edit or delete one. |
| Notifications | the bell in every signed-in header, `/student/notifications`, `/dashboard/notifications`, `/trainer/notifications` | Read what the academy has told you, newest first. The bell counts what you have not opened yet. See [Notifications](#notifications). |

The Arabic/English switch changes the interface and layout direction, and sends you back to the page you clicked it on: the browser's `Referer`, checked to be this site and a page rather than one of the JSON endpoints (the student and dashboard areas poll a notification feed), and the area's own start page when there is no usable one. The session's "last address" is not used, because in the student area that is the feed. A course's **teaching language** is separate metadata: choosing Arabic on a course does not translate its title or description. Catalogue text is stored as entered. Blade renders the pages; form and list scripts add in-place updates where implemented. Admin, trainer and student access use separate session guards. The four admin management lists and both admin queues show 15 rows per page. The public category list is not paginated.

### Enrolment, reviews and history

- Asking for a place is an account action: a signed-in student with a confirmed address asks for it from the course page, and the request is written against that account, one `pending` row per course and student. A duplicate pair does not create a second request, a closed account cannot ask for anything new, and the request is rate-limited. Nothing on the public site creates one: there is no public enrolment form, and a visitor who wants a place registers first.
- Only an admin can answer a pending request. A trainer can send the admin an internal report on their own pending request with a reason and note; it leaves the request pending and sends no student email. The database states are `pending`, `approve` and `reject`. An admin can also reverse a decision. A changed decision emails the student. Rejecting requires a reason, from Settings or in the admin's own words, and a rejection without one is refused rather than recorded; the student reads the reason on `/student/enrollments` behind a **Why?** button and in the decision email, and reversing the rejection to an approval clears it. The original wording in both languages is saved at decision time, so editing or deleting a reason in Settings changes future choices only. A saved request or decision stands even if mail fails. A new request attempts a receipt to the student and sends individual notices to admins.
- An approved student can rate a course 1 to 5 and write a review. A new or edited review is pending; only published reviews appear on the public site and count toward ratings. Homepage testimonials are separate seed content.
- A full course turns nobody away: a student joins its waiting list from the course page and is told when a place opens. The place is held for the person who has waited longest for 48 hours (`WAITING_LIST_OFFER_HOURS`), and if they do not take it the place goes to the next person. See [the waiting-list flow](docs/flows/waiting-list.md).
- Archiving a course removes it from the public catalogue and stops new enrolments without deleting its history. Archiving a student keeps their existing requests and stops that account asking for anything new. Admins can unarchive either. A student can withdraw their own pending request; an admin can remove an enrolment and leave a history entry with the previous state and who removed it.
- Hard deletes have dependency checks: a category or trainer with courses, or a course or student with enrolment rows, cannot be deleted through the admin UI. A successful hard delete of a course or student also removes its reviews. Removal logs preserve snapshots even after a related record is deleted.

### The record of what was done

Every change the dashboard makes is written to `audit_entries` as it happens: the admin who made it, what kind of change it was, the record it was made to, and the fields that moved with their value before and after. The page at `/dashboard/activity` reads that record, and its filters are the four questions somebody asks of a log: who did it, what kind of change, over what period, and what does this one record's history say.

Nothing in the dashboard can change the record. There is no route on the page but the read, the model refuses an update or a delete, and no setting turns the record off. A password change is recorded as a change and never as the two values, and a replaced photo is recorded as "changed" rather than as the generated file name. A student's own pages and the trainer's workspace are not in this log: it is the dashboard's record. [The activity log](docs/flows/activity-log.md) has the details, including how a new admin screen is covered without anybody remembering to call anything.

### Activate a regular trainer

Catalogue trainers aren't given a shared password. Confirm the trainer's email independently and find their ID in the admin trainers list. Run `php artisan academy:trainer-email TRAINER_ID trainer@example.com` with their actual details. The command won't replace an existing linked address and doesn't send email. The trainer requests their own password link at `/trainer/forgot-password`, then signs in at `/trainer/login`. This is separate from the local demo account.

## Notifications

One event writes one notice per reader: a row in that reader's bell and an email, in the reader's own language. The row is written before the mail is attempted, so a mail server that is down cannot cost anyone the notice.

| Event | Who is told |
| --- | --- |
| A student asks for a place | The course's trainer and every admin |
| An admin answers a request | The student |
| A student is removed from a course | The student and the trainer, never the person who did it |
| A student submits or edits a review | Every admin, because the review waits for moderation |
| A review is published or rejected | The student |
| A payment settles | The student, and every admin |
| A payment fails | The student |
| A pay link expires while the money is still owed | The student |
| A trainer asks for a password link | The trainer, in the bell; the link itself travels only in the email |

The bell sits in the three signed-in headers and shows the number of rows that reader has not opened. Opening the notifications page marks the rows it shows as read, and the button on it clears the rest. A student whose account was archived keeps their rows but is not emailed again. Read rows older than 90 days are pruned by `academy:prune-notifications`.

**Live push.** With `PUSHER_APP_ID`, `PUSHER_APP_KEY`, `PUSHER_APP_SECRET` and `PUSHER_APP_CLUSTER` set, the bell refreshes the moment a notice is written instead of on its next poll. Nothing is installed for it: the server talks to Pusher over its HTTP API (`App\Support\PushNotifications`), and the page loads Pusher's client from jsDelivr, which the security policy already allows. Two things belong to this feature and are easy to miss when switching it on. The page signs its private channel through `POST /notifications/push-auth` (`App\Http\Controllers\PushAuthController`), which authorises only the channel of the reader who is signed in, whichever of the three guards that is. And the security policy names the `eu` Pusher hosts in `connect-src`; a different cluster means changing those names in `app/Http/Middleware/SecurityHeaders.php` together with `PUSHER_APP_CLUSTER`.

## Payments

A place is paid for when it is asked for. Submitting a request writes the `pending` enrolment **and** a `payments` row for the course fee, and the confirmation email carries a signed pay link. The academy's approval is still what decides capacity and eligibility; it is not what decides whether the money was paid.

- The amount comes from `courses.price` and is stored in the payment in piasters (minor units), which is what the gateway is asked for. No form or address can say what a place costs.
- Every amount on the site is written by `App\Support\Money`, in the currency the academy charges in: "4,299 EGP" on the catalogue, the course page, the admin list and the emails, "4,299.00 EGP" on the payment page and the pay button, and "ج.م" for an Arabic reader. That class is the one place that decides it, and `App\Support\PaymentRules` is the one place that decides the code: the academy settings page writes it to the settings row, and `PAYMENT_CURRENCY` is what a site that never saved one uses.
- The pay link is a signed URL with an expiry, tied to one payment. It stops working when it expires, and it cannot be guessed from an id.
- Paying goes through Paymob's Intention API: the page creates an intention and sends the student to Paymob's hosted checkout. Card details never reach this application.
- **Only a verified callback marks a payment paid.** Paymob signs the transaction with the account's HMAC secret over twenty named fields; the callback is checked before anything in it is believed. Coming back to the success address proves nothing and changes nothing.
- An unpaid request holds its place for the seat hold set on the academy settings page (`PAYMENT_SEAT_HOLD_HOURS` until somebody saves one, default 48, `0` for no hold at all), and the pay link works for the pay-link window set beside it. When the window runs out the place goes back to the course and the payment reads "unpaid - place released"; the request itself stays, so nobody is quietly rejected. A confirmed student is never dropped by this, and a paid request never loses its place.
- The admin request queue and the student's course list show the payment state beside the enrolment, and the queue can be narrowed to the unpaid ones.
- The money tells the people it concerns: the student hears that a payment went through, that it did not, or that the link they were emailed has run out, and every admin hears that a payment came in. A repeated callback for the same transaction is not a second payment, so it is not a second notice.
- **A coupon is a rule, not a price.** The student enters a code on the pay page; `App\Support\CourseFee` is still the only place that works out what a place costs, so the discounted amount is the amount the payment holds and the amount the gateway is asked for. One code per payment, one use per student, and a code that has run out, expired or belongs to another course is refused with a sentence rather than a generic failure. A code worth the whole fee is refused too: a charge of nothing cannot go through the gateway, so that student is enrolled by hand.
- **The revenue report reads the payments table** through `App\Support\RevenueReport`: collected, refunded, kept, still owed (the link still works), ran out (it does not, so a new link is needed before chasing) and what the codes gave off, per course and per trainer over a period the admin picks.

### Trying it locally

Set `PAYMOB_MODE=test` and leave the keys empty: the pay page then says online payment is not set up, and the test button below the fee records the payment so the rest of the flow can be walked through. With test keys filled in, the Pay button asks Paymob for a real test intention and the browser lands on Paymob's test checkout (test cards are on Paymob's [test credentials](https://developers.paymob.com/paymob-docs/developers/test-credentials) page).

The test button is registered only when `PAYMOB_MODE` is not `live`, and the controller refuses it again in live mode. A live site has no way to mark a payment paid except Paymob's own callback, so `APP_URL` must be a public HTTPS address that Paymob can reach, and the same address must be set as the integration's webhook in the Paymob dashboard.

| Variable | What it is |
| --- | --- |
| `PAYMOB_MODE` | `test` or `live`. Decides which keys are in use and whether the test button exists. |
| `PAYMOB_SECRET_KEY` | The account's Secret Key. The Intention API authenticates with `Authorization: Token <secret key>`, not with the older API key. |
| `PAYMOB_PUBLIC_KEY` | The Public Key, used in the checkout address the browser is sent to. |
| `PAYMOB_INTEGRATION_ID` | The integration id for the payment methods this account takes. Its test/live value must match the keys. |
| `PAYMOB_HMAC_SECRET` | The HMAC secret the callbacks are signed with. Without it every callback is refused. |
| `PAYMOB_BILLING_PHONE` | Optional. Paymob refuses an intention without a billing phone number. The student's own mobile number is used first, then this, then the academy's number from the settings. |
| `PAYMENT_CURRENCY` | The fallback currency, used until one is saved on `/dashboard/settings/academy`. Default `EGP`. |
| `PAYMENT_SEAT_HOLD_HOURS` | The fallback seat hold, used until one is saved on the settings page. `0` means no hold at all. |
| `PAYMENT_LINK_HOURS` | The fallback pay-link window, used until one is saved on the settings page. Default 72. |

### What has to be running

Five commands are scheduled in `app/Console/Kernel.php`, and a site needs one cron entry - `* * * * * cd /path/to/site && php artisan schedule:run` - for any of them to happen. What stops without it:

| Command | When | What silently stops |
| --- | --- | --- |
| `payments:release-expired` | every five minutes | Places held by unpaid requests past their window stay held. Reading a page works the answer out on its own, so a released place still shows as released - but the seat is not actually free for the next student. |
| `payments:expire-links` | every five minutes | Nobody is told their pay link ran out while the money is still owed, so the request waits on a student who cannot pay. |
| `academy:offer-waiting-places` | every five minutes | **A seat that frees up is never offered to the waiting list.** The queue stays where it is until an admin offers the place by hand from `/dashboard/waiting-list`. |
| `academy:prune-notifications` | daily, 02:00 | Read notifications older than 90 days accumulate; nothing breaks, the table grows. |
| `academy:prune-unverified-students` | daily, 02:30 | Student accounts that never verified their address stay, and their addresses stay taken. |

### The queue

Every notification in `app/Notifications` is queued, which is what keeps a slow or broken mail server from turning a saved decision into an error page. `QUEUE_CONNECTION` is `sync` in `.env.example`, so on a single server with the default nothing else is needed and each notice is written and mailed inside the request.

The moment `QUEUE_CONNECTION` is set to `database` or `redis`, a worker has to be running - `php artisan queue:work --tries=3` under supervisor or systemd - or **the bells and the emails stop silently**: no error page, no log line a reader would see, nothing arrives. `database` also needs the `jobs` and `failed_jobs` tables, which `php artisan queue:table && php artisan migrate` creates.

## Tests and maintenance

```sh
php -d memory_limit=512M vendor/bin/phpunit
```

The feature suite uses an in-memory SQLite database, array mail and local test fixtures. Keep `pdo_sqlite` and GD enabled and generate an `APP_KEY` as above. It exercises public forms, sign-in and recovery, role scoping, list filters, profiles, moderation, enrolment, archive/removal, locale behavior, seeders and upload actions. See [testing](docs/testing.md) for setup and fixture notes.

| Command | Purpose |
| --- | --- |
| `php artisan route:list` | List routes for the running checkout. |
| `php artisan auth:clear-resets trainers` | Clear expired tokens from the trainer reset broker. |
| `php artisan payments:release-expired` | Release the places held by unpaid requests whose window has run out. |
| `php artisan payments:expire-links` | Tell the students whose pay link has expired while the money is still owed. |
| `php artisan demo:baseline` | Record what the demo is made of, so the cleanup can keep it. `--fresh` replaces an earlier copy. |
| `php artisan demo:clean` | Remove what visitors added and put back what they changed. Refuses without a copy, and without `DEMO_MODE`. |

## Stack and deployment notes

Laravel 12 and Blade, PHP 8.3, MySQL/MariaDB or SQLite, Bootstrap 4 on the front site and Bootstrap 5 in the admin area. The application uses Laravel session guards, synchronous mail, and GD for trainer photo processing. The catalogue and dashboards are server-rendered. Sanctum's `/api/user` route is present, but there is no course or enrolment API.

### Rolling back

The live install is a git checkout plus a `composer install`, so a rollback is a
checkout of the previous commit and the same install again; no release tarball
is kept. [docs/rolling-back.md](docs/rolling-back.md) has the commands and the
two things that do not travel with the code (migrations, uploaded files).

### Security headers and the session cookie

Every response carries `Strict-Transport-Security`, `Content-Security-Policy`, `X-Frame-Options`, `X-Content-Type-Options` and `Referrer-Policy`, set in one place (`app/Http/Middleware/SecurityHeaders.php`). The session cookie is `HttpOnly`, `SameSite=Lax` and `Secure`; `SESSION_SECURE_COOKIE=false` is the one setting to change for an install genuinely served over plain http on a host that is not localhost.

The policy is a starting point, not the end state: `script-src` still allows `'unsafe-inline'` and `https://cdn.jsdelivr.net`, because the Blade pages carry inline scripts and the dashboard loads Bootstrap from that CDN. Removing them means moving those scripts into files and serving Bootstrap from `public/`, which is a change of its own. Everything else is closed: no object embeds, no framing by another site, forms may only post here, and every source is named rather than wildcarded. `connect-src` names the two `eu` Pusher hosts (`wss://ws-eu.pusher.com` and its SockJS fallback), which is what the optional live notification push connects to from the page; the client script itself comes from the jsDelivr source `script-src` already allows, so that directive did not have to widen for it.

The app is on Laravel 12 and `composer audit` reports no advisories; review the dependency tree again before using real student data. Do not load these demo accounts or use `APP_ENV=local` on a public deployment. Serve only `public/`, use HTTPS and `APP_DEBUG=false`, set `APP_URL` to the real origin, configure secure session cookies and mail, and deploy with `php artisan migrate` rather than a demo seed. A course picture is held to two megabytes and 3000 pixels on a side, and anything over 1600 pixels on its long side is shrunk to that when it is stored (`Course::IMAGE_*`); the dashboard's course form and the trainer's form use the same limits. Uploaded photos are on the application's disk under `public/uploads`, and **every uploaded lesson video, file and handout is under `storage/app/lessons`** - a private disk the web server never serves, read only by the authorised route in `LessonFileController`. Back up both. A restore that takes the database and `public/uploads` but not `storage/app/lessons` brings back a site whose lessons are all listed and none of them open, because the rows still point at files that are gone. A multi-server deployment needs shared session and rate-limit storage and a plan for sharing uploads.

## Developer docs

Start with the [docs index](docs/README.md). The detailed references cover [architecture](docs/architecture.md), [database schema and relationships](docs/data-model.md), [route methods and guards](docs/routes.md), [roles and permissions](docs/roles-and-permissions.md), [enrolment and mail](docs/flows/enrolment.md), [reviews](docs/flows/reviews.md), and [archiving and enrolment removal](docs/flows/deletion.md).
