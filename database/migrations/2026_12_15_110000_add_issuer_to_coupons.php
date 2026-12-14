<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Who a coupon belongs to, and whether the academy has let it out.
 *
 * Noura's rule: whoever created the coupon carries its cost. A coupon the
 * academy wrote is the academy's to give away, so its share absorbs the discount
 * and the trainer is paid whole. A coupon a trainer wrote is the trainer's, so it
 * comes off that trainer's share - and because it spends the academy's money on
 * the trainer's terms, it stays out of use until an admin approves it and works
 * only on that trainer's own courses.
 *
 * A coupon with no trainer on it is the academy's, which is what every coupon
 * written before this column existed is.
 *
 * This file has to come before 2026_12_15_120000_add_refusal_reason_to_coupons,
 * which places its column after approved_at: the two columns are created here,
 * in the order the rest of the coupons table expects them.
 */
class AddIssuerToCoupons extends Migration
{
    public function up()
    {
        // Guarded, so a database that already carries the columns - a branch
        // that ran this file under another name, or a half-finished run - ends
        // up with the same table rather than a second copy of a column.
        if (! Schema::hasColumn('coupons', 'trainer_id')) {
            Schema::table('coupons', function (Blueprint $table) {
                // Null: the academy's own coupon.
                $table->foreignId('trainer_id')->nullable()->after('course_id')
                    ->constrained('trainers')->onDelete('set null');
            });
        }

        if (! Schema::hasColumn('coupons', 'approved_at')) {
            Schema::table('coupons', function (Blueprint $table) {
                // Null on a trainer's coupon: not approved yet, so it cannot be used.
                $table->timestamp('approved_at')->nullable()->after('is_active');
            });
        }
    }

    public function down()
    {
        if (Schema::hasColumn('coupons', 'trainer_id')) {
            Schema::table('coupons', function (Blueprint $table) {
                $table->dropConstrainedForeignId('trainer_id');
            });
        }

        if (Schema::hasColumn('coupons', 'approved_at')) {
            Schema::table('coupons', function (Blueprint $table) {
                $table->dropColumn('approved_at');
            });
        }
    }
}
