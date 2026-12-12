<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class MakeNewsletterEmailsUnique extends Migration
{
    /**
     * Run the migrations.
     *
     * The same address could be added as often as the footer box was filled in,
     * so the list carried duplicates. This makes the column carry one row per
     * address: the copies that are already there go first, then the index keeps
     * new ones out.
     *
     * @return void
     */
    public function up()
    {
        // Stored in lower case, because the same address typed with a capital
        // letter is the same subscriber.
        DB::table('newsletters')->select('id', 'email')->orderBy('id')->get()
            ->each(function ($row) {
                DB::table('newsletters')->where('id', $row->id)->update([
                    'email' => Str::lower(trim((string) $row->email)),
                ]);
            });

        $seen = [];

        DB::table('newsletters')->select('id', 'email')->orderBy('id')->get()
            ->each(function ($row) use (&$seen) {
                if (isset($seen[$row->email])) {
                    DB::table('newsletters')->where('id', $row->id)->delete();

                    return;
                }

                $seen[$row->email] = true;
            });

        Schema::table('newsletters', function (Blueprint $table) {
            $table->unique('email');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('newsletters', function (Blueprint $table) {
            $table->dropUnique(['email']);
        });
    }
}
