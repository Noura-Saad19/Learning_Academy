<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The rows a demo shipped with, kept so a cleanup can tell them from a
 * visitor's.
 *
 * One row per row: the table, its id, and the row itself as it was. The payload
 * is what puts a row back after somebody changed it, so it is stored whole rather
 * than as a list of columns to compare.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('demo_baseline', function (Blueprint $table) {
            $table->id();
            $table->string('table_name', 64);
            $table->string('row_id', 64);
            $table->longText('payload');
            $table->unique(['table_name', 'row_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('demo_baseline');
    }
};
