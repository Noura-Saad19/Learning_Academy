# Data model

The [migrations](../database/migrations) define the current schema. [The SQL dump](../learning_academy.sql) is a 2022 snapshot; it is not the source for the current trainer and student account schema. Use migrations for a fresh install.

```mermaid
erDiagram
    CATEGORIES ||--o{ COURSES : groups
    TRAINERS ||--o{ COURSES : teaches
    COURSES ||--o{ COURSE_STUDENT : has
    STUDENTS ||--o{ COURSE_STUDENT : has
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
    }
    STUDENTS {
        bigint id PK
        string email
    }
    COURSE_STUDENT {
        bigint id PK
        bigint course_id FK
        bigint student_id FK
        enum status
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
| `courses` | `id`, unsigned bigints `category_id`, `trainer_id`, strings `name`, `small_desc`, `img`, text `desc`, integer `price`, timestamps | FKs to `categories.id` and `trainers.id`. |
| `students` | `id`, strings `name`, `email`, `speciality` (nullable), `password` (nullable), `remember_token` (100, nullable), timestamp `email_verified_at` (nullable), timestamps | No unique index on email in migrations. |
| `course_student` | `id`, unsigned bigints `course_id`, `student_id`, enum `status` (`pending`, `approve`, `reject`; default `pending`), timestamps | FKs to `courses.id` and `students.id`; unique `(student_id, course_id)`; index `(course_id, status)`. |
| `trainer_password_resets` | String `email` (191, primary key), string `token`, timestamp `created_at` (nullable) | None. The broker stores the token hash. |
| `testmonials` | `id`, strings `name`, `spec` (nullable), `img`, text `desc`, timestamps | Standalone homepage testimonials. The spelling is intentional here because it matches the code and table. |
| `settings` | `id`, strings `name`, `logo`, `favicon`, `city`, `address`, `phone`, `work_hours`, `email`, `fb`, `twitter`, `insta`, text `map`, timestamps | Front pages read the first row; no single-row constraint. |
| `site_contents` | `id`, string `name`, text `content`, timestamps | The homepage queries the row named `banner`; the banner value is stored as JSON text. |
| `newsletters` | `id`, string `email`, timestamps | Unique `email`; the application stores it lowercased. |
| `messages` | `id`, strings `name`, `email`, `subject` (nullable), text `message`, timestamps | Standalone contact form submissions. |
| `personal_access_tokens` | `id`, string `tokenable_type`, unsigned bigint `tokenable_id`, string `name`, string `token` (64), text `abilities` (nullable), timestamp `last_used_at` (nullable), timestamps | Unique `token`; composite index `(tokenable_type, tokenable_id)`. Created by the Sanctum migration. |
| `migrations` | Auto-incrementing integer `id` (primary key), string `migration`, integer `batch` | Laravel's migration ledger. |

## Relationships and integrity

- `Category::courses()` and `Trainer::courses()` are one-to-many. `Course::Category()` and `Course::trainer()` are the inverse relationships.
- `Student::courses()` and `Course::students()` are many-to-many. `Student::courses()` loads the pivot's `status` and `created_at` for the student enrolments view.
- Foreign keys do not define cascade deletes. A referenced parent cannot be deleted while child rows remain on a database enforcing the constraints. See [deletion and withdrawal](flows/deletion.md).
- The framework `User` model and default `users` password broker refer to `users` and `password_resets`, but this project has no migrations for those tables. Students use signed URLs instead of the trainer or default reset table.
