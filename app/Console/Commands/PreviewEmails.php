<?php

namespace App\Console\Commands;

use App\Mail\CourseAnnouncement;
use App\Mail\EnrollmentDecision;
use App\Mail\EnrollmentSubmitted;
use App\Mail\NewEnrollmentRequest;
use App\Mail\StudentResetPassword;
use App\Mail\StudentVerifyEmail;
use App\Mail\TrainerResetPasswordLink;
use App\Models\Course;
use App\Models\Setting;
use App\Models\Student;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\File;
use Throwable;

/**
 * Draws every message the application sends, in both languages, as plain HTML
 * files. Nothing is sent, and no address is involved: this is for looking at
 * the emails, not for delivering them.
 */
class PreviewEmails extends Command
{
    protected $signature = 'mail:preview
                            {--locale=* : Only these languages (en, ar); both by default}
                            {--path= : Where to write the files, storage/app/mail-preview by default}';

    protected $description = 'Render every email in both languages so they can be looked at in a browser';

    /**
     * The languages the site is written in. Both are drawn, every time: an
     * email that only looks right in one of them is not finished.
     */
    private const LOCALES = ['en', 'ar'];

    public function handle(): int
    {
        $locales = $this->option('locale') ? array_values(array_intersect(self::LOCALES, $this->option('locale'))) : self::LOCALES;

        if (! $locales) {
            $this->error('Nothing to draw: --locale takes en or ar.');

            return 1;
        }

        $directory = $this->option('path') ?: storage_path('app/mail-preview');

        if (! File::isDirectory($directory)) {
            File::makeDirectory($directory, 0755, true);
        }

        $localeBefore = App::getLocale();
        $configuredLocale = config('app.locale');
        $written = [];

        try {
            foreach ($locales as $locale) {
                // Both, because a message reads the language from the app and
                // NewEnrollmentRequest reads it from the configuration.
                App::setLocale($locale);
                config(['app.locale' => $locale]);

                foreach ($this->messages($locale) as $name => $mailable) {
                    $file = $directory.'/'.$locale.'-'.$name.'.html';

                    File::put($file, $mailable->render());

                    $written[$name][$locale] = $file;
                }
            }
        } finally {
            App::setLocale($localeBefore);
            config(['app.locale' => $configuredLocale]);
        }

        $index = $directory.'/index.html';

        File::put($index, $this->index($written, $locales));

        $this->info('Drew '.count($written).' messages in '.count($locales).' languages. Nothing was sent.');
        $this->line('Open this in a browser: '.$index);

        return 0;
    }

    /**
     * Every message the application sends, with sample data, for one language.
     *
     * @return array<string, \Illuminate\Mail\Mailable>
     */
    private function messages(string $locale): array
    {
        $sample = $this->sample($locale);

        // forceFill, not the constructor's own fill: filling a model asks the
        // database which columns exist, and drawing a preview should not need
        // one. The sample rows are made up anyway.
        $student = (new Student())->forceFill([
            'id' => 7,
            'name' => $sample['student'],
            'email' => 'mona@example.com',
            'speciality' => $sample['speciality'],
            'locale' => $locale,
            // The two links are signed with the row, and the reset link carries
            // a hash of this column. It is never used to sign in anywhere.
            'password' => 'not-a-real-password-hash',
        ]);

        $course = (new Course())->forceFill([
            'name' => $sample['course'],
            'price' => 2300,
        ]);

        $trainerUrl = rtrim(config('app.url'), '/').route('trainer.password.reset', [
            'token' => 'sample-token',
            'email' => 'trainer@example.com',
        ], false);

        $settings = $this->settings();

        $messages = [
            'student-verify' => new StudentVerifyEmail($student),
            'student-reset-password' => new StudentResetPassword($student),
            'enrollment-submitted' => new EnrollmentSubmitted($student, $course),
            'enrollment-decision-approved' => new EnrollmentDecision($student, $course, 'approve'),
            'enrollment-decision-rejected' => new EnrollmentDecision($student, $course, 'reject'),
            'new-enrollment-request' => new NewEnrollmentRequest($student, $course),
            'course-announcement' => new CourseAnnouncement(
                $student,
                $course,
                $sample['announcement_subject'],
                $sample['announcement_body']
            ),
            'trainer-reset-password' => new TrainerResetPasswordLink(
                $trainerUrl,
                (int) config('auth.passwords.trainers.expire')
            ),
        ];

        // The shell reads the academy's logo and contact details from the site
        // settings, so they are handed over here and never fetched twice.
        return array_map(function ($mailable) use ($settings) {
            return $mailable->with(['set' => $settings]);
        }, $messages);
    }

    /**
     * The site settings the footer is drawn from. A clone that has not been
     * migrated yet still gets a preview that looks like the site, from the
     * values the seeder would have written.
     */
    private function settings(): Setting
    {
        try {
            return Setting::first() ?: $this->seededSettings();
        } catch (Throwable $e) {
            return $this->seededSettings();
        }
    }

    private function seededSettings(): Setting
    {
        return (new Setting())->forceFill([
            'name' => 'Learning Academy',
            'logo' => 'logo.png',
            'city' => 'Giza, Egypt',
            'address' => '50 El-Nozha, Pyramids Gardens',
            'phone' => '012025325665',
            'email' => 'contact@learningacademy.test',
        ]);
    }

    /**
     * Names and words in the language being drawn, so the preview shows the
     * script it will really be read in.
     *
     * @return array<string, string>
     */
    private function sample(string $locale): array
    {
        if ($locale === 'ar') {
            return [
                'student' => 'منى إبراهيم',
                'speciality' => 'تطوير الويب',
                'course' => 'لارافيل من الصفر',
                'announcement_subject' => 'موعد الحصة الأولى',
                'announcement_body' => "الحصة الأولى ستكون الساعة السادسة مساء الأحد.\nأحضر حاسوبك.",
            ];
        }

        return [
            'student' => 'Mona Ibrahim',
            'speciality' => 'Backend development',
            'course' => 'Laravel From Scratch',
            'announcement_subject' => 'A new time for the first session',
            'announcement_body' => "The first session moves to 6pm on Sunday.\nBring your laptop.",
        ];
    }

    /**
     * One page linking every drawn message, so the whole set is one click away.
     *
     * @param  array<string, array<string, string>>  $written
     * @param  array<int, string>  $locales
     */
    private function index(array $written, array $locales): string
    {
        $headings = '';
        $rows = '';

        foreach ($locales as $locale) {
            $headings .= '<th>'.e(strtoupper($locale)).'</th>';
        }

        foreach ($written as $name => $files) {
            $cells = '';

            foreach ($locales as $locale) {
                $cells .= isset($files[$locale])
                    ? '<td><a href="'.e(basename($files[$locale])).'">'.e(strtoupper($locale)).'</a></td>'
                    : '<td></td>';
            }

            $rows .= '<tr><th scope="row">'.e($name).'</th>'.$cells.'</tr>';
        }

        return '<!DOCTYPE html>
<html lang="en" dir="ltr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Email previews</title>
<style>
    body { margin: 0; padding: 32px 20px; background: #f9f9ff; color: #333; font-family: Tahoma, Verdana, Arial, sans-serif; font-size: 15px; line-height: 1.7; }
    h1 { color: #0c2e60; font-size: 22px; margin: 0 0 6px; }
    p { margin: 0 0 20px; color: #666; }
    table { border-collapse: collapse; background: #fff; border: 1px solid #edeff2; }
    th, td { padding: 10px 16px; text-align: left; border-bottom: 1px solid #edeff2; }
    thead th { background: #0c2e60; color: #fff; }
    tbody th { font-weight: normal; color: #0c2e60; }
    a { color: #ee390f; }
</style>
</head>
<body>
<h1>Email previews</h1>
<p>Every message the academy sends, drawn with sample data. Nothing here was sent anywhere.</p>
<table>
<thead><tr><th>Message</th>'.$headings.'</tr></thead>
<tbody>'.$rows.'</tbody>
</table>
</body>
</html>
';
    }
}
