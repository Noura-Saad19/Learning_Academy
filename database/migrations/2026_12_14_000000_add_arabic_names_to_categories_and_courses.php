<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddArabicNamesToCategoriesAndCourses extends Migration
{
    /**
     * A name of its own for each language.
     *
     * The site is read in Arabic and in English, and a course or a category had
     * one name, which meant an Arabic reader was shown an English title. These
     * columns hold the Arabic name beside it. Empty means "the same as the
     * other one", so every row that exists today keeps reading exactly as it
     * does now and nothing has to be retyped.
     */
    public function up()
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->string('name_ar', 20)->nullable()->after('name');
        });

        Schema::table('courses', function (Blueprint $table) {
            $table->string('name_ar', 50)->nullable()->after('name');
        });
    }

    public function down()
    {
        Schema::table('courses', function (Blueprint $table) {
            $table->dropColumn('name_ar');
        });

        Schema::table('categories', function (Blueprint $table) {
            $table->dropColumn('name_ar');
        });
    }
}
