<?php

/*
 * The reason a request was rejected: the picker an admin or a trainer answers
 * with, the words the student reads, and the mail that carries them.
 *
 * A preset is stored as its key, so the same decision reads in the language of
 * whoever opens it next.
 */
return [
    'title' => 'Rejection reason',
    'subtitle' => 'The student reads this on their enrollments page and in the email that tells them the decision.',
    'label' => 'Reason',
    'choose' => 'Choose a reason',
    'other' => 'Another reason',
    'other_label' => 'Write the reason',
    'other_placeholder' => 'A short sentence the student will read',
    'add_reason' => 'Add a reason',
    'trainer_toggle' => 'Reason for rejecting',
    'student_sees' => 'The student will read',
    'confirm' => 'Reject the request',
    'required' => 'Pick a reason before rejecting this request, or write one under "Another reason".',
    'keep_waiting' => 'Keep it waiting',

    'reasons' => [
        'payment_window' => 'The payment was not made within the given time',
        'incomplete_details' => 'The request details are incomplete',
        'course_full' => 'The course is full',
    ],

    // The student's own side: the button beside the badge, and the box it opens.
    'why' => 'Why?',
    'student_title' => 'Why this request was rejected',
    'student_course' => 'Course',
    'student_reason' => 'Reason',
    'student_decided' => 'Decided on',
    'no_reason' => 'No reason was recorded for this decision.',
    'close' => 'Close',
];
