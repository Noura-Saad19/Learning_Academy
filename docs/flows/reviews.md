# Course reviews and moderation

1. A verified student opens or submits their review from the enrolments page. [`Student/ReviewController`](../../app/Http/Controllers/Student/ReviewController.php) checks for an `approve` pivot row for that student and course; a pending or rejected request does not qualify. The form accepts an integer rating from 1 to 5 and review text up to 2,000 characters.
2. Saving creates or replaces the student's single review for that course and sets it to `pending`, including edits to a published or rejected review. A pending review is not public.
3. [`Admin/ReviewController`](../../app/Http/Controllers/Admin/ReviewController.php) shows the moderation queue. It defaults to pending, oldest submission first, and can filter by `published`, `rejected` or `all` and search by student name/email or course name. Approve sets `published`; reject sets `rejected`. Admins can reverse either decision. Trainers do not moderate reviews.
4. Public course pages display published reviews; course cards and trainer lines show ratings from published reviews. [`Review::summaryByTrainer()`](../../app/Models/Review.php) averages the underlying published reviews across the trainer's courses, not the course averages. That query does not filter archived courses. An enrolment removal does not automatically unpublish a previously published review.

Review submission, editing and moderation use on-page status messages, not email. Homepage testimonials in `testmonials` are separate from these student reviews.
