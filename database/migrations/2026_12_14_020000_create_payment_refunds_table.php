<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreatePaymentRefundsTable extends Migration
{
    /**
     * Money the academy gave back, and the document that says so.
     *
     * The refund itself happens outside the site: cash, a bank transfer, or a
     * refund in Paymob. What is recorded here is the academy's own account of
     * it - when, how much, how it went back, who recorded it and why - and the
     * number of the document the student can be given.
     *
     * The payment row keeps the money state (paid, then refunded); this row
     * keeps the story, and it survives the payment row the way a receipt does.
     */
    public function up()
    {
        Schema::create('payment_refunds', function (Blueprint $table) {
            $table->id();

            $table->foreignId('payment_id')->nullable()->constrained('payments')->onDelete('set null');
            $table->foreignId('student_id')->nullable()->constrained('students')->onDelete('set null');
            $table->foreignId('course_id')->nullable()->constrained('courses')->onDelete('set null');

            // The names as they were when the money went back, so the document
            // still reads after a course is renamed or an account is removed.
            $table->string('student_name')->nullable();
            $table->string('course_name')->nullable();

            // The document's own number, gap-free per year: RF-2026-0001.
            $table->string('number', 24)->unique();

            // Minor units, like every other amount on this site.
            $table->unsignedBigInteger('amount');
            $table->string('currency', 3)->default('EGP');

            // cash, bank, paymob: how it actually went back.
            $table->string('method', 20);

            // The bank's reference, Paymob's transaction id, or a receipt
            // number written on paper.
            $table->string('reference')->nullable();

            $table->text('note')->nullable();

            // Who recorded it, by name, so the document does not depend on the
            // admin account still existing.
            $table->unsignedBigInteger('recorded_by_admin_id')->nullable();
            $table->string('recorded_by_name')->nullable();

            $table->timestamp('refunded_at');

            $table->timestamps();

            $table->index(['student_id', 'course_id']);
            $table->index('refunded_at');
        });
    }

    public function down()
    {
        Schema::dropIfExists('payment_refunds');
    }
}
