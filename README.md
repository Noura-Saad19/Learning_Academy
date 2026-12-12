# Learning Academy

Learning Academy is the website of a small training academy. It has four faces, and they share one database:

- **A public catalogue** where anyone can browse courses by category, search them, read a course page and ask to be enrolled.
- **A student account** where someone who asked to be enrolled can verify their email, sign in, follow the status of their requests and withdraw one that has not been answered yet.
- **A trainer workspace** where a trainer sees the courses they teach, the students already approved on them, and the requests waiting for a decision.
- **An admin dashboard** where the academy's staff manage categories, trainers, courses and students, answer enrolment requests, and keep their own account.

It is a Laravel 8 application with a Blade and Bootstrap 4 front end, MySQL or SQLite underneath, and no JavaScript framework: the two scripts in `public` only make the forms and list searches answer without a page reload, and every one of them still works with JavaScript off.

Demo video: https://www.linkedin.com/posts/nourasaad19_laravel-mysql-backendwebdevelopment-activity-6965937416071254017-aJ4J

## Contents

- [What the site is](#what-the-site-is)
- [The public site](#the-public-site)
- [The student journey](#the-student-journey)
- [The trainer workspace](#the-trainer-workspace)
- [The admin dashboard](#the-admin-dashboard)
- [Enrolment decisions and the emails they send](#enrolment-decisions-and-the-emails-they-send)
- [Roles and permissions](#roles-and-permissions)
- [Data model](#data-model)
- [Stack](#stack)
- [Setup on XAMPP](#setup-on-xampp)
- [Seeded accounts and data](#seeded-accounts-and-data)
- [Maintenance commands](#maintenance-commands)
- [Tests](#tests)
- [Known limits](#known-limits)

## What the site is

A visitor lands on the academy's homepage, picks a category, reads a course and fills in the enrolment form with an email address. That single form is the entry point to everything else: it creates the student record (or finds the one already there), writes one enrolment row per course, emails the student a copy and emails every admin a notice.

From there a student registers with that same email address, proves they own it by opening a link, and can then see their own requests and their statuses. An admin, or the trainer who teaches the course, answers each request. Approving or rejecting it emails the student, and the decision is what the student sees next time they sign in.

Everything the public pages display comes from the database, and the seeders fill it with placeholder content: Lorem Ipsum course descriptions, five invented trainers, eighteen courses, forty invented students. Nothing on a fresh install is real academy data.

## The public site

### Homepage (`/`)

- The banner from the `site_contents` row named `banner`: title, subtitle, description and a call to action.
- Three counters read live from the database: courses, trainers, students.
- The three newest courses, each linking to its course page.
- Every testimonial in the `testmonials` table.
- The header carries the academy logo, the category dropdown and the student links; the footer carries the contact details and social links from the single `settings` row.

### Category page (`/category/{id}`)

The courses in one category, each with photo, name, short description, price and trainer.

Two filters work as ordinary query strings, so they can be bookmarked, shared and crawled:

- `?q=` searches the course name inside that category. The term is trimmed, capped at 100 characters, and escaped before it reaches the `like`, so a `%` or `_` in the box is matched literally.
- `?trainer_id=` narrows the list to one trainer.
- `?category_id=` switches to another category and redirects to that category's own address with the other filters kept.

The list is not paginated: a category shows every course it has.

### Course page (`/category/{id}/course/{id}`)

The full description, the price, the trainer and the enrolment form. The address names the category as well as the course, and the two have to agree: a course opened under the wrong category redirects permanently (301) to the address that matches, so one course keeps one address.

The enrolment form asks for an email address, and optionally a name and a speciality. It carries three things that are not visible to a person filling it in:

- `course_id`, so the request names the course.
- `form_token`, an encrypted timestamp of when the page was rendered. A post that arrives less than three seconds after the page rendered, or more than a day later, is refused with a message that says so. That stops a script from posting the form cold and stops an old cached copy from being reused.
- `website`, a honeypot field hidden from people. If it arrives filled, the submission is logged and nothing is saved, and the visitor is told the request went through, so the script that filled it learns nothing.

With JavaScript on, the form posts and answers in place (`public/front/js/form-ajax.js`). Without it, the same form posts and comes back as a normal page with the same messages.

### Contact page (`/contact`)

The academy's address, phone, working hours, map and social links, plus a contact form: name, email, optional subject and message. Every submission is stored in `messages`. Nothing in the app reads them back yet; they are for the academy to query in the database.

### Newsletter

A box in the footer takes an email address and stores it in `newsletters`. The address is trimmed and lowercased first, and the column is unique, so subscribing twice says "You are already on the list" rather than creating a second row.

### When a form is refused

- **Duplicate enrolment**: asking for a course you already have a row for does not create a second row. The answer depends on the row: "You already asked for ..." while pending, "You are already enrolled in ..." when approved, and a note to contact the academy when it was rejected.
- **Rate limits**: enrolment is limited to 10 posts a minute from one IP address, the contact form and the newsletter to 5 each. A visitor over the limit gets a message with the seconds to wait, not an error page.
- **Expired session**: a form posted after the session expired comes back with "Your session expired, so the form was not sent", on the page it came from, instead of Laravel's default 419 page.
- **Missing page**: a 404 on the public site uses the theme's own page; a 404 inside the dashboard uses the dashboard's.

## The student journey

1. **Ask to be enrolled.** The visitor uses the enrolment form on a course page. A new email creates a student row with no password; a known email reuses the row. Either way the request is written as one `pending` row in `course_student`, the student gets an email copy, and every admin gets a notice.
2. **Register** (`/student/register`): name, email, password. The password needs eight characters with upper and lower case letters, a number and a symbol, and it is checked against the Have I Been Pwned range API, so a password that appears in a known breach is refused. The check fails open: if the service cannot be reached within two seconds the password is accepted, because registration should not depend on a third party being up.
   - An address that already has a **verified** account is refused, and told to sign in.
   - An address with an **unverified** row (created by an enrolment, or by an abandoned registration) can be claimed: the password is replaced and a new link goes out. Nothing on that row is readable until the address is proven.
3. **Verify the email** (`/student/email/verify/{id}/{hash}`): the link is signed and expires after 24 hours, and the hash in it has to match the address on the row, so changing the address invalidates the link. Opening it marks the address verified and signs the student in, which is what someone reading mail on a phone needs.
4. **Sign in** (`/student/login`). Five failed attempts for one email from one IP lock that pair for fifteen minutes, and the message says how many attempts are left. A password that is right but belongs to an unverified account does not open a session; the student is told to verify and can ask for a new link with their email and password.
5. **My requests** (`/student/enrollments`): every course the student asked for, with the status (Pending, Approved, Rejected) and the date the request was made. A request that is still pending can be **cancelled**, which deletes the row; with JavaScript on the row disappears in place. A request the academy has already answered cannot be cancelled here.
6. **Forgot password** (`/student/password/forgot`): the student enters an email and always gets the same answer, whether or not an account exists. A real account with a password receives a signed link that works once and expires in an hour. Setting a new password follows the same strength and breach rules as registering, marks an unverified address as verified, and signs the student in.

A student who changes their password in one place is signed out of their other sessions: the session stores a fingerprint of the password hash, and the middleware compares it on every request.

Signing out is a POST, so a link or a prefetched page cannot sign anyone out by accident.

## The trainer workspace

Trainers are catalog records first: name, phone, speciality and photo. A trainer can only sign in once the academy has linked a confirmed email address to that record. There is no trainer self-registration and no default password, so a seeded trainer cannot sign in until someone activates them.

**Activating a trainer**

1. Find the trainer's ID in the admin trainers list.
2. Confirm the address with the person through a channel you trust, not from an email that asks for access.
3. Run `php artisan academy:trainer-email TRAINER_ID trainer@example.com` on the server. The command links the address, refuses to replace an address that is already set, refuses an address already used by another trainer, and sends no email itself.
4. Send the trainer to `/trainer/forgot-password`. They request a link, choose their own password and then use `/trainer/login`. Never ask for the password and never set one for them.

**What a trainer can do**

| Page or action | Method and path |
| --- | --- |
| Sign in | `GET`, `POST /trainer/login` |
| Request a password link | `GET`, `POST /trainer/forgot-password` |
| Open the link and set a password | `GET /trainer/reset-password/{token}`, `GET`, `POST /trainer/reset-password` |
| Dashboard | `GET /trainer` |
| Read one of their courses' rosters | `GET /trainer/courses/{course}` |
| Approve or reject a pending request | `POST /trainer/courses/{course}/requests/{student}` |
| Read and edit their profile | `GET`, `PATCH /trainer/profile` |
| Change their password | `POST /trainer/profile/password` |
| Sign out | `POST /trainer/logout` |

- The **dashboard** greets the trainer, lists the requests still pending on their courses (ten a page, oldest first), and shows their courses eight at a time with two counts each: how many students are approved and how many are waiting.
- A **course page** shows that course's approved roster, twenty students a page. Both the dashboard and the course page are scoped to the signed-in trainer's own courses: another trainer's course is a 404, not a hidden row.
- A **decision** is only possible on a request that is still pending. The decision runs in a transaction with row locks, writes the status and emails the student. If the email cannot be sent the status is kept and the page says the decision was saved but the email was not, so a mail outage never turns a saved decision into an error.
- The **profile** form covers name, phone, speciality and photo. The email, the password and the record's IDs cannot be posted through it. A new photo must be a JPEG or PNG up to 2 MB and 2048 by 2048 pixels, and it is re-encoded to JPEG before it is stored.
- A **password change** asks for the current password, needs twelve characters (at most 72 bytes), and ends every other trainer session and any outstanding reset link for that account. The session also carries a fingerprint of the password hash, so a change made elsewhere signs the session out on its next request.
- Trainer responses are marked `no-store`, so a shared machine does not keep a signed-in page in its history.

Trainers cannot edit their own email address. That change needs an identity-checked recovery process run by the academy.

## The admin dashboard

Everything under `/dashboard` needs an admin session. Sign-in is email and password, with five attempts per email and IP before a fifteen-minute lock.

| Screen | What it does |
| --- | --- |
| `/dashboard` | Four counters (students, courses, trainers, categories), the number of pending requests, the six newest requests, courses per category, and the five newest students. The sidebar shows the pending-request count next to the requests link. |
| `/dashboard/requests` | Every request in one queue: tabs for pending, approved, rejected and all, a search over student name, email and course, and fifteen rows a page. Pending starts with the request that has waited longest; decided lists start with the newest decision. This page only reads; answering happens on the student's page. |
| `/dashboard/students` | The student list with a live search over name, email and speciality, and a "pending only" filter the dashboard links to. Create, edit and delete. |
| `/dashboard/students/showCourses/{id}` | One student's courses with the status of each, an approve and a reject button per request, and a form to assign another course. Assigning writes the row straight in as approved with no email, and answers a waiting or rejected request rather than adding a second row. |
| `/dashboard/categories` | List with live search, create, edit, delete. |
| `/dashboard/trainers` | List with live search over name, phone and speciality, create and edit with a required photo, delete. |
| `/dashboard/courses` | List with live search, create and edit with a photo (required when creating, kept when editing without a new one), delete. |
| `/dashboard/profile` | The signed-in admin's name and email, and a separate password form that asks for the current password first. |
| Sign out | `POST /dashboard/logout`. |

The list searches are ordinary `GET` forms. With JavaScript on, `public/js/list-search.js` fetches the same page and swaps the results table without a reload, and the address bar keeps up so the page can be shared or reloaded.

## Enrolment decisions and the emails they send

Five messages exist, all plain Blade templates under `resources/views/emails`. Nothing is queued; each one is sent during the request that caused it.

| Email | Sent when | To | Subject |
| --- | --- | --- | --- |
| `EnrollmentSubmitted` | A request is saved | The student's address | We received your enrollment request for {course} |
| `NewEnrollmentRequest` | A request is saved | Every admin address, one message each so nobody sees the others | New enrollment request: {course} |
| `EnrollmentDecision` | An admin or trainer approves or rejects | The student's address | Your enrollment in {course} is approved, or was not approved |
| `StudentVerifyEmail` | Registering, or asking for a new link | The student's address | Verify your email address |
| `StudentResetPassword` | A student asks for a password reset | The student's address | Set a new password |

A trainer reset link is sent as a notification rather than a mailable, and its subject is "Set your Learning Academy trainer password".

The rules behind them:

- A saved request stands even if mail fails. A failed send is logged and the page says the request is saved, so a mail server that is down cannot push a student into asking twice and being told they already asked.
- Admin copies are sent one at a time; one address failing does not stop the rest.
- A decision email that fails leaves the decision saved and says so on the page.
- Enrolment and decision messages go to the address on the student row, so a student who changes their email in the dashboard changes where the academy writes to.

## Roles and permissions

Four kinds of people, three session guards (`admin`, `trainer`, `student`), and one guard (`web`, on `App\Models\User`) that the project never uses.

| Who | Signs in at | Can do | Cannot do |
| --- | --- | --- | --- |
| Visitor | nowhere | Browse the catalogue, search and filter it, read a course, send an enrolment request, use the contact form and the newsletter | See any request, student or dashboard page |
| Student | `/student/login` | See and cancel their own pending requests | See another student's requests, open the dashboard or trainer area, cancel a request that has been answered |
| Trainer | `/trainer/login` | See their own courses and rosters, decide pending requests on those courses, edit their own profile and password | See another trainer's courses (404), change a decision once it is made, change their own email, touch categories, courses or students |
| Admin | `/dashboard/login` | Everything: categories, trainers, courses, students, the request queue, decisions in both directions, their own profile | Nothing is hidden from an admin; this is the account that reverses a trainer's decision |

Each area is closed by its own middleware: `AdminAuth:admin` for the dashboard, `TrainerAuth` for the trainer area, `StudentAuth:student` plus `StudentVerified` for the student pages. The student pages and the trainer queries are also scoped in the code itself, by the signed-in record's own ID, so a wrong URL finds nothing rather than the wrong person's data.

## Data model

Twelve application tables. Laravel's own `migrations` and `personal_access_tokens` tables come with the framework and are not used by the site.

| Table | Columns | Relations |
| --- | --- | --- |
| `admins` | `username`, `email`, `password` | Signed in by the `admin` guard |
| `categories` | `name` | Has many courses |
| `trainers` | `name`, `phone` (nullable), `speciality`, `img`, `email` (nullable, unique), `password` (nullable), `remember_token` | Has many courses; signed in by the `trainer` guard once an email and password exist |
| `trainer_password_resets` | `email` (primary), `token`, `created_at` | The trainer password broker's table; links expire after 30 minutes |
| `courses` | `category_id` (FK), `trainer_id` (FK), `name`, `small_desc`, `desc`, `price`, `img` | Belongs to a category and a trainer; belongs to many students through `course_student` |
| `students` | `name`, `email`, `speciality` (nullable), `password` (nullable), `remember_token`, `email_verified_at` (nullable) | Belongs to many courses through `course_student`; implements `MustVerifyEmail`; signed in by the `student` guard |
| `course_student` | `course_id` (FK), `student_id` (FK), `status` (`pending`, `approve`, `reject`, default `pending`), timestamps | The enrolment itself. Unique on (`student_id`, `course_id`), indexed on (`course_id`, `status`) for the queue and the trainer dashboard |
| `messages` | `name`, `email`, `subject` (nullable), `message` | Contact form submissions |
| `newsletters` | `email` (unique) | Subscribed addresses |
| `testmonials` | `name`, `spec` (nullable), `desc`, `img` | Homepage testimonials. The table keeps its original spelling |
| `settings` | One row: `name`, `logo`, `favicon`, `city`, `address`, `phone`, `work_hours`, `email`, `map`, `fb`, `twitter`, `insta` | Read by every page's header and footer |
| `site_contents` | `name`, `content` (JSON) | The homepage banner is the row named `banner` |

How the pieces hold together:

- A course belongs to one category and one trainer. Both are foreign keys, so a category or a trainer that still has courses cannot be deleted until those courses are moved or removed.
- A student and a course meet exactly once, in `course_student`, and that row is the request with its status. The unique index is what makes "one row per student per course" true in the database and not only in the form.
- `students.password` is nullable on purpose. A student row created by an enrolment form has no password until that person registers, and the trainer's `email` and `password` are nullable for the same reason: the catalog record exists before the account does.
- `students.email_verified_at` is nullable, and the student pages that show requests sit behind `StudentVerified`, so an unproven address sees nothing.
- Nothing cascades. Removing a student, course, trainer or category that other rows point at fails on the foreign key; see [Known limits](#known-limits).

The `2026_12_12_*` migrations are the ones that turned the original catalogue into an application: they add the student password and verification columns, rename the seeded trainer and testimonial names, capitalise the seeded categories and courses, merge duplicate enrolment rows and add the unique index, make newsletter addresses unique, and add trainer authentication with its reset table.

## Stack

Versions are the ones `composer.lock` and `package.json` install.

| Piece | Version |
| --- | --- |
| PHP | 8.2 (built and tested on 8.2.12; `composer.json` still allows 7.3 and up) |
| Laravel | 8.83.23 |
| Database | MySQL or MariaDB (XAMPP's MySQL works), SQLite for a quick run and for the tests |
| Views | Blade with a Bootstrap 4 theme in `public/front` and `public/admin` |
| Auth | Session guards `admin`, `trainer`, `student`, plus Laravel's `web` guard, unused |
| Image handling | intervention/image 2.7.2; trainer photos are also re-encoded with PHP's GD extension |
| HTTP client | guzzlehttp/guzzle 7.4.5, used by the breach-password rule |
| API tokens | laravel/sanctum 2.15.1, installed for the default `/api/user` route and not used by the site |
| CORS | fruitcake/laravel-cors 2.2.0 |
| Console | laravel/tinker 2.7.2 |
| Tests | phpunit/phpunit 9.5.21, mockery 1.5.0, fakerphp/faker 1.20.0, collision 5.11.0, on in-memory SQLite |
| Assets | laravel-mix 6, only needed if you edit `resources/css` or `resources/js` |

The lock is pinned so that `composer install` and the test suite work on PHP 8.2: nette/schema, nette/utils, nesbot/carbon, phpspec/prophecy and facade/ignition are on versions that allow it, and Laravel itself stays on 8.83.23.

## Setup on XAMPP

You need PHP 8.2, Composer 2 and MySQL from XAMPP. Node is only needed if you change the CSS or JS sources.

1. **Get the code**

   ```
   git clone https://github.com/Noura-Saad19/Learning_Academy.git
   cd Learning_Academy
   ```

2. **Install the PHP dependencies from the lock**

   ```
   composer install
   ```

3. **Create the environment file and an application key**

   ```
   cp .env.example .env
   php artisan key:generate
   ```

4. **Create the database.** Start Apache and MySQL in the XAMPP control panel, open http://localhost/phpmyadmin, and create an empty database called `learning_academy`. Then set these lines in `.env`:

   ```
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=learning_academy
   DB_USERNAME=root
   DB_PASSWORD=
   ```

   XAMPP's MySQL has no root password by default. If yours has one, put it in `DB_PASSWORD`.

5. **Build the tables and fill them with demo data**

   ```
   php artisan migrate --seed
   ```

6. **Serve the site**

   ```
   php artisan serve
   ```

   The public site is then on http://127.0.0.1:8000, the dashboard on http://127.0.0.1:8000/dashboard/login and the trainer area on http://127.0.0.1:8000/trainer/login.

### SQLite instead of MySQL

For a quick look without MySQL, put this in `.env`:

```
DB_CONNECTION=sqlite
DB_DATABASE=/absolute/path/to/database.sqlite
```

Create that file empty (`touch database.sqlite`), then run `php artisan migrate --seed` as above. Nothing in the application is MySQL-specific; the tests run on SQLite on every run.

### Mail

`.env.example` sets `MAIL_MAILER=log`, so every message the app sends is written to `storage/logs/laravel.log` instead of being delivered. That is what you want locally: the verification and password links are in that file, and you can copy one out to open it.

To send for real, set `MAIL_MAILER=smtp` and fill in `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME` and `MAIL_PASSWORD`. A Mailtrap sandbox works with those fields as they are.

### Uploads

Photos go to `public/uploads/Courses`, `public/uploads/trainers`, `public/uploads/testmonials` and `public/uploads/settings`, which have to be writable. The seeders use filenames that are already committed there, so a fresh install shows real images; without them the pages render with broken ones. Uploaded files are named from the current timestamp plus the original extension.

### Front-end assets

The compiled CSS and JS are already in `public/front` and `public/admin`, so `npm install && npm run dev` is only needed if you edit `resources/css` or `resources/js`.

### After deploying

- Set `APP_URL` to the site's real address; the emailed links are built from it.
- Set `APP_ENV=production` and `APP_DEBUG=false`.
- Set `SESSION_SECURE_COOKIE=true` behind HTTPS.
- Point `MAIL_*` at a working server, or the verification and password links never leave the machine.
- Keep `php artisan config:cache` and `route:cache` in mind: rebuild them after changing `.env` or routes.
- If you schedule `auth:clear-resets`, run it for the `trainers` broker too: `php artisan auth:clear-resets trainers`.

`learning_academy.sql` in the repository root is a 2022 dump of the original schema with a different set of fake data. You do not need it, and it predates student accounts and trainer authentication, so its rows have no passwords.

## Seeded accounts and data

`php artisan migrate --seed` creates two accounts you can sign in with.

**Admin dashboard**, http://127.0.0.1:8000/dashboard/login

| Email | Password |
| --- | --- |
| `admin@learningacademy.test` | `password` |

**Student area**, http://127.0.0.1:8000/student/login

| Email | Password | State |
| --- | --- | --- |
| `student@learningacademy.test` | `password` | Address already verified, three requests: one pending, one approved, one rejected |

**Trainers have no accounts.** The five seeded trainers are catalog records with no email and no password, so none of them can sign in until you run `php artisan academy:trainer-email` and they set a password through `/trainer/forgot-password`.

Change both passwords before this runs anywhere public.

`DatabaseSeeder` calls these in order, and each one can run again without adding duplicates:

| Seeder | What it adds |
| --- | --- |
| `AdminSeeder` | 1 dashboard account, `admin@learningacademy.test` |
| `SettingSeeder` | The single `settings` row: name, logo, address, phone, hours, email, map, social links |
| `CategorySeeder` | 3 categories: Programming, Medical, English |
| `TrainerSeeder` | 5 trainers with photos: James Carter, Daniel Brooks, Robert Hayes, Michael Reed, Peter Whitfield |
| `CourseSeeder` | 18 courses, 6 per category, with placeholder descriptions and a random price between 1000 and 5000 |
| `StudentSeeder` | Tops the students table up to 40 factory students, with no password |
| `CourseStudentSeeder` | Tops the enrolment table up to 20 pending requests, never repeating a student and course pair |
| `DemoStudentSeeder` | The verified `student@learningacademy.test` account and three requests for it: pending, approved, rejected |
| `TestmonialSeeder` | 3 testimonials |
| `SiteContentSeeder` | The homepage banner |

A full seed therefore leaves 1 admin, 3 categories, 5 trainers, 18 courses, 41 students and 23 enrolment rows (21 pending, 1 approved, 1 rejected), plus 3 testimonials, 1 settings row and 1 banner.

## Maintenance commands

| Command | What it does |
| --- | --- |
| `php artisan academy:duplicates` | Reports the rows a repeated seed left behind: duplicate categories, trainers, courses, students and enrolments, plus extra admin, testimonial, settings and banner rows. It runs the cleanup inside a transaction it rolls back, so the first run only reports. |
| `php artisan academy:duplicates --remove` | Runs the same cleanup for real, after asking for confirmation. `--force` skips the question. |
| `php artisan academy:trainer-email {trainer} {email}` | Links a confirmed email address to an existing trainer so they can activate an account. Sends no email itself. |

## Tests

```
php artisan test
```

`phpunit.xml` points the suite at an in-memory SQLite database and the array mailer, so it needs no MySQL, sends nothing and leaves your development database alone. It does need the `.env` file from step 3 of the setup, because the application key has to exist.

The suite is feature tests only, driven through the real routes against the real schema, with factories for whatever each test needs. There are no unit tests. It covers:

- **Admin**: signing in with the seeded account, a wrong password, an unknown email, missing fields, the attempt counter, signing out; the `AdminAuth` guard on every dashboard route as a guest; create, edit and delete for categories, trainers, courses and students with the validation each one enforces; the edit forms opening filled; the profile forms; the request queue's tabs, search and paging; approving and rejecting, and the email that goes with each; assigning a course; the list searches.
- **Front**: the homepage, category page, course page and contact page; the course search and trainer filter; enrolment for a new and a returning student, the duplicate answers, the form token and the honeypot; the contact form and the newsletter; the no-reload form responses; the redirect from a course opened under the wrong category.
- **Student**: registering, including the password rules and the breach check; the verification link, its signature, its hash and its expiry; refusing an unverified sign-in; the login lock; the request list and cancelling a request; the password reset link.
- **Trainer**: activation, sign-in and the login lock; the dashboard and its scoping to the trainer's own courses; approving and rejecting; the profile; the password change and the sessions it ends.
- **Seeders and commands**: the seeders running twice without duplicating, and the duplicate cleanup command.

`tests/TestCase.php` holds the helpers the tests share: signing in as an admin, seeding the settings and banner the front pages read, answering the breach service without leaving the machine, and deleting the files the upload tests write.

## Known limits

- **Laravel 8 is end of life.** Security fixes for 8.x stopped in January 2023. The lock is pinned to a version that runs on PHP 8.2, not to a supported one. Moving to a supported Laravel is the single largest piece of work left in this project, and it should happen before the site holds real student data.
- **Deleting is blocked, not handled.** Removing a category or trainer that still has courses, a course that still has enrolments, or a student who still has requests, fails on the foreign key. There is no archive and no soft delete, so an admin has to clear the children first and sees a database error until they do.
- **The seed content is placeholder.** Course descriptions are Lorem Ipsum, the trainers and students are invented, prices are random, and the contact details point at example addresses. Replace all of it before the site is shown to anyone as real.
- **Uploads are named by timestamp**, so two uploads in the same second overwrite each other, and the files sit in `public/uploads` rather than on a separate disk or CDN.
- **Some lists are not paginated**: the public category page and the admin category, trainer, course and student lists render every row.
- **Contact messages are write-only.** They are stored and nothing in the app reads them.
- **Sessions, cache and rate limits use the defaults**, which assume one application server. More than one server needs a shared session store and a shared cache for the rate limit counters.
- **Trainer email changes are not self-service**, and there is no trainer self-registration.
- **There is no API.** Sanctum is installed for the default `/api/user` route; nothing else uses it.
