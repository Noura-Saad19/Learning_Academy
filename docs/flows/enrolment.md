# Enrolment requests and decisions

The current state is `course_student.status`. A unique index allows one row per student/course pair.

| Event | Result |
| --- | --- |
| Visitor submits a new request | An existing student is found by email without rewriting their details; a new email creates a student row. The requested course gets a `pending` pivot row. |
| Visitor asks for a course already on the student's list | No additional row. The form returns an error specific to `pending`, `approve` or `reject`. |
| Verified student withdraws their pending request | The pivot row is deleted. There is no `cancelled` state. |
| Assigned trainer answers a pending request | `pending` becomes `approve` or `reject`. The trainer cannot reverse an answer. |
| Admin approves or rejects an existing row | The status changes to `approve` or `reject`; the admin can reverse a prior decision. Repeating the current status leaves it unchanged. |
| An approval would go past the course capacity | Nothing is recorded and no email goes out. The request stays `pending` and the answer says the course is full. A course with no capacity set has no limit. |
| Admin adds a course directly | With no prior row, inserts an `approve` row without mail. With an existing row, uses the shared decision service: a changed status sends the approval email, while a row already approved stays unchanged. Both paths respect the capacity. |
| Admin removes an enrolment | Deletes the pivot row and logs its previous state. See [removal history](deletion.md#enrolment-removal). |
| Verified student asks for a place | Also writes a `payments` row for the course fee: `unpaid`, `EGP`, amount copied from `courses.price`, and a hold until `hold_expires_at`. The confirmation email carries the signed pay link. |
| Student opens the pay link and pays | Paymob's hosted checkout takes the money. The payment is marked `paid` only by a callback whose HMAC checks out; the return address the browser lands on marks nothing. |
| The hold window passes unpaid | `payments:release-expired` (every five minutes) writes `expired_at`. The place is free again and the payment reads "unpaid - place released"; the request stays `pending`. Reading a page computes the same state without the command. |
| A request arrives when the course is full | It is still recorded and queued, as before, but its payment carries no hold: there is no free place to keep. |
| An admin approves a request whose hold ran out | Allowed if there is a free place now; the approval counts approved students plus the active unpaid holds, so the last place cannot be given twice. |
| An admin approves an unpaid request | Allowed: approval is about capacity and eligibility. The place is the student's from then on and the hold can no longer take it away; the fee stays visible as unpaid. |

## Where the request goes

- [`front/MessageController::enroll`](../../app/Http/Controllers/front/MessageController.php) checks the form token and honeypot before validating the submission. A new student without a name uses the email's local part. The course must exist and be active; public requests for an archived student address are refused. No student login is required to submit the form. The admin Add Course form also excludes archived courses, and its handler rejects a direct submission for one.
- [`Admin/EnrollmentRequestController`](../../app/Http/Controllers/Admin/EnrollmentRequestController.php) defaults to the `pending` queue, oldest request first. It can show `approve`, `reject` or `all`; non-pending views sort by request creation date descending, not decision date. The admin queue keeps archived-course and archived-student requests on record and marks them. The trainer queue shows pending requests for that trainer's courses only.
- `App\Services\Payments\RecordPayment` writes the payment inside the same transaction that writes the request, and decides whether the request holds a place (it does when `Course::hasRoomForAnotherStudent()` says there is room, and `PAYMENT_SEAT_HOLD_HOURS` is above zero).
- `App\Services\Payments\PaymobGateway` creates the intention and verifies the callback signature; `App\Services\Payments\SettlePayment` is the only place a payment's money state changes, and `App\Services\Payments\ReleaseExpiredHolds` is what the command runs.
- [`DecideEnrollment`](../../app/Services/DecideEnrollment.php) locks the course and pivot row in a transaction, checks the state and the course capacity, saves the decision, and only then sends mail. Unchanged decisions produce no second email. The capacity is counted inside that transaction, after the course row is locked, so two approvals for the last place cannot both be recorded: the second waits for the lock, sees the seat taken and is refused. Only an `approve` row takes a place; a request that is waiting or was rejected takes none.

## Email

| Event | Recipient and mail class |
| --- | --- |
| Public request saved | `EnrollmentSubmitted` to the student; `NewEnrollmentRequest` separately to each admin. The submission does not send an email to the trainer. |
| Decision changes through the shared service | `EnrollmentDecision` to the student, with different copy for approval and rejection. |
| First assignment with no prior row, unchanged decision, student withdrawal or admin removal | No email from these paths. |

Mail exceptions during submission and decision are reported without undoing the saved change. The submission response distinguishes whether the student's copy was sent. Admin or trainer decision screens report if the decision was saved but email failed.
