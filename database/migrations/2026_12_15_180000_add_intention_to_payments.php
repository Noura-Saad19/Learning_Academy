<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The intention the student was last sent to, kept on the payment.
 *
 * Pressing pay used to ask Paymob for a new intention every time, carrying the
 * same special_reference, and Paymob answers the second one with a 400 - which
 * the page turned into "we could not start the payment just now". With the
 * secret and the moment it was made on the row, a later press can go back to
 * the checkout it already has, and can tell a stale intention from a live one.
 */
class AddIntentionToPayments extends Migration
{
    public function up()
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->string('intention_client_secret')->nullable()->after('gateway_order_id');
            $table->timestamp('intention_made_at')->nullable()->after('intention_client_secret');
        });
    }

    public function down()
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropColumn(['intention_client_secret', 'intention_made_at']);
        });
    }
}
