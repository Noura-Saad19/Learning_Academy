<?php

/*
 * The student area: sign in, register, verify the address, and the list of
 * course requests.
 */

return [

    /*
     * The words a search result shows for the student area. :academy is the
     * academy's own name, from the settings the dashboard edits.
     */
    'meta' => [
        'login' => 'Log in to your :academy student account to see the courses you have asked for and the status of each request.',
        'register' => 'Create your :academy student account with the email you enrolled with, then track your course requests.',
        'verify' => 'Confirm the email address on your :academy student account so you can log in and track your course requests.',
        'enrollments' => 'The courses you have asked :academy for, with the status of each request.',
    ],

    'crumb_student' => 'Student',
    'crumb_login' => 'Login',
    'crumb_register' => 'Register',
    'crumb_verify' => 'Verify',
    'crumb_enrollments' => 'My Enrollments',
    'crumb_home' => 'Homepage',

    'eyebrow' => 'student area',

    'login' => [
        'heading' => 'Student Login',
        'title' => 'Log in to your account',
        'subtitle' => 'Track your course requests and their status.',
        'email' => 'Email address',
        'password' => 'Password',
        'submit' => 'Log in',
        'forgot' => 'Forgot your password?',
        'no_account' => 'No account yet?',
        'create_one' => 'Create one',
        'trainer_login' => 'Go to the trainer login',
        'admin_login' => 'Go to the dashboard login',
        'create_hint' => 'with the email you used to enroll.',
    ],

    'register' => [
        'heading' => 'Student Registration',
        'title' => 'Create your account',
        'subtitle' => 'Use an address the academy can reach you on.',
        'name' => 'Name',
        'email' => 'Email address',
        'phone' => 'Mobile number',
        'phone_help' => 'An Egyptian mobile number, like 01012345678. The payment asks for it.',
        'password' => 'Password',
        'password_help' => 'At least 12 characters, with an uppercase letter, a lowercase letter, a number and a symbol.',
        'confirm' => 'Confirm password',
        'confirm_help' => 'Type the same password again.',
        'submit' => 'Create account',
        'for_course' => 'You are creating an account to request a place on :course.',
        'have_account' => 'Already have an account?',
        'login' => 'Log in',
    ],

    /*
     * The browser checks the password before the form is sent, so these are
     * read by the script on the page as well as shown as help text.
     */
    'password_rules' => [
        'length' => 'at least 12 characters',
        'uppercase' => 'an uppercase letter',
        'lowercase' => 'a lowercase letter',
        'number' => 'a number',
        'symbol' => 'a symbol',
        'needs' => 'The password needs :missing.',
        'mismatch' => 'The two passwords do not match.',
        'list_and' => 'and',
        'list_comma' => ', ',
    ],

    'verify' => [
        'heading' => 'Verify Your Email',
        'eyebrow' => 'one more step',
        'title' => 'Check your inbox',
        'sent_to' => 'We sent a link to :email. Open it to confirm the address. The link works for :hours hours.',
        'unknown_email' => 'your email address',
        'link_lifetime' => 'Open it to confirm the address. The link works for :hours hours.',
        'until_confirmed' => 'Confirm your email address before requesting a course.',
        'need_new_link' => 'Need a new link?',
        'email' => 'Email address',
        'password' => 'Password',
        'password_help' => 'We ask for it so nobody can flood your inbox.',
        'send' => 'Send a new link',
        'back_to_login' => 'Back to login',
    ],

    'enrollments' => [
        'heading' => 'My Enrollments',
        'log_out' => 'Log out',
        'empty_title' => 'No requests yet',
        'empty_body' => 'When you ask to enroll in a course it shows up here, with the date you asked and whether it is still pending, approved or rejected.',
        'browse' => 'Browse the courses',
        'course' => 'Course',
        'category' => 'Category',
        'trainer' => 'Trainer',
        'requested' => 'Requested',
        'status' => 'Status',
        'payment' => 'Payment',
        'pay_now' => 'Pay now',
        'cancel' => 'Cancel request',
        'cancel_confirm' => 'Cancel this request?',
        'cancel_title' => 'Cancel the request for',
        'cancel_body' => 'The request is withdrawn and the place goes back to the academy. You can ask for this course again later.',
        'cancel_modal_confirm' => 'Cancel the request',
        'cancel_modal_keep' => 'Keep it',
        'cancel_modal_close' => 'Close',
        'cancel_failed' => 'The request wasn\'t cancelled. Try again.',
        'empty_after_cancel' => 'No requests left. When you ask to enroll in a course it shows up here.',
        'no_longer_offered' => 'No longer offered',
        'search_placeholder' => 'Search your courses by name',
        'empty_filtered' => 'None of your requests match these filters.',
        // A course that costs nothing, on the student's own list.
        'free' => 'Free',
    ],


    /*
     * The student's own account: the name and the address the academy writes
     * to, and the password.
     */
    'lessons' => [
        'meta' => [
            'course' => ':course, from :academy',
        ],
        'back_to_course' => '← Back to the course',
        'heading' => 'Lessons',
        'count' => ':count lesson|:count lessons',
        'empty_title' => 'No lessons yet',
        'empty_body' => 'Your trainer has not put a lesson on this course yet. It will appear here when they do.',
        'open' => 'Open lesson',
        'opened' => 'Opened',
        'new' => 'Not opened yet',
        'opened_on' => 'First opened :date',
        'column_position' => '#',
        'column_lesson' => 'Lesson',
        'column_kind' => 'Content',
        'column_status' => 'Status',
        'trainer' => 'Trainer',
        'previous' => 'Previous lesson',
        'next' => 'Next lesson',
        'notes' => 'Lesson notes',
        'view_file' => 'Open the file',
        'download' => 'Download',
        'file_hint' => 'Opens in a new tab, or downloads to your device.',
        'external_hint' => 'This video is hosted on :provider and plays from there.',
        'completed' => 'Finished',
        'completed_on' => 'Finished :date',
        'progress_done' => 'Finished :done of',
        'progress_heading' => 'Your progress',
        'progress_aria' => ':percent percent of the course finished',
        'continue_label' => 'Continue with',
        'finished_course' => 'You have finished every lesson on this course',
        'mark_complete' => 'Mark as finished',
        'mark_complete_hint' => 'Your certificate will be built on this.',
        'mark_incomplete' => 'Mark as not finished',
        'watched_to' => 'You watched up to :position of :duration',
        'position_video_only' => 'Only a video lesson reports a position.',

    'flash' => [
            'watch_first' => 'Watch :percent% of the video before marking this lesson as finished.',
            'completed' => 'Lesson marked as finished.',
            'reopened' => 'Lesson marked as not finished.',
        ],
        'awaiting_approval' => 'Your payment went through, so the lessons below are open to you. Your request is still with the academy: it decides whether your place is confirmed.',
        'refused' => [
            'not_enrolled' => 'You are not on this course, so its lessons are closed to you.',
            'pending' => 'Your request for this course is still waiting for the academy. Its lessons open once it is approved.',
            'rejected' => 'Your request for this course was not approved, so its lessons are closed to you.',
            'draft' => 'This lesson is not published yet.',
        ],
    ],
    'profile' => [
        'heading' => 'My Profile',
        'crumb' => 'My Profile',
        'meta_description' => 'Your name, email address and password on your :academy student account.',
        'student_role' => 'Student',
        'joined' => 'Joined :date',
        'email_confirmed' => 'Email confirmed',
        'email_unconfirmed' => 'Email not confirmed',
        'your_details' => 'Your details',
        'details_hint' => 'The name and the address the academy uses to reach you.',
        'name' => 'Name',
        'name_hint' => 'The name on your reviews and in the academy\'s emails to you.',
        'email' => 'Email address',
        'email_hint' => 'If you change it, we send a new confirmation link. You can still use your account, but must confirm the new address before requesting a course.',
        'speciality' => 'Speciality',
        'speciality_hint' => 'Optional. For example: accountant or web designer.',
        'save_details' => 'Save details',
        'change_password' => 'Change password',
        'password_note' => 'Changing your password signs you out on any other device.',
        'current_password' => 'Current password',
        'new_password' => 'New password',
        'confirm_password' => 'Confirm new password',
        'password_help' => 'At least 12 characters, with an uppercase letter, a lowercase letter, a number and a symbol.',
        'update_password' => 'Change password',
        // The student's own photo, on their profile page.
        'photo_heading' => 'Your photo',
        'photo_hint' => 'A photo of you helps the academy put a face to your name.',
        'photo' => 'Photo',
        'photo_keep' => 'A JPG or PNG. Leave it empty to keep the photo you already have.',
        'remove_photo' => 'Remove my photo',
        'remove_photo_hint' => 'Ticked, your photo and its file are deleted when you save. A new photo uploaded at the same time replaces it instead.',
        'save_photo' => 'Save photo',
    ],

    'forgot' => [
        'heading' => 'Forgot Your Password',
        'title' => 'Set a new password',
        'body' => 'Tell us the email address on your account and we will send you a link to set a new password.',
        'submit' => 'Email me a link',
        'back_to_login' => 'Back to login',
        'crumb' => 'Forgot password',
    ],

    // The page a student the academy wrote by hand opens to set a password for
    // the first time.
    'set' => [
        'heading' => 'Set Your Password',
        'crumb' => 'Your password',
        'title' => 'Choose your password',
        'body' => 'For the student account on :email. The link works once.',
        'all_fields' => 'All fields are required.',
        'new_password' => 'Password',
        'confirm_password' => 'Confirm password',
        'password_help' => 'At least twelve characters, with an upper and a lower case letter, a number and a symbol.',
        'save' => 'Save my password',
        'back_to_login' => 'Back to login',
    ],

    'reset' => [
        'heading' => 'Set a New Password',
        'crumb' => 'New password',
        'title' => 'Choose a new password',
        'body' => 'Setting it for :email. The link works once.',
        'all_fields' => 'All fields are required.',
        'new_password' => 'New password',
        'confirm_password' => 'Confirm password',
        'password_help' => 'At least twelve characters, with an upper and a lower case letter, a number and a symbol.',
        'save' => 'Save the new password',
        'back_to_login' => 'Back to login',
    ],
    'course_qa' => [
    'title' => 'Questions and answers',
    'intro' => 'Ask here and every student on this course reads the answer.',
    'ask' => 'Ask a question',
    'placeholder' => 'What would you like to ask?',
    'lesson_tag' => 'About a lesson (optional)',
    'submit' => 'Ask it',
    'asked_by' => 'Asked by :name',
    'answer_by' => 'Answered by :name',
    'hidden' => 'Hidden from the course',
    'no_questions' => 'No questions yet. Yours would be the first.',
    'flash' => [
        'asked' => 'Your question is on the course page. The trainer and the other students can see it.',
    ],
    'errors' => [
        'body_required' => 'Write the question you want to ask.',
        'lesson_not_on_course' => 'That lesson is not one of this course\'s lessons.',
    ],
],
];
