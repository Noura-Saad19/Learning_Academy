<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddRequestsSeenAtToTrainersTable extends Migration
{
    /**
     * When the trainer last opened the request queue.
     *
     * A request that arrived after this moment is new work, and the queue can
     * say so without the trainer counting rows against a number they saw
     * yesterday. Null means they have never opened the queue: the first visit
     * sets the mark and marks nothing, because there is no earlier visit to
     * compare against.
     */
    public function up()
    {
        Schema::table('trainers', function (Blueprint $table) {
            $table->timestamp('requests_seen_at')->nullable();
        });
    }

    public function down()
    {
        Schema::table('trainers', function (Blueprint $table) {
            $table->dropColumn('requests_seen_at');
        });
    }
}
