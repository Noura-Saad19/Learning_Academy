<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The invoice the academy keeps, rather than the invoice it draws.
 *
 * A certificate is safe to draw on demand: it states three facts that live on
 * its own row. An invoice is not, because it states what a business document
 * has to answer for years later: the name and address the academy traded under
 * that day, the price that was charged before any code, what came off it, the
 * total, how it was paid and who took the money. Read those from the live
 * tables and the invoice quietly changes when a course price, the academy's
 * address or a student's name changes.
 *
 * So every printed field is written onto the row when it is issued, and the
 * paper is drawn from the row. The number is gap-free per year: it is allocated
 * inside the same transaction that inserts the invoice, and an invoice is never
 * deleted - a cancelled one keeps its number and says so.
 */
class CreateInvoicesTable extends Migration
{
    public function up()
    {
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();

            // INV-2026-0001, unique. year and sequence are kept beside it so
            // "the next number this year" is one query, and so a year can be
            // read on its own without parsing the string.
            $table->string('number', 30)->unique();
            $table->unsignedSmallInteger('year');
            $table->unsignedInteger('sequence');

            // What the invoice is for. The links are for reading the live
            // record; everything printed is copied below.
            $table->foreignId('student_id')->nullable()->constrained('students')->onDelete('set null');
            $table->foreignId('course_id')->nullable()->constrained('courses')->onDelete('set null');
            $table->foreignId('payment_id')->nullable()->constrained('payments')->onDelete('set null');
            $table->foreignId('course_student_id')->nullable()->constrained('course_student')->onDelete('set null');

            $table->date('issued_on');

            // issued, refunded, void. An invoice is never deleted: the number
            // is spent, and a missing number is a gap in the academy's books.
            $table->string('status', 20)->default('issued');
            $table->date('refunded_on')->nullable();
            $table->date('voided_on')->nullable();

            // Money, in the smallest unit like every other amount in this
            // application: 150000 is EGP 1,500.00.
            // subtotal is the price before any code; discount is what the code
            // took off; total is what was paid.
            $table->unsignedBigInteger('subtotal');
            $table->unsignedBigInteger('discount')->default(0);
            $table->string('discount_code', 60)->nullable();

            // The tax line. It is built and printed only when there is a tax
            // amount, so adding the academy's tax registration number is a
            // setting, not a schema change. Both are snapshotted: a later rate
            // change does not rewrite an old invoice.
            $table->decimal('tax_rate', 5, 2)->default(0);
            $table->unsignedBigInteger('tax_amount')->default(0);

            $table->unsignedBigInteger('total');
            $table->string('currency', 3)->default('EGP');

            // How it was paid, as the row said at the time: gateway or manual,
            // the gateway's transaction id or the desk's reference, and who
            // took the money.
            $table->string('payment_source', 20)->default('gateway');
            $table->string('payment_method', 30)->nullable();
            $table->string('payment_reference')->nullable();
            $table->string('received_by', 120)->nullable();

            // Everything the paper states, as it stood when the invoice was
            // issued. Never read back from settings, students or courses.
            $table->string('academy_name');
            $table->string('academy_address')->nullable();
            $table->string('academy_phone', 60)->nullable();
            $table->string('academy_email')->nullable();
            $table->string('academy_tax_number', 60)->nullable();

            $table->string('student_name');
            $table->string('student_email')->nullable();

            $table->string('course_name');
            $table->string('course_trainer')->nullable();

            $table->text('notes')->nullable();

            $table->timestamps();

            $table->index(['year', 'sequence']);
            $table->index('status');
            $table->index('issued_on');
        });

        // The tax registration number the invoice will print, and the rate it
        // would charge. Both empty until the academy fills them in, so the tax
        // line stays off every invoice until the number is real.
        Schema::table('settings', function (Blueprint $table) {
            $table->string('tax_number', 60)->nullable()->after('currency');
            $table->decimal('tax_rate', 5, 2)->default(0)->after('tax_number');
        });
    }

    public function down()
    {
        Schema::table('settings', function (Blueprint $table) {
            $table->dropColumn(['tax_number', 'tax_rate']);
        });

        Schema::dropIfExists('invoices');
    }
}
