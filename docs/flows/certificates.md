# Certificates

A student who finishes every lesson of a course has earned something they can show. A certificate is that paper, the code printed on it, and the page anybody can check the code on.

## What issues one

Nothing but the student finishing the course. There is no route that issues a certificate, no button on the trainer's page, and no admin screen: the one action that has ever created one is a student marking their last unfinished lesson as finished.

Completion itself is defined in [progress and completion](progress.md): the student's own mark on each lesson, with drafts excluded. A certificate reads that same answer through `App\Support\CourseProgress`, so the page that says "finished" and the paper that proves it cannot disagree.

The hook is on the model rather than in the controller: `App\Models\LessonProgress` calls `App\Support\Certificates::sync()` whenever a row's `completed_at` changes. A seeder, a test, or a screen that has not been written yet cannot change completion and leave a certificate behind that says something the rows no longer say.

## What the paper says

The certificate carries the academy's name and logo from the settings, the student's name, the course's title, how many lessons it covered, the date it was issued, and the code a verifier types.

The three facts it certifies (name, course, lesson count) are copied into the row when it is issued. They are never read back from the student or the course. A student who later corrects their name, or a trainer who renames a course, does not rewrite a certificate that was already handed over. The branding is different: the logo and the academy's name come from the settings at the moment the page is drawn, because a renamed academy should not keep printing its old name on new copies of its own certificates.

## The three states

| State | What happened | What verification says |
| --- | --- | --- |
| valid | The student finished the course and still has | Genuine, with the facts |
| withdrawn | The student took a lesson back, so the course is no longer finished | Withdrawn, with the date, and that it should not be relied on |
| superseded | The course grew, the student finished the longer course, and a newer certificate took over | Replaced, naming what the older one covered |

A withdrawn certificate comes back with the same code when the student finishes the lesson again: it is the same achievement, and a link they already sent somewhere keeps working. A superseded one never comes back, because the newer certificate covers the same course and more.

## When a lesson is added after a certificate was issued

This is the case worth being honest about. Three things are true at once, and the site says all three:

1. The certificate stays valid. It certified a course with the lessons it had, and that was true. Withdrawing it would punish the student for the academy's decision to add a lesson.
2. The student is no longer finished with the course as it now stands, so the course page stops saying they are, and the block that points at the certificate disappears. Their certificate list still shows it.
3. The verification page says the certificate is genuine and adds that the course now has more lessons than the certificate covers. A verifier can see both numbers and decide what they mean.

If the student finishes the new lessons, a second certificate is issued for the longer course and the first is marked superseded. Both stay on the roll, both still answer, and neither code is reused.

## The code

Twelve characters from a thirty-one letter alphabet with no `0`/`O` and no `1`/`I`/`L`, so a code read off paper and typed back in cannot be mistyped into a different code. It is drawn with `random_int`, not counted up: verification is open to anybody, and a counter would let a stranger walk the roll a number at a time. That is about 59 bits, printed in three groups of four: `7K3M-9QXF-2BWT`.

Dashes are optional when verifying, and lower case is accepted, because that is how a code arrives when somebody types it from a sheet.

## The PDF

Drawn when it is asked for, not stored. The row holds the facts and the page is a template, so a download is always the current truth, a fixed typo fixes every certificate ever handed out, and there is no file to back up, clean up or serve with the wrong headers.

The rendering is [mPDF](https://mpdf.github.io/), added as a composer dependency for two reasons: it is pure PHP, so it runs on the machine the academy already has (XAMPP, no extra binary to install), and it sets Arabic properly, picking an Arabic face by script, so the sheet reads right in Arabic without a font file in the repository. The markup lives in `resources/views/certificates/document.blade.php` and is used twice: the student's page shows it as it is, and the download turns the same markup into a PDF. Two copies would drift.

## Routes

| Method | Path | Name | Who |
| --- | --- | --- | --- |
| GET | `/student/certificates` | `student.certificates.index` | A signed-in student |
| GET | `/student/certificates/{certificate}` | `student.certificates.show` | The student it names |
| GET | `/student/certificates/{certificate}/download` | `student.certificates.download` | The student it names |
| GET | `/verify` | `certificates.verify` | Anybody |
| GET | `/verify/{code}` | `certificates.verify.code` | Anybody |
| GET | `/trainer/courses/{course}/certificates` | `trainer.courses.certificates` | The trainer who owns the course |

Somebody else's certificate answers 404 rather than 403, like the rest of the student area: confirming that a certificate exists is itself something only its owner should learn.

The two verification routes are open on purpose, and counted per connection (`throttle:30,1`). A wrong code is the same page with the code echoed back, so trying codes one after another learns nothing except that the last one was wrong.

## What each page says

- **`student.certificates.index`** lists everything the student has been issued, newest first, with the course, the date, the lessons covered, the code and the state.
- **`student.certificates.show`** shows the certificate, the code, a download, and the address a verifier would use. A withdrawn or replaced certificate says so above the paper, so nobody prints one first and finds out afterwards.
- **`certificates.verify`** is the form and the answer: whether the code exists, what it certifies, whether it still stands, and, when the course has grown, how many lessons it covered against how many the course has now.
- **`trainer.courses.certificates`** is the course's record: who was issued one, when, for how many lessons, and the code, with a link to check it. It is read only. A trainer can no more issue a certificate than they can finish a lesson for a student.

The student's course page carries a block pointing at the certificate once it exists, and the student area's menu carries a "my certificates" entry, so neither is something a student has to know the address of.

## What is not here

- No revocation by an admin or a trainer. A certificate stops standing because the fact behind it stopped being true, not because somebody decided to take it back. If the academy ever needs to withdraw one by hand, that is a new decision with its own column and its own reason.
- A student removed from a course keeps their certificate. Removing a place is not the same as un-earning the paper, and the page that proves they finished has to stay reachable for the employer they send it to.
