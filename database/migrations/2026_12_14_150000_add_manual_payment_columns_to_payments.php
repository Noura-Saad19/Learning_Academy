<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Money the academy took itself.
 *
 * A payment used to be something only a gateway made. Cash and bank transfers
 * arrive at the academy's desk, and they belong on the same row as everything
 * else the money does: the student's page, the revenue report and the refund
 * control all read one table, and a second table would mean a second answer to
 * "has this student paid".
 *
 * source says which it was, rather than overloading gateway: a manual payment
 * has no gateway and never will, and the reports can ask the question plainly.
 */
class AddManualPaymentColumnsToPayments extends Migration
{
    public function up()
    {
        Schema::table('payments', function (Blueprint $table) {
            // gateway: taken online. manual: taken at the desk.
            $table->string('source', 20)->default('gateway')->after('status');
            // cash or bank_transfer, for a manual payment. Null for a gateway one.
            $table->string('method', 20)->nullable()->after('source');
            // The transfer's own reference, or the receipt number.
            $table->string('reference')->nullable()->after('method');
            // Who took it. Null for a gateway payment, which nobody took by hand.
            $table->unsignedBigInteger('recorded_by')->nullable()->after('reference');
        });
    }

    public function down()
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropColumn(['source', 'method', 'reference', 'recorded_by']);
        });
    }
}
