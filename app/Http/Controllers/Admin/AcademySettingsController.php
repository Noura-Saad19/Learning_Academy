<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AcademySettingsRequest;
use App\Models\Category;
use App\Models\Setting;
use App\Support\Academy;
use App\Support\LessonLimits;
use App\Support\PaymentRules;
use App\Support\PhotoUpload;
use App\Support\ServerUploadLimits;

/**
 * The academy's own details, its marks, and the rules its payments follow.
 *
 * All of it is one row in the settings table, and the whole site reads that
 * row: the name in every page title and message, the logo and favicon, the
 * address and phone the footer and the emails carry, and the payment rules
 * that used to live in a configuration file.
 */
class AcademySettingsController extends Controller
{
    /**
     * Where the logo and the favicon are written, under public/uploads.
     */
    private const UPLOAD_DIRECTORY = 'settings';

    public function edit()
    {
        return view('admin.settings.academy', [
            'settings' => Academy::settings(),
            // The academy's share, per category, and the range a price in that
            // category may fall in.
            'categories' => Category::orderBy('name')->get(),
            'paymentRules' => PaymentRules::all(),
            'lessonLimits' => [
                'video_mb' => LessonLimits::videoMegabytes(),
                'file_mb' => LessonLimits::fileMegabytes(),
                'extensions' => LessonLimits::extensionList(),
                'known' => implode(', ', LessonLimits::knownExtensions()),
                'max_mb' => LessonLimits::MAX_MB,
                // What the machine itself will take. A limit above it can never
                // be reached, so the page says so rather than letting somebody
                // save a number the server will refuse.
                'server_ceiling' => ServerUploadLimits::ceilingLabel(),
                'above_server_ceiling' => ServerUploadLimits::ceilingKilobytes() > 0
                    && (LessonLimits::videoKilobytes() > ServerUploadLimits::ceilingKilobytes()
                        || LessonLimits::fileKilobytes() > ServerUploadLimits::ceilingKilobytes()),
            ],
        ]);
    }

    public function update(AcademySettingsRequest $request)
    {
        $data = $request->validated();
        $section = $request->section();
        $fields = $request->fields();

        $settings = Setting::first() ?: new Setting();

        // The two mark columns are not nullable, and a site that has never
        // uploaded one still has to be able to save its name: an empty string
        // means "no file", and the pages that show it check before they do.
        $settings->logo = (string) $settings->logo;
        $settings->favicon = (string) $settings->favicon;

        $replaced = [];

        foreach (['logo', 'favicon', 'default_course_image', 'default_trainer_image'] as $field) {
            // A block that does not carry the field cannot touch the file.
            if (! in_array($field, $fields, true)) {
                continue;
            }

            // The remove box empties the column and the file goes with it, once
            // the row has stopped pointing at it. A new upload wins over the
            // box, the same rule as the trainer and course photos.
            if (! $request->hasFile($field) && $request->boolean('remove_'.$field)) {
                $replaced[$field] = $settings->{$field};
                $settings->{$field} = '';

                continue;
            }

            if (! $request->hasFile($field)) {
                continue;
            }

            // The file the row points at now is kept until the new one is
            // saved, so a failure in between leaves the site with its mark.
            $replaced[$field] = $settings->{$field};
            $settings->{$field} = PhotoUpload::store($request->file($field), self::UPLOAD_DIRECTORY);
        }

        // Only the fields this save carries are written; everything else on the
        // row stays exactly as it was, which is what lets one block be saved
        // without the others being posted at all.
        $attributes = [];

        // The uploaded files and the remove boxes are not columns: the loop
        // above already put the stored file name on the row, and a box only
        // ever meant something to that loop.
        $notColumns = [
            'logo', 'favicon', 'default_course_image', 'default_trainer_image',
            'remove_logo', 'remove_favicon',
            'remove_default_course_image', 'remove_default_trainer_image',
        ];

        foreach ($fields as $field) {
            if (in_array($field, $notColumns, true) || ! array_key_exists($field, $data)) {
                continue;
            }

            $attributes[$field] = $this->valueFor($field, $data[$field], $settings);
        }

        $settings->fill($attributes);
        $settings->save();

        // The row now points at the new files, so the ones it used to point at
        // belong to nobody: a replaced mark is removed rather than left behind.
        foreach ($replaced as $field => $name) {
            // The mark the project ships is not the academy's file to delete:
            // a site that never uploaded a logo points at that name, and
            // removing the logo must leave the shipped file where it is.
            if ($field === 'logo' && $name === Setting::SHIPPED_LOGO) {
                continue;
            }

            PhotoUpload::delete($name, self::UPLOAD_DIRECTORY);
        }

        $message = $section === null
            ? __('admin.academy.saved')
            : __('admin.academy.saved_section', ['section' => __('admin.academy.section.'.$section)]);

        // Back to the block that was saved, not to the top of a long page.
        return redirect(route('admin.settings.academy.edit').($section === null ? '' : '#section-'.$section))
            ->with('status', $message);
    }

    /**
     * The value a field is stored as.
     *
     * Most fields are stored as they were typed; the few that are not are here:
     * an empty tax number is no tax number rather than an empty string, the
     * legal pages are empty rather than null when nobody wrote them, and the
     * numbers are numbers.
     *
     * @param  mixed  $value
     * @return mixed
     */
    private function valueFor(string $field, $value, Setting $settings)
    {
        switch ($field) {
            case 'tax_number':
                return filled($value) ? $value : null;

            case 'privacy_policy':
            case 'privacy_policy_ar':
            case 'terms':
            case 'terms_ar':
                return filled($value) ? $value : null;

            case 'work_hours_ar':
            case 'map':
            case 'fb':
            case 'twitter':
            case 'insta':
                return (string) ($value ?? '');

            case 'tax_rate':
                return (float) ($value ?? 0);

            case 'winback_days':
                return (int) ($value ?? 0);

            case 'seat_hold_hours':
            case 'link_hours':
            case 'lesson_video_max_mb':
            case 'lesson_file_max_mb':
                return (int) $value;

            case 'expiry_cap':
                // Read from the row itself, never through PaymentRules: that
                // reads the settings row through the cache, and reading it here
                // would put the old row in the cache before this save replaces
                // it.
                return isset($value)
                    ? (int) $value
                    : ($settings->expiry_cap ?? (int) config('services.payments.expiry_cap', 3));

            default:
                return $value;
        }
    }
}
