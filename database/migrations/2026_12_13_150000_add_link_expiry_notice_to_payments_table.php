<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddLinkExpiryNoticeToPaymentsTable extends Migration
{
    /**
     * When the student was told the pay link had run out.
     *
     * The command that expires links runs every five minutes, so without a mark
     * on the row it would find the same payment again on the next run and tell
     * the student a second time. The timestamp is written before the notice is
     * dispatched, which is what makes the notice once per payment.
     */
    public function up()
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->timestamp('link_expiry_notice_sent_at')->nullable();
        });
    }

    public function down()
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropColumn('link_expiry_notice_sent_at');
        });
    }
}
