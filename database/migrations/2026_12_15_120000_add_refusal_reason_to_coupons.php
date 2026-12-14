<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Why the academy refused a trainer's coupon.
 *
 * A refusal the trainer cannot learn from is the same as no answer: the coupon
 * is theirs, they wrote it, and they can write another. The reason is required
 * when an admin refuses one, stored beside the coupon, and shown on the trainer's
 * own list.
 */
class AddRefusalReasonToCoupons extends Migration
{
    public function up()
    {
        // The column is placed after approved_at, which
        // 2026_12_15_110000_add_issuer_to_coupons creates: that file runs first
        // because its timestamp is earlier. Guarded, so running this again on a
        // database that already has the column is a no-op rather than an error.
        if (Schema::hasColumn('coupons', 'refusal_reason')) {
            return;
        }

        Schema::table('coupons', function (Blueprint $table) {
            $table->string('refusal_reason', 500)->nullable()->after('approved_at');
        });
    }

    public function down()
    {
        if (! Schema::hasColumn('coupons', 'refusal_reason')) {
            return;
        }

        Schema::table('coupons', function (Blueprint $table) {
            $table->dropColumn('refusal_reason');
        });
    }
}
