<?php

/*
 * The reason a request was rejected: the picker an admin or a trainer answers
 * with, the words the student reads, and the mail that carries them.
 *
 * A preset is stored as its key, so the same decision reads in the language of
 * whoever opens it next.
 */
return [
    'report_title' => 'Report to admin',
    'report_note' => 'Note for the admin',
    'report_private' => 'Only the administration sees this report. It does not change the request status.',
    'report_other' => 'If you chose Another reason, write it here',
    'send_report' => 'Send report',
    'report_received' => 'Reported to admin',
    'trainer_report' => 'Trainer report',
    'report_invalid' => 'Choose an available reason or write one under "Another reason".',
    'report_answered' => 'The administration has already answered this request.',
    'report_already_sent' => 'This request has already been reported.',
    'report_sent' => 'Report sent to the administration.',
    'title' => 'Rejection reason',
    'subtitle' => 'The student reads this on their enrollments page and in the email that tells them the decision.',
    'label' => 'Reason',
    'choose' => 'Choose a reason',
    'other' => 'Another reason',
    'other_label' => 'Write the reason',
    'other_placeholder' => 'A short sentence the student will read',
    'student_sees' => 'The student will read',
    'confirm' => 'Reject the request',
    'required' => 'Pick a reason before rejecting this request, or write one under "Another reason".',
    'keep_waiting' => 'Keep it waiting',

    // The student's own side: the button beside the badge, and the box it opens.
    'why' => 'Why?',
    'student_title' => 'Why this request was rejected',
    'student_course' => 'Course',
    'student_reason' => 'Reason',
    'student_decided' => 'Decided on',
    'no_reason' => 'No reason was recorded for this decision.',
    'close' => 'Close',
];
