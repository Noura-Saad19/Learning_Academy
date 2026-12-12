<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

class ReplacePlaceholderBannerCopy extends Migration
{
    /**
     * The paragraph the theme shipped with, kept here so an edited banner is
     * left alone.
     */
    private const PLACEHOLDER_DESCRIPTION = 'Replenish seasons may male hath fruit beast were seas saw you arrie said man beast whales his void unto last session for bite. Set have great you will male grass yielding yielding man';

    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        $banner = DB::table('site_contents')->where('name', 'banner')->first();

        if ($banner === null) {
            return;
        }

        $content = json_decode($banner->content, true);

        // Only replace the copy nobody has touched since it was seeded.
        if (! is_array($content) || ($content['desc'] ?? null) !== self::PLACEHOLDER_DESCRIPTION) {
            return;
        }

        DB::table('site_contents')->where('id', $banner->id)->update([
            'content' => json_encode([
                'title' => 'LEARNING ACADEMY, GIZA',
                'subtitle' => 'Choose a course. Request a place.',
                'desc' => 'Browse our courses by category, see who teaches each one and what it covers, and send a request when you find it. The academy reviews every request and emails you the answer.',
            ]),
            'updated_at' => now(),
        ]);
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        // The placeholder copy is not worth putting back.
    }
}
