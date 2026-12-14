# Data model

The [migrations](../database/migrations) define the current schema. [The SQL dump](../learning_academy.sql) is a 2022 snapshot; it is not the source for the current trainer and student account schema. Use migrations for a fresh install.

```mermaid
erDiagram
    CATEGORIES ||--o{ COURSES : groups
    TRAINERS ||--o{ COURSES : teaches
    COURSES ||--o{ COURSE_STUDENT : has
    COURSES ||--o{ COURSE_WAITING_LIST : queues
    STUDENTS ||--o{ COURSE_WAITING_LIST : waits
    STUDENTS ||--o{ COURSE_STUDENT : has
    COURSE_STUDENT ||--o| PAYMENTS : "is paid by"
    STUDENTS ||--o{ PAYMENTS : owes
    COURSES ||--o{ PAYMENTS : priced
    COURSES ||--o{ REVIEWS : receives
    STUDENTS ||--o{ REVIEWS : writes
    COURSES |o..o{ ENROLLMENT_REMOVALS : references
    STUDENTS |o..o{ ENROLLMENT_REMOVALS : references
    ADMINS |o..o{ ENROLLMENT_REMOVALS : records
    CATEGORIES {
        bigint id PK
        string name
    }
    TRAINERS {
        bigint id PK
        string email UK
    }
    COURSES {
        bigint id PK
        bigint category_id FK
        bigint trainer_id FK
        string language
        unsigned int capacity
        timestamp archived_at
    }
    STUDENTS {
        bigint id PK
        string email
    }
    REVIEWS {
        bigint id PK
        bigint student_id FK
        bigint course_id FK
        enum status
    }
    ENROLLMENT_REMOVALS {
        bigint id PK
        bigint student_id FK
        bigint course_id FK
        bigint admin_id FK
        timestamp removed_at
    }
    COURSE_STUDENT {
        bigint id PK
        bigint course_id FK
        bigint student_id FK
        enum status
    }
    COURSE_WAITING_LIST {
        bigint id PK
        bigint course_id FK
        bigint student_id FK
        string status
        string source
        timestamp joined_at
        timestamp offer_expires_at
    }
    PAYMENTS {
        bigint id PK
        bigint course_student_id FK
        bigint student_id FK
        bigint course_id FK
        bigint amount
        string currency
        string status
        timestamp hold_expires_at
        timestamp expired_at
    }
```

The diagram shows foreign-key relationships. `trainer_password_resets.email` is tied to a trainer's email by the password broker, not a foreign key. `personal_access_tokens.tokenable_type` and `tokenable_id` form a polymorphic reference, also without a foreign key.

## Tables

In the table, `id` is an auto-incrementing unsigned bigint primary key unless noted; `timestamps` means nullable `created_at` and `updated_at`. A `string` is a Laravel `string()` with the default length unless specified. Columns are required unless marked nullable or assigned a default.

| Table | Columns | Constraints beyond the primary key |
| --- | --- | --- |
| `admins` | `id`, strings `username`, `email`, `password`, timestamps | No unique index on email in migrations. |
| `categories` | `id`, string `name`, timestamps | Referenced by courses. |
| `trainers` | `id`, strings `name`, `phone` (nullable), `speciality`, `img`, `email` (191, nullable), `password` (nullable), `remember_token` (100, nullable), timestamps | Unique `email`; referenced by courses. |
| `courses` | `id`, unsigned bigints `category_id`, `trainer_id`, strings `name`, `small_desc`, `img`, text `desc`, integer `price`, string `language` (5, default `en`), unsigned integer `capacity` (nullable), timestamp `archived_at` (nullable), timestamps | FKs to `categories.id` and `trainers.id`. A null `capacity` means the course takes every student who is approved. |
| `students` | `id`, strings `name`, `email`, `speciality` (nullable), `password` (nullable), `remember_token` (100, nullable), timestamps `email_verified_at` and `archived_at` (both nullable), plus `created_at` and `updated_at` | No unique index on email in migrations. |
| `course_student` | `id`, unsigned bigints `course_id`, `student_id`, enum `status` (`pending`, `approve`, `reject`), timestamps; nullable rejection reason ID, English and Arabic snapshots, or free text; nullable trainer report author ID and name, report time, reason ID and snapshots or free text, and note | One row per student/course. Reports do not change the status or its timestamps. Settings edits do not change saved snapshots. |
| `rejection_reasons` | `id`, `text_en`, `text_ar`, `position`, timestamps, `deleted_at` | Live rows are offered in position order. Deleting a reason hides it from the list without removing the source row. |
| `reviews` | `id`, unsigned bigints `student_id`, `course_id`, unsigned tiny integer `rating`, text `body`, enum `status` (`pending`, `published`, `rejected`; default `pending`), timestamps | FKs to student and course, both cascade on delete; unique `(student_id, course_id)`. The controller validates ratings from 1 to 5. |
| `enrollment_removals` | `id`, unsigned bigints `student_id`, `course_id`, `admin_id` (all nullable), strings `student_name`, `student_email`, `course_name`, `removed_by_name` (all nullable), string `status_at_removal`, timestamp `removed_at`, timestamps, polymorphic `removed_by_type` and unsigned bigint `removed_by_id` (both nullable) | FKs to student, course and admin, each set null on delete; index `(student_id, removed_at)` and index `(removed_by_type, removed_by_id)`. Names and email are snapshots. `removed_by_type` names the `Admin` or `Trainer` model that ended the enrolment, and `removed_by_name` is that person's name as it was then, so the page prints it without loading the account. |
| `coupons` | `id`, string `code` (32, unique), string `type` (10: `percent` or `fixed`), unsigned integer `value`, unsigned bigint `course_id` (nullable), unsigned integer `max_uses` (nullable), timestamps `starts_at` and `expires_at` (nullable), boolean `is_active` (default true), unsigned bigint `created_by` (nullable), timestamps | FK to `courses.id` that cascades on delete (null means every course) and to `admins.id` that sets null. `value` is a percentage (1-99) or a sum in the currency's whole units. A use counts while its payment is paid, refunded, or unpaid with a working link, so an abandoned payment gives the use back. |
| `coupon_redemptions` | `id`, unsigned bigint `coupon_id`, unsigned bigint `payment_id` (unique), unsigned bigints `student_id` and `course_id` (both nullable), string `code` (32), unsigned bigint `amount_off`, timestamps | FKs: coupon and payment cascade, student and course set null. One row per use, so the unique `payment_id` is what stops two codes stacking on one payment. `code` and `amount_off` are snapshots, so taking a code off a payment restores exactly what it took. |
| `payments` | `id`, unsigned bigints `course_student_id`, `student_id`, `course_id` (all nullable), unsigned bigint `amount`, string `currency` (3, default `EGP`), string `status` (20, default `unpaid`), strings `gateway` (30), `gateway_reference`, `gateway_order_id` (all nullable), timestamps `paid_at`, `hold_expires_at`, `expired_at`, `pay_link_expires_at` (all nullable), timestamps | FKs to the enrolment row, the student and the course, each set null on delete, so a payment stays readable after the enrolment is removed; unique `course_student_id` (one payment per request); index `status`, index `gateway_order_id`, index `(student_id, course_id)`. `amount` is in the currency's smallest unit, so 150000 is EGP 1,500.00. `status` is `unpaid`, `paid`, `refunded` or `failed`; a hold that ran out is recorded in `expired_at`, not as a status. |
| `certificates` | `id`, unsigned bigints `student_id`, `course_id`, string `serial` (24, unique), strings `student_name`, `course_name`, unsigned integer `lessons_count`, timestamp `issued_at`, timestamps `withdrawn_at` and `superseded_at` (both nullable), timestamps | FKs to `students.id` and `courses.id`, both cascade on delete; indexes `(student_id, course_id)` and `(course_id, issued_at)`. `serial` is twelve characters from `23456789ABCDEFGHJKMNPQRSTUVWXYZ`, printed in three groups of four. The name, course title and lesson count are snapshots taken when the certificate was issued. A row with `withdrawn_at` or `superseded_at` set is no longer the current certificate but still answers a verification. |
| `audit_entries` | `id`, unsigned bigint `admin_id` (nullable), string `admin_name` (nullable), string `action` (40), string `subject_type` (40, nullable), unsigned bigint `subject_id` (nullable), string `subject_label` (nullable), json `changes` (nullable), string `ip` (45, nullable), timestamp `created_at` | Written once and never changed: no `updated_at`, and the model refuses an update or a delete. Index `admin_id`, index `created_at`, index `(subject_type, subject_id)`. No foreign key on `admin_id`: an entry has to outlive the account it names, and `admin_name` is the copy the page prints. `changes` is `field => {old, new}`. See [the activity log](flows/activity-log.md). |
| `course_waiting_list` | `id`, unsigned bigints `course_id`, `student_id`, string `status` (20, default `waiting`), string `source` (20, default `course_page`), timestamps `joined_at`, `offered_at`, `offer_expires_at`, `ended_at` (the last three nullable), timestamps | FKs to `courses.id` and `students.id`, both cascade on delete; unique `(course_id, student_id)`; index `(course_id, status, joined_at)`; index `(status, offer_expires_at)`. `status` is `waiting`, `offered`, `claimed`, `lapsed` or `left`; only `waiting` and `offered` are in the queue, ordered by `joined_at` then `id`. `source` is the page the student joined from: `course_page` or `enrollments`. One row per student per course, reused when they join again. |
| `trainer_password_resets` | String `email` (191, primary key), string `token`, timestamp `created_at` (nullable) | None. The broker stores the token hash. |
| `trainer_permissions` | `id`, unsigned bigint `trainer_id`, string `ability` (64), timestamps | FK to `trainers.id` that cascades on delete; unique `(trainer_id, ability)`. One row per capability the admin has granted; a trainer with no row for an ability does not have it, so the table starts empty. |
| `testmonials` | `id`, strings `name`, `spec` (nullable), `img`, text `desc`, timestamps | Standalone homepage testimonials. The spelling is intentional here because it matches the code and table. |
| `settings` | `id`, strings `name`, `logo`, `favicon`, `city`, `address`, `phone`, `work_hours`, `email`, `fb`, `twitter`, `insta`, text `map`, timestamps | Front pages read the first row; no single-row constraint. |
| `site_contents` | `id`, string `name`, text `content`, timestamps | The homepage queries the row named `banner`; the banner value is stored as JSON text. |
| `newsletters` | `id`, string `email`, timestamps | Unique `email`; the application stores it lowercased. |
| `messages` | `id`, strings `name`, `email`, `subject` (nullable), text `message`, timestamps | Standalone contact form submissions. |
| `personal_access_tokens` | `id`, string `tokenable_type`, unsigned bigint `tokenable_id`, string `name`, string `token` (64), text `abilities` (nullable), timestamp `last_used_at` (nullable), timestamps | Unique `token`; composite index `(tokenable_type, tokenable_id)`. Created by the Sanctum migration. |
| `migrations` | Auto-incrementing integer `id` (primary key), string `migration`, integer `batch` | Laravel's migration ledger. |

## Relationships and integrity

- `Category::courses()` and `Trainer::courses()` are one-to-many. `Course::Category()` and `Course::trainer()` are the inverse relationships.
- `Student::courses()` and `Course::students()` are many-to-many. `Student::courses()` loads the pivot's `status`, `created_at`, `updated_at` and `rejection_reason` for the student enrolments view, where `updated_at` is the day the decision was given.
- `CourseStudent` (table `course_student`) is the enrolment row itself. It carries one payment, and the payment keeps `student_id` and `course_id` of its own so it survives the enrolment being removed. A request written before the table existed has no payment row and still reads normally.
- `Student::courses()` and `Course::students()` are many-to-many. `Student::courses()` loads the pivot's `status` and `created_at` for the student enrolments view.
- `course_student` and the course-to-category/trainer foreign keys do not cascade. `Review::student()` and `Review::course()` point to the review parents, and deleting either parent cascades to its reviews. Removal-log rows survive parent deletion: their relevant FK is cleared and snapshot columns remain. See [deletion and withdrawal](flows/deletion.md).
- `Trainer::permissions()` is one-to-many and cascades: deleting a trainer takes their grants with them, so a later trainer cannot inherit an ability from the id they take.
- `audit_entries` points at an admin, a student, a course or a category by id and type, and holds a copy of the name each had at the time. Nothing cascades into it: deleting the record it describes leaves the entry readable, which is the point of it. It is written by `App\Services\AuditLog` and read by the activity page only.
- The framework `User` model and default `users` password broker refer to `users` and `password_resets`, but this project has no migrations for those tables. Students use signed URLs instead of the trainer or default reset table.
