# Lessons and the student's view of them

A course is made of lessons. A trainer writes them for their own courses, the dashboard writes them for any course, and a student opens them once their enrolment is approved.

## The shape of a lesson

| Field | What it is |
| --- | --- |
| `course_id` | The course it belongs to. Deleting the course deletes its lessons. |
| `position` | Its place in the course, kept dense from 1. Deleting a lesson renumbers the rest. |
| `visibility` | `draft`, `preview` or `published`. |
| `kind` | `video`, `file`, `text` or `external`. |
| `body` | The text of a `text` lesson. |
| `content_path`, `content_name`, `content_mime`, `content_size` | An upload: where it sits on the private disk, the name it arrived with, what its bytes say it is, and its size. |
| `external_url` | The YouTube or Vimeo address of an `external` lesson. |

## Visibility

- **draft**: the trainer's own copy. Not on the student's page, not counted on the public one.
- **preview**: on the course for approved students, and its title shown on the public course page as a taster. Its content still needs an approved enrolment.
- **published**: on the course for approved students. The public page counts it and does not name it.

## Routes

| Method | Path | Name | Who |
| --- | --- | --- | --- |
| GET | `/trainer/courses/{course}/lessons` | `trainer.lessons.index` | The trainer who owns the course |
| GET | `/trainer/courses/{course}/lessons/create` | `trainer.lessons.create` | Same |
| POST | `/trainer/courses/{course}/lessons` | `trainer.lessons.store` | Same |
| GET | `/trainer/courses/{course}/lessons/{lesson}/edit` | `trainer.lessons.edit` | Same |
| POST | `/trainer/courses/{course}/lessons/{lesson}` | `trainer.lessons.update` | Same |
| POST | `/trainer/courses/{course}/lessons/{lesson}/{move,publish,unpublish,delete}` | `trainer.lessons.*` | Same |
| GET | `/trainer/lessons/{lesson}/content` | `trainer.lessons.content` | Same |
| GET | `/dashboard/courses/{course}/lessons` | `admin.lessons.index` | Any admin, any course |
| GET | `/dashboard/lessons/{lesson}/content` | `admin.lessons.content` | Any admin |
| GET | `/student/courses/{course}` | `student.courses.show` | An approved student |
| GET | `/student/lessons/{lesson}` | `student.lessons.show` | An approved student |
| GET | `/student/lessons/{lesson}/content` | `student.lessons.content` | An approved student |
| POST | `/student/lessons/{lesson}/{complete,incomplete}` | `student.lessons.complete`, `.incomplete` | An approved student |
| POST | `/student/lessons/{lesson}/position` | `student.lessons.position` | An approved student, videos only |
| GET | `/trainer/courses/{course}/progress` | `trainer.courses.progress` | The trainer who owns the course |
| GET | `/trainer/courses/{course}/lessons/{lesson}/progress` | `trainer.lessons.progress` | Same |

The dashboard routes mirror the trainer ones under `/dashboard`. Both areas are served by `App\Http\Controllers\LessonController`, because the eight actions are the same and `App\Policies\LessonPolicy` answers for both roles.

## Who may open a lesson

`App\Support\LessonAccess::refusal()` is the only place that decides. It answers `null` for a student whose `course_student` row is `approve`, and one of `not_enrolled`, `pending`, `rejected` or `draft` otherwise. The lesson page and the route that serves the file both ask it, so a page that hides a link and a route that hands over the bytes cannot disagree.

A trainer who names another trainer's course or lesson gets a 404, not a 403.

## The bytes

Uploads live on the `lessons` disk: `storage/app/lessons`, outside `public/`. `App\Support\LessonFiles` owns them:

- the type is read from the file's bytes (`getMimeType`), never from its name;
- the extension stored is the one that reading gives, so a PDF renamed `.mp4` is still a PDF;
- a `.docx`, `.xlsx` or `.pptx` arrives as `application/zip`, so the archive is opened and its manifest read to tell the three apart;
- the size cap and the accepted file types are the academy's settings, edited on `/dashboard/settings/academy` and read through `App\Support\LessonLimits`, so changing them changes what the form accepts with no file edited; `config/lessons.php` is only the fallback for a site that has never saved one;
- a replaced file is deleted once the row has stopped pointing at it, and a deleted course takes its `courses/{id}` directory with it.

`LessonFileController` serves the file with its sniffed type, `Content-Disposition` carrying the original name, `X-Content-Type-Options: nosniff`, `Cache-Control: private, no-store`, and byte ranges, so a video can be scrubbed. A PDF streams inline; everything else is a download.

## What a student sees

`lesson_progress` holds one row per student per lesson: when it was first opened, when they were last there, how far into a video they got, and when they said they had finished it. The course page uses it to say what is unopened and what is finished.

Completion is the student's own mark, not a page view, and it is the fact a certificate will be built on. [Progress, completion and the stalled list](progress.md) has the rule in full.
