<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * What the academy wrote back to a contact-form message.
 *
 * One row per reply, kept in order, so a message read a month later still shows
 * the whole exchange. The row also carries how the send ended: `sent_at` when it
 * left, `failed_at` and `error` when it did not, because a reply that never
 * arrived and a reply nobody wrote look the same in a list that only stores the
 * body.
 */
class CreateMessageRepliesTable extends Migration
{
    public function up()
    {
        Schema::create('message_replies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('message_id')->constrained('messages')->onDelete('cascade');
            $table->foreignId('admin_id')->nullable()->constrained('admins')->onDelete('set null');
            // Who it was sent to, copied at send time: the address on the message
            // can be corrected later, but this row says where this reply went.
            $table->string('sent_to');
            $table->text('body');
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('failed_at')->nullable();
            $table->string('error', 500)->nullable();
            $table->timestamps();

            $table->index(['message_id', 'id']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('message_replies');
    }
}
