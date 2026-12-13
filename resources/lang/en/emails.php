<?php

/*
 * The mail the application sends. Each message is written for one reader, and
 * the reader's own language is what it arrives in.
 */

return [

    'titles' => [
        'decision' => 'Enrollment decision',
        'submitted' => 'Enrollment request received',
        'new_request' => 'New enrollment request',
        'verify' => 'Verify your email address',
        'course_message' => 'A message from your trainer',
        'removed' => 'Enrollment removed',
        'review' => 'Your review',
    ],

    'subjects' => [
        'decision_approved' => 'Your enrollment in :course is approved',
        'decision_rejected' => 'Your enrollment in :course was not approved',
        'submitted' => 'We received your enrollment request for :course',
        'new_request' => 'New enrollment request: :course',
        'verify' => 'Verify your email address',
        'removed' => 'You were removed from :course',
        'removed_from_roster' => 'A student left your roster: :course',
        'review_published' => 'Your review of :course is published',
        'review_rejected' => 'Your review of :course was not published',
    ],

    'greeting' => 'Hello :name,',

    // The frame around a trainer's own words, sent to a course roster.
    'course_message' => [
        'course' => 'About your course: :course',
    ],

    'thanks' => 'Thanks,',

    'decision' => [
        'approved_before' => 'Good news: your enrollment in',
        'approved_after' => 'is approved. We will be in touch with the schedule.',
        'rejected_before' => 'We are sorry: your request to enroll in',
        'rejected_after' => 'was not approved this time. You are welcome to ask about another course.',
    ],

    'submitted' => [
        'received_before' => 'We received your request to enroll in',
        'received_after' => '.',
        'next' => 'Our team answers requests by hand, so you will get another email as soon as there is an answer. You can also follow the request from your account.',
        'fee' => 'Course fee: $:price',
        'fee_label' => 'Course fee:',
    ],

    'new_request' => [
        'intro' => 'A new enrollment request came in.',
        'student' => 'Student: :name',
        'email' => 'Email: :email',
        'speciality' => 'Speciality: :speciality',
        'course' => 'Course: :name',
        'fee' => 'Course fee: $:price',
        'fee_label' => 'Course fee:',
        'action' => 'Approve or reject it from the student page in the dashboard.',
        'trainer_action' => 'Open the course in your workspace to approve or reject it.',
    ],

    'removal' => [
        'student_intro' => 'Your enrollment on this course has ended:',
        'trainer_intro' => ':student is no longer on the roster for :course.',
        'by' => 'Ended by: :name',
        'student_next' => 'The place is free for someone else now. If you did not expect this, reply to this email and the academy will look into it.',
        'trainer_next' => 'The place is free again, so another student can be approved for it.',
    ],

    'review' => [
        'published_before' => 'Your review of',
        'published_after' => 'is published.',
        'published_next' => 'It is on the course page now, under the other reviews.',
        'rejected_before' => 'Your review of',
        'rejected_after' => 'was not published this time.',
        'rejected_next' => 'You can edit it and send it again from your enrollments page.',
    ],

    'verify' => [
        'intro' => 'Confirm that this address belongs to you and your student account is ready.',
        'button' => 'Verify my email address',
        'fallback' => 'If the button does not work, copy this link into your browser:',
        'lifetime' => 'The link works for :hours hours. If it has expired, ask for a new one from the verification page.',
        'ignore' => 'If you did not create this account, ignore this email and nothing will happen.',
    ],


    'reset_password' => [
        'title' => 'Set a new password',
        'intro' => 'Someone asked to set a new password for the student account on this address. If that was you, choose one below.',
        'button' => 'Set a new password',
        'fallback' => 'If the button does not work, copy this link into your browser:',
        'lifetime' => 'The link works once, and for :hours hour. If it has expired, ask for another one from the login page.',
        'ignore' => 'If this was not you, ignore this email: your password stays as it is.',
        'thanks' => 'Thanks,',
    ],
];
