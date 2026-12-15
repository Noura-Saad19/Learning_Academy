<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * What the student pays, and who that money belongs to.
 *
 * Until now a course had one number, the price, and the student paid it. With a
 * commission the two are different facts: the trainer's price is what the
 * trainer earns, and the commission is the academy's share on top. The student
 * sees one total and never a breakdown, so the breakdown has to live somewhere
 * the student's pages do not read - on the payment row.
 *
 * It is stored per payment, not worked out when it is shown, for the same reason
 * a coupon is stored: a rate that changes next month must not rewrite what
 * somebody was charged last month, nor the receipt, the refund or the invoice
 * that were built on it. trainer_amount, commission_rate and commission_amount
 * are the quote as it stood when the request was made.
 *
 * The category carries the rate, and the range a trainer's price is allowed to
 * fall in. A price outside that range is refused where it is entered, so the
 * academy's share cannot be set to nothing by a price of one pound.
 */
class AddCommissionAndPriceBounds extends Migration
{
    public function up()
    {
        Schema::table('categories', function (Blueprint $table) {
            // The academy's share of this category's courses, as a percentage of
            // the trainer's price.
            $table->decimal('commission_rate', 5, 2)->default(0)->after('name');
            // The range a price in this category may fall in. Null means no
            // bound on that side.
            $table->unsignedInteger('min_price')->nullable()->after('commission_rate');
            $table->unsignedInteger('max_price')->nullable()->after('min_price');
        });

        Schema::table('payments', function (Blueprint $table) {
            // The quote, as it stood when the request was made, in the smallest
            // unit like every other amount here: 150000 is EGP 1,500.00.
            $table->unsignedBigInteger('trainer_amount')->nullable()->after('amount');
            $table->decimal('commission_rate', 5, 2)->default(0)->after('trainer_amount');
            $table->unsignedBigInteger('commission_amount')->default(0)->after('commission_rate');
        });
    }

    public function down()
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropColumn(['trainer_amount', 'commission_rate', 'commission_amount']);
        });

        Schema::table('categories', function (Blueprint $table) {
            $table->dropColumn(['commission_rate', 'min_price', 'max_price']);
        });
    }
}
