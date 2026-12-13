# Enrolment requests and decisions

The current state is `course_student.status`. A unique index allows one row per student/course pair.

| Event | Result |
| --- | --- |
| Visitor submits a new request | An existing student is found by email without rewriting their details; a new email creates a student row. The requested course gets a `pending` pivot row. |
| Visitor asks for a course already on the student's list | No additional row and no second email. The course page states where the request stands instead of adding a refusal on top of it. |
| Verified student withdraws their pending request | The pivot row is deleted. There is no `cancelled` state. |
| Assigned trainer reports a pending request | Saves one internal report with the trainer’s identity, time, reason and note. No decision, status change or mail. The admin sees it beside the request. |
| Admin approves or rejects an existing row | The status changes to `approve` or `reject`; the admin can reverse a prior decision. Repeating the current status leaves it unchanged. |
| A rejection is recorded | A reason is required: one from the short list, or a sentence written under "another reason". The reject box opens with nothing chosen and will not post until one is picked. A preset is saved as its ID and the original text in both languages, and a written reason is saved as plain text. |
| A rejection arrives with no reason | Nothing is recorded and no email goes out; the request keeps its place in the queue. `DecideEnrollment` returns `NO_REASON` before it writes anything, so the rule holds for every caller and not only for the two screens that ask. |
| A rejection is reversed to an approval | The status becomes `approve` and every rejection reason field is cleared, so an approved row never keeps the reason it was once refused for. |
| An approval would go past the course capacity | Nothing is recorded and no email goes out. The request stays `pending` and the answer says the course is full. A course with no capacity set has no limit. |
| Admin adds a course directly | With no prior row, inserts an `approve` row without mail. With an existing row, uses the shared decision service: a changed status sends the approval email, while a row already approved stays unchanged. Both paths respect the capacity. |
| Admin removes an enrolment | Deletes the pivot row and logs its previous state. See [removal history](deletion.md#enrolment-removal). |
| Verified student asks for a place | Also writes a `payments` row for the course fee: `unpaid`, `EGP`, amount copied from `courses.price`, and a hold until `hold_expires_at`. The confirmation email carries the signed pay link. |
| Student opens the pay link and pays | Paymob's hosted checkout takes the money. The payment is marked `paid` only by a callback whose HMAC checks out; the return address the browser lands on marks nothing. |
| The hold window passes unpaid | `payments:release-expired` (every five minutes) writes `expired_at`. The place is free again and the payment reads "unpaid - place released"; the request stays `pending`. Reading a page computes the same state without the command. |
| A request arrives when the course is full | It is still recorded and queued, as before, but its payment carries no hold: there is no free place to keep. |
| An admin approves a request whose hold ran out | Allowed if there is a free place now; the approval counts approved students plus the active unpaid holds, so the last place cannot be given twice. |
| An admin approves an unpaid request | Allowed: approval is about capacity and eligibility. The place is the student's from then on and the hold can no longer take it away; the fee stays visible as unpaid. |

## What the course page says

[`front/courses/show.blade.php`](../../resources/views/front/courses/show.blade.php) carries one notice about the visitor's own row on that course, and offers the request form only while there is no row at all:

| The page load | The one notice |
| --- | --- |
| The redirect that follows a saved request | The confirmation, in the success colour: "Your request for :course is in...", or the line that says the copy could not be emailed. It comes from the `enrollment_submitted` flash, which is `true` when the student's copy went out and `false` when it did not. |
| Any later visit while the row is `pending` | "You already asked for :course. We will email you as soon as there is an answer." |
| The row is `approve` or `reject` | The enrolled line, or the not-approved line. |

[`EnrollmentController::request`](../../app/Http/Controllers/Student/EnrollmentController.php) flashes the outcome rather than a finished sentence, so the page folds the confirmation into the notice it already has instead of printing a second one, and the standing line never appears on the same load as the flash. The action under the notice opens the student's own list of requests.

## Where the request goes

- [`front/MessageController::enroll`](../../app/Http/Controllers/front/MessageController.php) checks the form token and honeypot before validating the submission. A new student without a name uses the email's local part. The course must exist and be active; public requests for an archived student address are refused. No student login is required to submit the form. The admin Add Course form also excludes archived courses, and its handler rejects a direct submission for one.
- [`Admin/EnrollmentRequestController`](../../app/Http/Controllers/Admin/EnrollmentRequestController.php) defaults to the `pending` queue, oldest request first. It can show `approve`, `reject` or `all`; non-pending views sort by request creation date descending, not decision date. The admin queue keeps archived-course and archived-student requests on record and marks them. The trainer queue shows pending requests for that trainer's courses only.
- [`RejectionReason`](../../app/Models/RejectionReason.php) supplies the choices from Settings to both roles. Updates, reordering and soft deletion affect future choices only. An old decision or report is read from its saved wording, not the current list. Free-text reasons are shown in the language they were written in.
- `App\Services\Payments\RecordPayment` writes the payment inside the same transaction that writes the request, and decides whether the request holds a place (it does when `Course::hasRoomForAnotherStudent()` says there is room, and `PAYMENT_SEAT_HOLD_HOURS` is above zero).
- `App\Services\Payments\PaymobGateway` creates the intention and verifies the callback signature; `App\Services\Payments\SettlePayment` is the only place a payment's money state changes, and `App\Services\Payments\ReleaseExpiredHolds` is what the command runs.
- [`DecideEnrollment`](../../app/Services/DecideEnrollment.php) locks the course and pivot row in a transaction, checks the state and the course capacity, saves the decision, and only then sends mail. Unchanged decisions produce no second email. The capacity is counted inside that transaction, after the course row is locked, so two approvals for the last place cannot both be recorded: the second waits for the lock, sees the seat taken and is refused. Only an `approve` row takes a place; a request that is waiting or was rejected takes none.

## Email

| Event | Recipient and mail class |
| --- | --- |
| Public request saved | `EnrollmentSubmitted` to the student; `NewEnrollmentRequest` separately to each admin. The submission does not send an email to the trainer. |
| Decision changes through the shared service | `EnrollmentDecision` to the student, with different copy for approval and rejection. A rejection prints the reason when there is one, in the reader's language, and says nothing extra when there is not. |
| First assignment with no prior row, unchanged decision, student withdrawal or admin removal | No email from these paths. |

Mail exceptions during submission and decision are reported without undoing the saved change. The submission response distinguishes whether the student's copy was sent. Admin or trainer decision screens report if the decision was saved but email failed.
