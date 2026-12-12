# Learning Academy

A course catalogue for a small training academy, built with Laravel. Visitors browse courses by category, open a course and send an enrolment request. Staff sign in to a dashboard to manage categories, trainers, courses and students, and to answer the requests that come in.

Everything the public pages show (courses, trainers, testimonials, the homepage banner, the site's contact details) comes from the database and is filled by seeders with fake data, so the project runs on a clean machine with no real content.

Demo video: https://www.linkedin.com/posts/nourasaad19_laravel-mysql-backendwebdevelopment-activity-6965937416071254017-aJ4J

## What the site does

### Public pages

- **Homepage** (`/`): the banner stored in `site_contents`, the number of courses, trainers and students, the three newest courses, and the testimonials.
- **Category page** (`/category/{id}`): every course in that category, with a search box (`?q=`) that matches the course name and a trainer filter (`?trainer_id=`). Both work without JavaScript, as plain query strings.
- **Course page** (`/category/{id}/course/{id}`): the course's full description, price and trainer, and the enrolment form.
- **Enrolment**: a visitor gives an email, and optionally a name and speciality. A new email creates a student row; a known email reuses it. The request is stored as one `pending` row in `course_student`. The student gets a copy of the request by email and every admin account gets its own copy. Asking for the same course twice does not create a second row: the form answers with a message that depends on the row's status.
- **Contact form** and **newsletter box** in the footer. Both post without a page reload when JavaScript is on (`public/front/js/form-ajax.js`) and fall back to a normal post when it is off.

### Student area

A student account is what makes the request list readable to the student themselves.

- **Register** (`/student/register`): name, email, password. The password needs eight characters with upper and lower case, a number and a symbol, and it is checked against the Have I Been Pwned range API (`App\Rules\NotABreachedPassword`) so a password that has appeared in a breach is refused. The rule fails open: if the service cannot be reached within two seconds the password is accepted, so registration never depends on a third party being up.
- **Verify the email** (`/student/email/verify/{id}/{hash}`): a signed link that also has to match the hash of the address on the row. Opening it marks the address verified and signs the student in. An unverified account cannot sign in, and can ask for a new link with its email and password.
- **Log in** (`/student/login`): five failed attempts for one email from one IP lock that pair for fifteen minutes.
- **My requests** (`/student/enrollments`): the courses the student asked for, each with its status and the date the request was made. A request that is still `pending` can be cancelled; a request the academy has already answered cannot.

Registering with an address that already has a verified account is refused. An address that only has an unverified row (created by an enrolment request, or by a registration that was abandoned) can be registered: the password is replaced and a new link goes out.

### Dashboard (`/dashboard`)

- **Sign in** (`/dashboard/login`): email and password. Five failed attempts for one email from one IP lock the pair for fifteen minutes, and the message says how many attempts are left. A successful sign-in clears the count. Every dashboard route sits behind the `AdminAuth:admin` middleware.
- **Overview** (`/dashboard`): counts of students, courses, trainers, categories and requests, the six newest requests, courses per category, and the five newest students.
- **Enrolment requests** (`/dashboard/requests`): every request in one list, with tabs for pending, approved, rejected and all, a search over student name, email and course, and fifteen rows a page. The pending tab starts with the request that has waited longest. The page only reads: answering still happens from the student's own page.
- **Students** (`/dashboard/students`): list (with a "pending only" filter), create, edit, delete. A student's page (`/dashboard/students/showCourses/{id}`) lists their courses and answers each request: approve or reject changes the row and emails the student the decision. Assigning a course from the same page (`addCourse`) writes the row straight in as `approve` with no email, and answers a waiting or rejected request instead of adding a second row.
- **Categories, trainers, courses**: list, create, edit, delete. Trainers and courses take a photo upload; the edit form keeps the current photo when no new one is picked. Uploads are written to `public/uploads/...` with a numeric filename.
- **Profile** (`/dashboard/profile`): the signed-in admin's name and email, and a separate form for changing the password that asks for the current one first.
- **Sign out**: a POST to `/dashboard/logout`.

## Stack

Versions are the ones `composer.lock` installs.

| Piece | Version |
| --- | --- |
| PHP | 8.2 (developed and tested on 8.2.12; `composer.json` still allows 7.3 and up) |
| Laravel | 8.83.23 |
| Database | MySQL or MariaDB (XAMPP's MySQL works), SQLite for a quick run and for the tests |
| Auth | Laravel session guards: `admin` for dashboard staff, `student` for the student area |
| Views | Blade, with a Bootstrap 4 theme in `public/front` and `public/admin` |
| Image handling | intervention/image 2.7.2 |
| HTTP client | guzzlehttp/guzzle 7.4.5 |
| API tokens | laravel/sanctum 2.15.1 (installed, not used by the site) |
| Tests | phpunit/phpunit 9.5.21 on SQLite in memory |
| Assets | laravel-mix 6 (only needed if you change the CSS or JS sources) |

`laravel/tinker` 2.7.2 is installed for `php artisan tinker`. CORS is handled by `fruitcake/laravel-cors` 2.2.0.

The lock is pinned so that `composer install` and the test suite work on PHP 8.2: the packages that were too old for 8.2 (nette/schema, nette/utils, nesbot/carbon, phpspec/prophecy, facade/ignition) are on versions that allow it, and Laravel itself stays on 8.83.23.

## Data model

Eleven application tables.

| Table | Columns | Relations |
| --- | --- | --- |
| `admins` | `username`, `email`, `password` | Signed in by the `admin` guard |
| `categories` | `name` | `hasMany` courses |
| `trainers` | `name`, `phone` (nullable), `speciality`, `img` | `hasMany` courses |
| `courses` | `category_id` (FK), `trainer_id` (FK), `name`, `small_desc`, `desc`, `price`, `img` | `belongsTo` category and trainer; `belongsToMany` students through `course_student` |
| `students` | `name`, `email`, `speciality` (nullable), `password` (nullable), `remember_token`, `email_verified_at` (nullable) | `belongsToMany` courses through `course_student`; implements `MustVerifyEmail` |
| `course_student` | `course_id` (FK), `student_id` (FK), `status` enum `pending`/`approve`/`reject` (default `pending`), timestamps | The enrolment. Unique on (`student_id`, `course_id`) |
| `messages` | `name`, `email`, `subject`, `message` | Contact form submissions |
| `newsletters` | `email` | Subscribed addresses |
| `testmonials` | `name`, `spec`, `desc`, `img` | Homepage testimonials. The table keeps the original spelling |
| `settings` | One row: site name, logo, favicon, city, address, phone, working hours, email, map embed, social links | Read by every page's header and footer |
| `site_contents` | `name`, `content` (JSON) | The homepage banner is the row named `banner` |

How they relate, in words:

- A course belongs to one category and one trainer, so deleting a category or a trainer that still has courses fails on the foreign key. Delete or move its courses first.
- A student and a course meet in `course_student`, one row per pair, and that row is the enrolment request with its status.
- `students.password` is nullable on purpose: a student row created by an enrolment request has no password until that person registers. The same goes for `email_verified_at`. Both columns arrive in the `2026_12_12_*` migrations, which also merge duplicate enrolment rows and add the unique index.

Laravel's own `migrations` and `personal_access_tokens` tables come from the framework. `config/auth.php` still defines a `web` guard on `App\Models\User`, which this project never migrates or uses; the two guards in use are `admin` and `student`.

## Setup on XAMPP

You need PHP 8.2, Composer 2, and MySQL from XAMPP. Node is only needed if you change the CSS or JS sources.

1. Clone the repository and go into it:

   ```
   git clone https://github.com/Noura-Saad19/Learning_Academy.git
   cd Learning_Academy
   ```

2. Install the PHP dependencies from the lock file:

   ```
   composer install
   ```

3. Create your environment file and an application key:

   ```
   cp .env.example .env
   php artisan key:generate
   ```

4. Start Apache and MySQL from the XAMPP control panel, open http://localhost/phpmyadmin, and create an empty database called `learning_academy`. Then set these lines in `.env`:

   ```
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=learning_academy
   DB_USERNAME=root
   DB_PASSWORD=
   ```

   XAMPP's MySQL has no root password by default. If yours has one, put it in `DB_PASSWORD`.

5. Build the tables and fill them with demo data:

   ```
   php artisan migrate --seed
   ```

6. Serve the site:

   ```
   php artisan serve
   ```

   The site is now on http://127.0.0.1:8000 and the dashboard on http://127.0.0.1:8000/dashboard/login.

The `public/uploads` directories (`Courses`, `trainers`, `testmonials`, `settings`) have to be writable, and the seeders use filenames that are already committed there. Without those files the pages render with broken images.

### SQLite instead of MySQL

For a quick look without MySQL, put this in `.env`:

```
DB_CONNECTION=sqlite
DB_DATABASE=/absolute/path/to/database.sqlite
```

Create that file empty (`touch database.sqlite`), then run `php artisan migrate --seed` as above. Nothing in the code is MySQL-specific.

### Mail

`.env.example` sets `MAIL_MAILER=log`, so every message the app sends (the enrolment copy, the admin notice, the decision, the verification link) is written to `storage/logs/laravel.log` instead of being delivered. That is what you want locally: the verification link is in that file. To send for real, set `MAIL_MAILER=smtp` and fill in `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME` and `MAIL_PASSWORD`; a Mailtrap sandbox works as it is.

### Front-end assets

The theme's compiled CSS and JS are already in `public/front` and `public/admin`, so `npm install && npm run dev` is only needed if you edit `resources/css` or `resources/js`.

`learning_academy.sql` in the repository root is a 2022 dump of the same schema with a different set of fake data. You do not need it: `migrate --seed` builds everything. It predates the student accounts, so its `students` rows have no password.

## Accounts the seeders create

Dashboard, http://127.0.0.1:8000/dashboard/login:

| Email | Password |
| --- | --- |
| `admin@learningacademy.test` | `password` |

Student area, http://127.0.0.1:8000/student/login:

| Email | Password | State |
| --- | --- | --- |
| `student@learningacademy.test` | `password` | Address already verified, three requests: one pending, one approved, one rejected |

Change both passwords before this runs anywhere public.

## What `migrate --seed` creates

`DatabaseSeeder` calls these in order:

| Seeder | What it adds |
| --- | --- |
| `AdminSeeder` | 1 dashboard account (`admin@learningacademy.test`) |
| `SettingSeeder` | The single `settings` row: site name, logo, address, phone, hours, email, map, social links |
| `CategorySeeder` | 3 categories: Programming, Medical, English |
| `TrainerSeeder` | 5 trainers |
| `CourseSeeder` | 18 courses, 6 per category |
| `StudentSeeder` | 40 students from the factory, with no password |
| `CourseStudentSeeder` | 20 enrolment requests, all `pending` |
| `DemoStudentSeeder` | The verified `student@learningacademy.test` account and 3 requests for it: pending, approved, rejected |
| `TestmonialSeeder` | 3 testimonials |
| `SiteContentSeeder` | The homepage banner |

That is 41 students and 23 enrolment rows: 21 pending, 1 approved, 1 rejected.

## Tests

```
php artisan test
```

`phpunit.xml` points the suite at an in-memory SQLite database and the array mailer, so it needs no MySQL, sends nothing, and leaves your development database alone. It does need the `.env` file from step 3 of the setup and its application key, so run the setup once before the first test run.

The suite is all feature tests (`tests/Feature`), driven through HTTP against the real routes and the real database schema, with factories for the rows each test needs. There are no unit tests. It covers:

- **Admin**: signing in with the seeded account, a wrong password, an unknown email, missing fields, the attempt counter, and signing out; the `AdminAuth` guard on every dashboard route as a guest; create, edit and delete for categories, trainers, courses and students with the validation rules each one enforces; the profile forms; the request queue's tabs, search and pagination; approving and rejecting a request and the email that goes with each; assigning a course.
- **Front**: the homepage, category page, course page, contact page; course search and the trainer filter; enrolment for a new and a returning student, the duplicate-request answers; the contact form and the newsletter box; the no-reload form responses.
- **Student**: registering (including the password rules and the breach check), the verification link and its signed hash, refusing an unverified sign-in, the login lock, the request list, and cancelling a request.

`tests/TestCase.php` holds the helpers the tests share: `signInAsAdmin()`, `seedSiteWideContent()` for the settings and banner the pages read, `fakeBreachService()` so no test calls the real breach API, and the upload cleanup in `tearDown` that deletes the files upload tests write.
