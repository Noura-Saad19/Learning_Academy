<?php

/*
 * The words of course and trainer reviews.
 *
 * The rest of the site still keeps its English inside its views; the strings
 * this feature adds live here so a second language is one file to translate,
 * beside the framework's own files in this folder.
 */

return [
    // the public course page
    'section_eyebrow' => 'student voices',
    'section_heading' => 'Reviews',
    'average_out_of_five' => ':average out of 5',
    'review_count' => '{0} no reviews|{1} :count review|[2,*] :count reviews',
    'no_reviews' => 'No reviews yet.',
    'no_reviews_hint' => 'A student can review this course once their enrolment is approved. Their words appear here after the academy has read them.',
    'course_rating' => 'Course rating',
    'trainer_rating' => 'Trainer rating',
    'trainer_no_rating' => 'No reviews yet',
    'rating_label_of_five' => ':rating out of 5',
    // the review form: who teaches the course being reviewed
    'taught_by' => 'Taught by :trainer',
    'published_locked' => 'This review is published, so it can no longer be edited.',
    // A rejected review is closed to its writer too. The academy records no
    // reason with that decision, so the sentence does not invent one.
    // The reason a review was refused, which the admin writes and the student
    // reads. Required on the admin form, and shown on the student's own row.
    'reason_label' => 'Why it is refused',
    'reason_placeholder' => 'For example: it names a person who is not in the course.',
    'reason_hint' => 'The student reads this, and the review cannot be edited once it is refused, so say what to change.',
    'reason_required' => 'Write the reason the review is refused. The student reads it.',
    'reason_too_long' => 'Keep the reason to 500 characters.',
    'rejected_reason' => 'This review was not published, so it can no longer be edited. The academy\'s reason: :reason',

    'rejected_locked' => 'This review was not published, so it can no longer be edited. The academy did not record a reason with that decision.',
    // a course card in the catalog and on the homepage
    'course_no_rating' => 'No reviews yet',
    'course_rating_link' => 'Rated :average out of 5 from :count. Read the reviews.',

    // the student area
    'column_heading' => 'Review',
    'write_review' => 'Write a review',
    'edit_review' => 'Edit your review',
    'form_heading' => 'Review :course',
    'form_intro' => 'The academy reads every review before it appears on the course page.',
    'moderation_rule' => 'The academy refuses abuse, spam and other people\'s personal data. It does not refuse an opinion you hold about the course.',
    'your_rating' => 'Your rating',
    'rating_choice' => ':rating out of 5',
    'your_review' => 'Your review',
    'review_hint' => 'What the course gave you, in your own words.',
    'send_review' => 'Send the review',
    'save_review' => 'Save the review',
    'back_to_enrollments' => 'Back to my enrollments',
    'status_pending' => 'Waiting for the academy to read it',
    'status_published' => 'Published',
    'status_rejected' => 'Not published',
    // the short form, for a badge in a table cell
    'status_pending_short' => 'Waiting',
    'status_published_short' => 'Published',
    'status_rejected_short' => 'Rejected',
    'sent_notice' => 'Thanks. Your review of :course is waiting for the academy to publish it.',
    'saved_notice' => 'Your review of :course was saved and is waiting for the academy to publish it.',
    'enrolment_required' => 'Only a student whose enrolment is approved can review this course.',

    // the admin queue
    'admin_heading' => 'Reviews',
    'admin_intro' => ':pending waiting for a decision out of :total written. A review reaches the course page only once it is published.',
    'tab_pending' => 'Waiting for a decision',
    'tab_published' => 'Published',
    'tab_rejected' => 'Rejected',
    'tab_all' => 'All reviews',
    'column_student' => 'Student',
    'column_course' => 'Course',
    'column_rating' => 'Rating',
    'column_review' => 'Review',
    'column_written' => 'Written',
    'column_status' => 'Status',
    'column_decision' => 'Decision',
    'publish' => 'Publish',
    'reject' => 'Reject',
    'confirm_reject' => 'Reject this review? It stays off the course page.',
    'decided' => 'Decided',
    'empty_pending' => 'Nothing is waiting. Every review has an answer.',
    'empty_all' => 'No student has written a review yet.',
    'empty_status' => 'Nothing with this status yet.',
    'published_notice' => 'The review is published on the course page.',
    'rejected_notice' => 'The review was rejected and stays off the course page.',
    'search_placeholder' => 'Search by student name, email or course',
    'status_filter' => 'Review status',

        'empty_title' => 'Nothing here',
        'empty_search' => 'Nothing matches ":search".',
        'clear_search' => 'Clear the search',
        'see_all' => 'See all reviews',
        'count_choice' => '{0} no reviews|{1} :count review|[2,*] :count reviews',
];
