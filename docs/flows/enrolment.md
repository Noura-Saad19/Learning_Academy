# Enrolment requests and decisions

The current state is `course_student.status`. A unique index allows one row per student/course pair.

| Event | Result |
| --- | --- |
| Visitor submits a new request | An existing student is found by email without rewriting their details; a new email creates a student row. The requested course gets a `pending` pivot row. |
| Visitor asks for a course already on the student's list | No additional row. The form returns an error specific to `pending`, `approve` or `reject`. |
| Verified student withdraws their pending request | The pivot row is deleted. There is no `cancelled` state. |
| Assigned trainer answers a pending request | `pending` becomes `approve` or `reject`. The trainer cannot reverse an answer. |
| Admin approves or rejects an existing row | The status changes to `approve` or `reject`; the admin can reverse a prior decision. Repeating the current status leaves it unchanged. |
| Admin adds a course directly | The row is inserted as `approve`, or its existing status changes to `approve` while preserving `created_at`. This bypasses the pending queue. |

## Where the request goes

- [`front/MessageController::enroll`](../../app/Http/Controllers/front/MessageController.php) checks the form token and honeypot before validating the submission. A new student without a name uses the email's local part. Course ID must exist. No student login is required to submit the form.
- [`Admin/EnrollmentRequestController`](../../app/Http/Controllers/Admin/EnrollmentRequestController.php) defaults to the `pending` queue, oldest request first. It can show `approve`, `reject` or `all`; non-pending views sort by request creation date descending, not decision date. The trainer queue shows pending requests for that trainer's courses only.
- [`DecideEnrollment`](../../app/Services/DecideEnrollment.php) locks the course and pivot row in a transaction, checks the state, saves the decision, and only then sends mail. Unchanged decisions produce no second email.

## Email

| Event | Recipient and mail class |
| --- | --- |
| Public request saved | `EnrollmentSubmitted` to the student; `NewEnrollmentRequest` separately to each admin. The submission does not send an email to the trainer. |
| Decision changes through the shared service | `EnrollmentDecision` to the student, with different copy for approval and rejection. |
| Direct assignment, unchanged decision or student withdrawal | No email from these paths. |

Mail exceptions during submission and decision are reported without undoing the saved change. The submission response distinguishes whether the student's copy was sent. Admin or trainer decision screens report if the decision was saved but email failed.
