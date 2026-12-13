<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Where lesson uploads live
    |--------------------------------------------------------------------------
    |
    | The name of the disk in config/filesystems.php. It is a local disk whose
    | root is storage/app/lessons, which is outside public/ on purpose: a paid
    | video is not something the web server should hand to whoever guesses its
    | name. Every byte a student sees goes through a route that checks their
    | enrolment first.
    |
    */

    'disk' => 'lessons',

    /*
    |--------------------------------------------------------------------------
    | How large one upload may be, in kilobytes
    |--------------------------------------------------------------------------
    |
    | Laravel's `max` rule counts kilobytes, so the environment sets megabytes
    | and this multiplies. The two are separate because a video and a handout
    | are not the same size of file.
    |
    | These are the fallbacks, not the limits: the academy edits the real ones on
    | the settings page, and App\Support\LessonLimits reads the saved value
    | first and comes back here only when nothing has been saved. The defaults
    | are small on purpose, for a shared host rather than a video platform.
    | PHP's own upload_max_filesize and post_max_size still apply above them,
    | and on a stock XAMPP they are 2M and 8M, which is exactly why a lesson may
    | point at YouTube or Vimeo instead of carrying the file.
    |
    */

    'max' => [
        'video' => (int) env('LESSON_VIDEO_MAX_MB', 64) * 1024,
        'file' => (int) env('LESSON_FILE_MAX_MB', 16) * 1024,
    ],

    /*
    |--------------------------------------------------------------------------
    | What each kind of upload may be, read from the bytes
    |--------------------------------------------------------------------------
    |
    | The key is the MIME type the server reads out of the file's content, and
    | the value is the extension the file is stored with. Nothing here is taken
    | from the name the browser sent: a request that renames a PDF to
    | "lesson.mp4" is still a PDF, and is refused where a video is required.
    |
    */

    'types' => [
        'video' => [
            'video/mp4' => 'mp4',
            'video/quicktime' => 'mov',
            'video/webm' => 'webm',
            'video/x-matroska' => 'mkv',
            'video/x-msvideo' => 'avi',
            'video/mpeg' => 'mpg',
        ],
        'file' => [
            'application/pdf' => 'pdf',
            // A zip is its own answer, and also what the server reads a .docx,
            // .xlsx or .pptx as: those are zips with an Office manifest inside.
            // LessonFiles opens the archive to tell them apart.
            'application/zip' => 'zip',
            'application/msword' => 'doc',
            'application/vnd.ms-excel' => 'xls',
            'application/vnd.ms-powerpoint' => 'ppt',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => 'xlsx',
            'application/vnd.openxmlformats-officedocument.presentationml.presentation' => 'pptx',
            'application/rtf' => 'rtf',
            'text/plain' => 'txt',
            'text/csv' => 'csv',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | When a student counts as stalled
    |--------------------------------------------------------------------------
    |
    | A student who opened a lesson and has not come back for this many days is
    | the one a trainer can still help, so it is the number the progress page
    | sorts people by. Seven days is a week of a weekly course; a course that
    | runs differently sets LESSON_STALLED_AFTER_DAYS.
    |
    | `near_end_share` is how much of a video counts as watched to the end. A
    | player that stops on the last second never reports the very end, and the
    | last tenth of a lesson is where the sign-off is.
    |
    */

    'progress' => [
        'stalled_after_days' => (int) env('LESSON_STALLED_AFTER_DAYS', 7),
        'near_end_share' => 0.9,
    ],

];
