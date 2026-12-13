<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The row behind every bell.
 *
 * One row is one notification for one reader, written before the email for the
 * same event is handed to the queue. That order is the point: an SMTP server
 * that is down, slow or misconfigured cannot take the notice with it, because
 * the row is already saved and the mail is a separate attempt.
 *
 * notifiable_type/notifiable_id say who the row belongs to. The pair is a
 * string and an integer because three different tables sign in here (students,
 * trainers, admins) and the type is what keeps their ids apart.
 */
class CreateNotificationsTable extends Migration
{
    public function up()
    {
        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();

            // The bell asks one question on every page: how many unread rows
            // does this reader have? This index answers it without reading the
            // table.
            $table->index(['notifiable_type', 'notifiable_id', 'read_at'], 'notifications_unread_index');
        });
    }

    public function down()
    {
        Schema::dropIfExists('notifications');
    }
}
