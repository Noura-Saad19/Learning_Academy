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

        $settings = Setting::first() ?: new Setting();

        // The two columns are not nullable, and a site that has never uploaded
        // a mark still has to be able to save its name: an empty string means
        // "no file", and the pages that show it check before they do.
        $settings->logo = (string) $settings->logo;
        $settings->favicon = (string) $settings->favicon;

        $replaced = [];

        foreach (['logo', 'favicon', 'default_course_image', 'default_trainer_image'] as $field) {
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

        $settings->fill([
            'name' => $data['name'],
            'city' => $data['city'],
            'address' => $data['address'],
            'phone' => $data['phone'],
            'work_hours' => $data['work_hours'],
            'work_hours_ar' => (string) ($data['work_hours_ar'] ?? ''),
            'email' => $data['email'],
            'map' => (string) ($data['map'] ?? ''),
            'fb' => (string) ($data['fb'] ?? ''),
            'twitter' => (string) ($data['twitter'] ?? ''),
            'insta' => (string) ($data['insta'] ?? ''),
            'currency' => $data['currency'],
            'tax_number' => filled($data['tax_number'] ?? null) ? $data['tax_number'] : null,
            'tax_rate' => (float) ($data['tax_rate'] ?? 0),
            'winback_days' => (int) ($data['winback_days'] ?? 0),
            // The academy's own words for the two legal pages; an empty box
            // means the page says it has not been written yet.
            'privacy_policy' => filled($data['privacy_policy'] ?? null) ? $data['privacy_policy'] : null,
            'privacy_policy_ar' => filled($data['privacy_policy_ar'] ?? null) ? $data['privacy_policy_ar'] : null,
            'terms' => filled($data['terms'] ?? null) ? $data['terms'] : null,
            'terms_ar' => filled($data['terms_ar'] ?? null) ? $data['terms_ar'] : null,
            'seat_hold_hours' => (int) $data['seat_hold_hours'],
            'link_hours' => (int) $data['link_hours'],
            // Read from the row itself, never through PaymentRules: that reads
            // the settings row through the cache, and reading it here would put
            // the old row in the cache before this save replaces it.
            'expiry_cap' => isset($data['expiry_cap'])
                ? (int) $data['expiry_cap']
                : ($settings->expiry_cap ?? (int) config('services.payments.expiry_cap', 3)),
            'lesson_video_max_mb' => (int) $data['lesson_video_max_mb'],
            'lesson_file_max_mb' => (int) $data['lesson_file_max_mb'],
            'lesson_file_extensions' => $data['lesson_file_extensions'],
        ]);

        $settings->save();

        // The row now points at the new files, so the ones it used to point at
        // belong to nobody: a replaced mark is removed rather than left behind.
        foreach ($replaced as $field => $name) {
            PhotoUpload::delete($name, self::UPLOAD_DIRECTORY);
        }

        return redirect(route('admin.settings.academy.edit'))->with('status', __('admin.academy.saved'));
    }
}
