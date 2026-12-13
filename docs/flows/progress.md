# Progress, completion and the stalled list

There are no live sessions on a course, so the lesson pages are the register. A student marks each lesson as finished when they have read it, and their trainer reads the class from that.

## One row per student per lesson

`lesson_progress` holds one row for each student and lesson: when they first opened it, when they were last there, the deepest point a video player reported, the length the player said the file was, and when the student said they had finished.

The row is created the first time a student touches a lesson, by any of the three things that touch one (opening the page, marking it finished, reporting a player position), and updated after that. A student who reads a lesson five times has one row, not five.

## What completion means

`completed_at` is written by one action and nothing else: the student pressing **Mark as finished** on the lesson page. It is the fact a certificate will be issued on, so nothing infers it:

- opening a lesson records an open and leaves completion alone;
- the player's position is stored as evidence, and never sets completion;
- a trainer cannot mark a lesson finished for a student;
- a student can take the mark back, because pressing it by mistake should not need their trainer.

A course counts as finished when every lesson the student was given is finished. Drafts are not part of that: a draft is the trainer's own copy, so it neither counts towards progress nor holds a certificate back. A course with no lessons is not finished.

## How far a student got

For an uploaded video the player reports its position every fifteen seconds while it plays and once when it stops. The server keeps the deepest point it has been told, so going back to re-watch the opening minute does not un-watch the rest.

- A reported length of zero is a player that has not read the file yet, not a file of no length: it is ignored and the stored length is left alone.
- A position past the end of the file is the end of the file.
- `config/lessons.php` holds `progress.near_end_share` (0.9): the last tenth of a video is where the sign-off is, and a player that stops on the final second never reports the very end.

The other three kinds of lesson (file, notes, an embedded YouTube or Vimeo video) have no position to report. An embed is another site's player and cannot be read from here, so those lessons carry opened and finished and nothing in between.

## The stalled list

A student is **stalled** when they opened a lesson on the course, have not finished the course, and nothing has happened on it for `config/lessons.php`'s `progress.stalled_after_days` (seven days; `LESSON_STALLED_AFTER_DAYS` in `.env`).

Somebody who never opened anything is **not started**, not stalled: the two need different words and a different follow-up from a trainer. A student who has finished the course is never stalled, however long ago that was.

## Routes

| Method | Path | Name | Who |
| --- | --- | --- | --- |
| GET | `/trainer/courses/{course}/progress` | `trainer.courses.progress` | The trainer who owns the course |
| GET | `/trainer/courses/{course}/lessons/{lesson}/progress` | `trainer.lessons.progress` | Same |
| POST | `/student/lessons/{lesson}/complete` | `student.lessons.complete` | An approved student |
| POST | `/student/lessons/{lesson}/incomplete` | `student.lessons.incomplete` | Same |
| POST | `/student/lessons/{lesson}/position` | `student.lessons.position` | Same, videos only |

The three student routes ask `App\Support\LessonAccess` for the same answer the lesson page asks, so a student who may not open a lesson may not mark it or report a position either. The two trainer routes answer 404 for a course that is not theirs, and for a lesson that belongs to another course.

## What each page says

- **The student's course page** carries the progress bar, the count of finished lessons, and the next lesson they have not finished. Each lesson row says finished (with the date), opened (with the date), or not opened yet.
- **The lesson page** carries the mark itself, the position the student has reached, and the lesson either side.
- **`trainer.courses.progress`** carries three numbers (lessons on the course, students who finished it, students stalled), one row per confirmed place with opened and finished counts, a bar, the last date they were there and a pill that says finished, stalled, in progress or not started, and one row per lesson with how many of the class opened it and finished it. A search by name and a filter for stalled or finished narrow the list; both travel in the address.
- **`trainer.lessons.progress`** is one lesson student by student: when each opened it, when each finished it, and how far into the video each of them got.

Only students whose place on the course is confirmed are counted or listed. A student taken off the course keeps their own reading, which is what happened, but they leave the report: it is about the class.

The report is the trainer's. The dashboard has no progress route, and the numbers come from the same `App\Support\CourseProgress` the student's own page reads, so the two cannot disagree.
