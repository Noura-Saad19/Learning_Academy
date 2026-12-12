<?php

/*
 * Text shared by more than one screen: the public site, the student area and
 * the dashboard. Anything that belongs to one screen lives in that screen's
 * file instead.
 */

return [

    'language' => 'Language',
    'languages' => [
        'en' => 'English',
        'ar' => 'Arabic',
    ],

    'brand' => 'Etrain',
    'brand_tagline' => 'ONLINE EDUCATION',

    // The asterisk is passed in already marked up, so the same sentence works
    // with a styled mark and with a plain one.
    'required_note' => 'Fields marked :mark are required.',
    'all_fields_required' => 'All fields are required.',
    'optional' => '(optional)',
    'cancel' => 'Cancel',
    'no_photo' => 'No photo chosen yet.',
    'photo' => 'Photo',
    'status_label' => 'Status',

    'show_password' => 'Show password',
    'hide_password' => 'Hide password',

    'back' => 'Back',
    'submit' => 'Submit',
    'edit' => 'Edit',
    'delete' => 'Delete',
    'archive' => 'Archive',
    'unarchive' => 'Unarchive',
    'archived' => 'Archived',
    'active' => 'Active',
    'add_new' => 'Add New',
    'view' => 'View',
    'search' => 'Search',
    'clear' => 'Clear',
    'previous' => 'Previous',
    'next' => 'Next',

    'name' => 'Name',
    'email' => 'Email address',
    'password' => 'Password',
    'phone' => 'Phone',
    'image' => 'Image',
    'speciality' => 'Speciality',
    'actions' => 'Actions',

    // The three states an enrolment request can be in, in the words the
    // student and the admin both see.
    'status' => [
        'pending' => 'Pending',
        'approve' => 'Approved',
        'reject' => 'Rejected',
    ],

    'not_recorded' => 'Not recorded',

    // Counted nouns. The plural forms are what trans_choice() reads.
    'requests' => 'request|requests',
    'students' => 'student|students',
    'days' => 'day|days',


    'extra' => [
        'remove' => 'Remove',
        'showing' => 'Showing :from to :to of :total',
        'page_of' => 'Page :page of :pages',
    ],
];
