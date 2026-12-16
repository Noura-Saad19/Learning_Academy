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

    // The academy's name is not here: it is the settings row's, so it can be
    // changed on the dashboard instead of in two language files.
    'brand_tagline' => 'ONLINE EDUCATION',

    // The asterisk is passed in already marked up, so the same sentence works
    // with a styled mark and with a plain one.
    'required_note' => 'Fields marked :mark are required.',
    'all_fields_required' => 'All fields are required.',
    'optional' => '(optional)',
    'cancel' => 'Cancel',
    'sort' => [
        'label' => 'Sort by',
        'ascending' => 'Sort by :column, ascending',
        'descending' => 'Sort by :column, descending',
    ],
    'no_photo' => 'No photo chosen yet.',
    'photo' => 'Photo',
    'status_label' => 'Status',
    'course_full' => 'Full',
    'places_left' => ':count place left|:count places left',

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
    'waiting_for_approval' => 'Waiting for approval',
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

    // The filter bar on the list screens: the "all" answer that means the
    // filter is not narrowing anything, and the words around it.
    'filter' => [
        'all_statuses' => 'All statuses',
        'all_specialities' => 'All specialities',
        'all_categories' => 'All categories',
        'all_languages' => 'All languages',
        'all_courses' => 'All courses',
        'all_ratings' => 'All ratings',
        'with_courses' => 'With courses',
        'without_courses' => 'No courses',
        'rating' => ':rating stars',
        'no_match' => 'Nothing matches these filters.',
        'clear' => 'Clear filters',
    ],


    // Counted nouns. The plural forms are what trans_choice() reads.
    'requests' => 'request|requests',
    'students' => 'student|students',
    // What a lesson carries, and who can see it. One set of words for the
    // trainer workspace and the dashboard, so the same lesson is called the
    // same thing wherever it is listed.
    'lesson_kind' => [
        'video' => 'Video',
        'file' => 'File',
        'text' => 'Notes',
        'external' => 'Video link',
    ],
    'lesson_visibility' => [
        'draft' => 'Draft',
        'preview' => 'Preview',
        'published' => 'Published',
    ],
    'days' => 'day|days',


    // The words the live list update writes into its status line.
    'select' => [
        'loading' => 'Loading…',
        'empty' => 'Nothing matches that.',
        'failed' => 'Could not load the list. Type again to retry.',
        'placeholder' => 'Type to search',
    ],

    'list' => [
        'loading' => 'Loading results…',
        'updated' => 'Results updated.',
        'failed' => 'Could not update the results. Try again.',
    ],

    'extra' => [
        'remove' => 'Remove',
        'showing' => 'Showing :from to :to of :total',
        'pagination' => 'Pages',
        'page_of' => 'Page :page of :pages',
    ],
];
