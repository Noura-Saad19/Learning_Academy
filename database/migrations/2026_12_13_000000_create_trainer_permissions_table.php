<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateTrainerPermissionsTable extends Migration
{
    /**
     * What a trainer may do on top of reading the courses assigned to them.
     *
     * One row per trainer per ability. A capability the admin has not granted
     * has no row at all, so the table starts empty and every trainer starts
     * without: being off is the absence of a row, not a column that has to
     * remember to say false. A column per feature would need a migration for
     * the next capability; an ability name in this table needs none.
     */
    public function up()
    {
        Schema::create('trainer_permissions', function (Blueprint $table) {
            $table->id();

            // The grant belongs to the trainer it was given to. Deleting the
            // trainer takes their grants with them, so a later trainer cannot
            // inherit an ability from whoever held that id before.
            $table->foreignId('trainer_id')->constrained()->cascadeOnDelete();

            // The capability itself, by the name the code asks for it with.
            $table->string('ability', 64);

            $table->timestamps();

            // One row per trainer per ability: granting twice is the same as
            // granting once, and the row says only that the ability is held.
            $table->unique(['trainer_id', 'ability']);
        });
    }

    /**
     * Dropping the table takes every grant with it. Nobody is left with an
     * ability they were not given again afterwards.
     */
    public function down()
    {
        Schema::dropIfExists('trainer_permissions');
    }
}
