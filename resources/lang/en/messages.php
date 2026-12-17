<?php

/*
 * Everything the application says back to a person: the answers to the forms
 * that post without reloading the page, the flash lines, and the sign-in
 * messages. Controllers read from here instead of building sentences in code.
 */

return [

    'minutes' => ':count minute|:count minutes',
    'attempts' => ':count attempt|:count attempts',

    'login' => [
        'locked' => 'Too many failed sign-in attempts. Please wait :minutes and try again.',
        'credentials' => 'These credentials do not match our records.',
        'credentials_left' => 'These credentials do not match our records. :attempts left before this address is locked for :minutes minutes.',
    ],

    'student' => [
        'account_exists' => 'An account with this email already exists. Please log in instead.',
        'verify_to_request' => 'Confirm your email address to request a course.',
        'verification_sent' => 'We sent a verification link to :email.',
        'verification_login_sent' => 'We sent a new verification link. Confirm your email address before requesting a course.',
        'verification_login_recent' => 'A verification link was sent recently. Check your inbox and confirm your email address before requesting a course.',
        'verification_resent' => 'If that address still needs verifying, we sent a new link.',
        'link_mismatch' => 'This verification link does not belong to that account.',
        'password_changed_session' => 'Your password was changed, so this session was signed out. Log in with the new password.',
        'trainer_account' => 'This address belongs to a trainer account, not a student account. Sign in at the trainer login instead.',
        'admin_account' => 'This address belongs to an admin account, not a student account. Sign in at the dashboard login instead.',
        'already_signed_in' => 'You are already signed in as :email. To create a second account, sign out first.',
    ],

    'front' => [
        'newsletter_thanks' => 'Thanks, you are on the list.',
        'newsletter_already' => 'You are already on the list.',
        'contact_thanks' => 'Thanks, your message is with us. The academy answers by email to the address you typed.',
        'enroll_thanks' => 'Your request for :course is in. We emailed you a copy, and the academy will answer it.',
        'enroll_thanks_copy_pending' => 'Your request for :course is in. We will email you a copy once it is saved, and the academy will answer it.',
        'enroll_thanks_no_copy' => 'Your request for :course is saved and the academy will answer it. We could not email you a copy just now.',
        'this_course' => 'this course',
        'already_enrolled' => 'You are already enrolled in :course.',
        'already_rejected' => 'Your earlier request for :course was not approved. Please contact the academy if you would like to ask again.',
        'already_pending' => 'Your request for :course is under review. We will email you as soon as there is an answer.',
        'course_closed' => 'That course is no longer open for enrolment. Please pick another one.',
    ],

    'enrollments' => [
        // The reason on a request whose link ran out. Written on the row when
        // it is closed, so the student's list can say why.
        'expired_reason' => 'The place was released because the link we sent was not paid within its time. You can ask for the place again.',
        // Said when the site has given every link it allows for one course.
        'links_used_up' => 'This course has used the :count links this site allows. The academy can open it again for you: please contact them.',
        'answered' => 'That request has already been answered, so it cannot be cancelled here.',
        'course_full' => ':course is full, so no place was taken. A request that is still waiting keeps its place in the queue until a seat frees up.',
        'cancelled' => 'Your request was cancelled.',
        'cancelled_course' => 'Your request for :course was cancelled.',
        'account_closed' => 'This account has been closed by the academy, so it cannot ask for a new place. Please contact the academy.',
        'throttled' => 'You have asked for a place a few times already. Please wait :seconds seconds and try again.',
        'throttled_one' => 'You have asked for a place a few times already. Please wait a second and try again.',
    ],

    'profile' => [
        'email_changed_verify' => 'Your email address has been changed. We sent a confirmation link to the new address; confirm it before requesting a course.',
        'saved' => 'Your details have been saved.',
        'password_changed' => 'Your password has been changed.',
        'current_password_wrong' => 'That is not your current password.',
        'session_signed_out' => 'Your password was changed, so this session was signed out. Log in with the new password.',
        'photo_saved' => 'Your photo has been saved.',
    ],

    'password' => [
        'breach' => 'This password has appeared in a known data breach. Please choose a different one.',
        'reset_done' => 'Your password is changed. You are signed in with it now.',
        'set_done' => 'Your password is set, and you are signed in. Welcome.'
    ],

];
