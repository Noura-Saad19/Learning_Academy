<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreatePaymentsTable extends Migration
{
    /**
     * The money side of an enrolment request.
     *
     * A request and its payment are two different records on purpose: the
     * request is the academy's answer (waiting, approved, rejected) and the
     * payment is the money (unpaid, paid, refunded, failed). Keeping them
     * apart means an existing course_student row stays valid with no payment
     * row at all, which is what every row written before this table existed
     * looks like.
     *
     * The amount is stored in the currency's smallest unit (piasters for EGP),
     * which is also what the gateway is asked for, so nothing is rounded on the
     * way to the checkout.
     */
    public function up()
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();

            // The request this payment belongs to. An enrolment row can be
            // removed (the student withdraws, or the academy takes them off the
            // course), and the payment has to stay readable afterwards, so the
            // id is cleared and the two parties are copied beside it.
            $table->foreignId('course_student_id')->nullable()->constrained('course_student')->onDelete('set null');
            $table->foreignId('student_id')->nullable()->constrained('students')->onDelete('set null');
            $table->foreignId('course_id')->nullable()->constrained('courses')->onDelete('set null');

            // Minor units: 150000 is EGP 1,500.00.
            $table->unsignedBigInteger('amount');
            $table->string('currency', 3)->default('EGP');

            // unpaid, paid, refunded, failed. A hold that runs out is not a
            // failed payment: the money was never taken, so it is recorded in
            // expired_at and the status stays unpaid.
            $table->string('status', 20)->default('unpaid');

            // Which gateway took it, and the gateway's own handles: the
            // intention while the student is paying, then the transaction.
            $table->string('gateway', 30)->nullable();
            $table->string('gateway_reference')->nullable();
            $table->string('gateway_order_id')->nullable();

            $table->timestamp('paid_at')->nullable();

            // The place this payment holds is kept until hold_expires_at, and
            // released at expired_at. A null hold is a payment that holds
            // nothing: the hold window is switched off, or the course had no
            // free place when the request came in.
            $table->timestamp('hold_expires_at')->nullable();
            $table->timestamp('expired_at')->nullable();

            // The last moment the link we emailed works.
            $table->timestamp('pay_link_expires_at')->nullable();

            $table->timestamps();

            $table->index('status');
            $table->index('gateway_order_id');
            $table->index(['student_id', 'course_id']);
        });
    }

    /**
     * Dropping the table forgets which payments were taken. No enrolment is
     * lost: the request lives in course_student.
     */
    public function down()
    {
        Schema::dropIfExists('payments');
    }
}
