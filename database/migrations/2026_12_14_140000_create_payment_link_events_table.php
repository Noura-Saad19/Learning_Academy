<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The record of what happened to the links a request was given.
 *
 * A request that loses its place keeps the same row and the same payment when
 * the student asks again, so the count of how many times that has happened
 * cannot live on either of them. It lives here: one row per event, and the cap
 * is a count of the expiries in it.
 *
 * A grant is the academy's own decision, written as its own row rather than by
 * lowering the count: the count keeps telling the truth about what the site did,
 * and the grant says a person allowed one more.
 */
class CreatePaymentLinkEventsTable extends Migration
{
    public function up()
    {
        Schema::create('payment_link_events', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('payment_id')->nullable();
            $table->unsignedBigInteger('course_student_id');
            $table->unsignedBigInteger('student_id');
            $table->unsignedBigInteger('course_id');
            // expired: the hold ran out and the request was closed.
            // granted: an admin allowed one more expiry.
            // issued: an admin sent a fresh link by hand.
            $table->string('kind', 20);
            // Who decided, for the two an admin decides. Null for an expiry,
            // which nobody decides.
            $table->unsignedBigInteger('admin_id')->nullable();
            $table->timestamps();

            $table->index(['student_id', 'course_id', 'kind']);
            $table->index('course_student_id');
        });
    }

    public function down()
    {
        Schema::dropIfExists('payment_link_events');
    }
}
