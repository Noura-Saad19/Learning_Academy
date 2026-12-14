<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateCouponsTable extends Migration
{
    /**
     * What the academy gives off a fee, and who took it.
     *
     * A coupon is a rule, not a price: it says how much comes off a course fee
     * and under which conditions, and the amount a student owes is still
     * worked out in one place (App\Support\CourseFee) from the course fee and
     * the coupon on the payment. Nothing here stores a price of its own, so a
     * coupon cannot drift away from what the course actually costs.
     *
     * A redemption is one use: the row that ties a coupon to the payment it
     * was applied to, with the amount it took off copied beside it. Copying the
     * amount is what lets a use be given back exactly, even if the course fee
     * or the coupon changed in the meantime.
     */
    public function up()
    {
        Schema::create('coupons', function (Blueprint $table) {
            $table->id();

            // The code a student types. Stored in capitals, one row per code.
            $table->string('code', 32)->unique();

            // percent: value is a percentage of the fee, 1-99.
            // fixed: value is an amount in the currency's whole units.
            $table->string('type', 10);
            $table->unsignedInteger('value');

            // The course it is good for. Null means every course, which is
            // what a launch or an open-day coupon is.
            $table->foreignId('course_id')->nullable()->constrained('courses')->onDelete('cascade');

            // How many uses it allows. Null means no limit.
            $table->unsignedInteger('max_uses')->nullable();

            // The window it can be used in. Either end may be left open.
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('expires_at')->nullable();

            // Stopping a coupon keeps its history; deleting one is only for a
            // code that was never used.
            $table->boolean('is_active')->default(true);

            $table->foreignId('created_by')->nullable()->constrained('admins')->onDelete('set null');

            $table->timestamps();

            $table->index('is_active');
        });

        Schema::create('coupon_redemptions', function (Blueprint $table) {
            $table->id();

            // A coupon deleted outright takes its uses with it; that is only
            // possible for a code nobody used.
            $table->foreignId('coupon_id')->constrained('coupons')->onDelete('cascade');

            // One coupon per payment, enforced here as well as in the service:
            // a second code on the same payment cannot be written at all.
            $table->foreignId('payment_id')->unique()->constrained('payments')->onDelete('cascade');

            // The student and the course are copied so a use stays readable
            // after either is removed.
            $table->foreignId('student_id')->nullable()->constrained('students')->onDelete('set null');
            $table->foreignId('course_id')->nullable()->constrained('courses')->onDelete('set null');

            // The code as it was typed, and what it took off in the currency's
            // smallest unit.
            $table->string('code', 32);
            $table->unsignedBigInteger('amount_off');

            $table->timestamps();

            $table->index(['coupon_id', 'student_id']);
        });
    }

    /**
     * Dropping the tables forgets the coupons and the uses. The money already
     * taken is not touched: a payment keeps the amount it was charged, because
     * the amount lives on the payment row, not here.
     */
    public function down()
    {
        Schema::dropIfExists('coupon_redemptions');
        Schema::dropIfExists('coupons');
    }
}
