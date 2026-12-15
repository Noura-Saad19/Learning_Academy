<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * What the academy has actually paid a trainer.
 *
 * This table is the only record of money leaving: it is never edited to make a
 * balance look right, and a refund that arrives after a payout is carried
 * forward as a negative balance instead. Each row is one payment to one trainer,
 * with the date it was made, how it was made and the reference the bank or the
 * receipt carries, so a trainer asking "what is this line" can be answered.
 *
 * Amounts are in the currency's smallest unit, like every other amount in the
 * money tables: 150000 is EGP 1,500.00.
 */
class CreatePayoutsTable extends Migration
{
    public function up()
    {
        Schema::create('payouts', function (Blueprint $table) {
            $table->id();

            // A trainer who leaves takes their payouts with them; the academy's
            // own record of what it paid is not a reason to keep a row that
            // points at nobody.
            $table->foreignId('trainer_id')->constrained('trainers')->onDelete('cascade');

            $table->unsignedBigInteger('amount');

            // The day the money left, which is not always the day the row was
            // written: a transfer recorded on Monday may have gone on Thursday.
            $table->date('paid_at');

            // cash, bank_transfer or wallet: the same short list the desk uses
            // for a payment, because it is the same desk.
            $table->string('method', 20);

            // The bank's reference, the receipt number, or what the trainer
            // signed for. Null when there is nothing to write down.
            $table->string('reference')->nullable();

            $table->text('note')->nullable();

            // The admin who recorded it, kept as an id so the line can be
            // traced. Nulled rather than cascaded if that admin is removed.
            $table->unsignedBigInteger('recorded_by')->nullable();

            $table->timestamps();

            $table->index(['trainer_id', 'paid_at']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('payouts');
    }
}
