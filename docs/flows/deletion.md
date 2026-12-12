# Archiving, deletion and enrolment removal

## Archiving

Admins can archive or unarchive courses and students. `archived_at = null` means active; archiving sets a timestamp, and unarchiving clears it. Neither action removes the record, its enrolments, reviews or removal history.

- Archived courses are excluded from the public homepage and category pages; their public detail route returns 404. Neither the public enrolment form nor admin direct assignment accepts an archived course.
- A public enrolment request for an existing archived student is refused. Archiving isn't a student login or session control: the student authentication and verification middleware do not check `archived_at`.
- Admin course and student lists still show archived rows with a badge. The dashboard counts active and archived rows separately, and the request queue retains and marks affected requests. Archiving does not change an existing request's status.

## Hard deletion

| Record | When deletion is blocked |
| --- | --- |
| Category or trainer | Any course references the record. Move the courses first. |
| Course or student | Any `course_student` row references the record, even if its status is `reject`. Use archive to keep that history. |

The admin handlers check dependencies before deleting and return an explanation if blocked. After a successful course or trainer delete, the handler removes its image file if present. A successful hard delete of a student or course cascades to its reviews, and deleting a trainer cascades to their `trainer_permissions` rows; a removal history row survives with the affected foreign key set null.

## Enrolment removal

- **Admin:** `admin.students.removeCourse` removes the selected student/course row in any status. It saves the previous status, timestamp, student name/email, course name and the name of the person who removed it in `enrollment_removals` in the same transaction as deleting the pivot. The admin's student courses page shows that student's history newest first. A missing enrolment returns 404.
- **Trainer:** `trainer.courses.remove` removes a confirmed place on the trainer's own course through the same `RemoveEnrollment` service. Both areas record who ended the enrolment in `removed_by_type`/`removed_by_id`, which point at the `Admin` or the `Trainer`; `removed_by_name` keeps that person's name as a snapshot for the page to print. Rows written before that pair existed name their admin in `admin_id` and were backfilled from it.
- **Student:** `student.enrollments.cancel` deletes only that student's own `pending` row. It doesn't write a removal entry. A decided row cannot be withdrawn through this route.
- **Rejection:** changes the pivot to `reject`; it does not delete the enrolment.

Archive, unarchive, record deletion and enrolment removal do not send mail from these handlers. Rejection through the decision service sends [decision mail](enrolment.md#email) when the state changes. Removal deletes the pivot, not a review: reviews reference courses and students directly, not the enrolment row.

Source: [admin controllers](../../app/Http/Controllers/Admin), [student enrolment controller](../../app/Http/Controllers/Student/EnrollmentController.php) and [database constraints](../data-model.md#relationships-and-integrity).
