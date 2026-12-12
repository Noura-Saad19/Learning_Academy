<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateReviewsTable extends Migration
{
    /**
     * A review a student writes about a course they were enrolled in.
     *
     * The testimonials table stays as it is: those are the quotes the site was
     * seeded with. A review here is written by a real student and only reaches
     * the course page after an admin has published it.
     */
    public function up()
    {
        Schema::create('reviews', function (Blueprint $table) {
            $table->id();

            $table->unsignedBigInteger('student_id');
            $table->foreign('student_id')->references('id')->on('students')->onDelete('cascade');

            $table->unsignedBigInteger('course_id');
            $table->foreign('course_id')->references('id')->on('courses')->onDelete('cascade');

            $table->unsignedTinyInteger('rating');
            $table->text('body');

            $table->enum('status', ['pending', 'published', 'rejected'])->default('pending');

            $table->timestamps();

            // One review per student per course: the database keeps it true, so
            // no request that slips past the form can add a second one.
            $table->unique(['student_id', 'course_id']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('reviews');
    }
}
